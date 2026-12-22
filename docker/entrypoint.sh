#!/bin/sh
# Shared start script for the app, worker and scheduler containers.
set -eu

role="${1:-app}"
storage=/var/www/html/storage
data=/data/database
keyfile="$data/app.key"

rm -f /tmp/ark-ready

fail() {
    echo "ARK: $1" >&2
    exit 1
}

for dir in "$storage" "$data" /data/logs; do
    [ -d "$dir" ] || fail "Der Ordner $dir fehlt im Container. Bitte die Compose-Datei und ARK_RUNTIME_PATH pruefen."
    [ -w "$dir" ] || fail "Keine Schreibrechte auf $dir fuer Benutzer $(id -u):$(id -g). Bitte PUID/PGID und die Rechte des Laufzeitordners pruefen."
done

mkdir -p "$storage/framework/cache/data" "$storage/framework/sessions" "$storage/framework/views" "$storage/app/public"

# The application key is created once and then kept next to the database.
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s "$keyfile" ]; then
        if [ "$role" = "app" ]; then
            (umask 077 && php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$keyfile.tmp" && mv "$keyfile.tmp" "$keyfile")
            echo "ARK: Neuer Anwendungsschluessel in runtime/database/app.key angelegt. Diese Datei gehoert in die Sicherung."
        else
            tries=0
            while [ ! -s "$keyfile" ]; do
                tries=$((tries + 1))
                [ "$tries" -le 60 ] || fail "Der Anwendungsschluessel fehlt. Laeuft der Container app?"
                sleep 1
            done
        fi
    fi
    APP_KEY="$(cat "$keyfile")"
    export APP_KEY
fi

cd /var/www/html

case "$role" in
    app)
        [ -f "$DB_DATABASE" ] || : > "$DB_DATABASE"
        # An update that changes the database gets a copy of the old state first.
        if [ -s "$DB_DATABASE" ]; then
            php artisan ark:backup --before-update || echo "ARK: Die Sicherung vor der Aktualisierung ist fehlgeschlagen. Der Start geht weiter." >&2
        fi
        # Migrations run here once, before worker and scheduler are started.
        php artisan migrate --force --no-interaction
        php artisan config:cache
        php artisan route:cache
        php artisan view:cache
        touch /tmp/ark-ready
        exec php-fpm
        ;;
    worker)
        # The worker process is replaced every hour to keep its memory small. The
        # container itself keeps running, so the host does not report a stopped
        # container each time.
        stopping=0
        pid=""
        trap 'stopping=1; [ -z "$pid" ] || kill -TERM "$pid" 2>/dev/null || true' TERM INT
        while [ "$stopping" -eq 0 ]; do
            php artisan queue:work --sleep=3 --tries=1 --max-time=3600 &
            pid=$!
            status=0
            wait "$pid" || status=$?
            if [ "$stopping" -ne 0 ]; then
                # The signal interrupted the wait. Let the running job finish.
                wait "$pid" 2>/dev/null || true
                break
            fi
            if [ "$status" -ne 0 ]; then
                echo "ARK: Der Worker wurde mit Code $status beendet und startet in 5 Sekunden neu." >&2
                sleep 5
            fi
        done
        exit 0
        ;;
    scheduler)
        exec php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
