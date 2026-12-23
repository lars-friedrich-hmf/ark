#!/usr/bin/env bash
# Starts ARK with Docker Compose in a throwaway folder and checks the things a fresh
# installation has to get right. Needs Docker, curl and a free port (default 18181).
#
#   docker/smoke-test.sh                 uses "docker compose"
#   COMPOSE=./docker-compose docker/smoke-test.sh
#   SMOKE_BLOCK_WAN=1 ...                additionally cuts the containers off from the internet (needs sudo, Linux)
#   SMOKE_ZIM_FILE=/path/file.zim ...    uses this archive instead of downloading the small test archive
set -euo pipefail

cd "$(dirname "$0")/../deploy"

read -r -a COMPOSE_CMD <<< "${COMPOSE:-docker compose}"
PORT="${SMOKE_PORT:-18181}"
BASE="http://127.0.0.1:${PORT}"
ARCHIVE_PORT="${SMOKE_ARCHIVE_PORT:-18182}"
ARCHIVE_BASE="http://127.0.0.1:${ARCHIVE_PORT}"
WORK="$(mktemp -d)"
RUNTIME="${WORK}/runtime"
ZIM_DIR="${WORK}/zim"
# Small public test archive (7.6 MB). It is downloaded for the test and never stored in Git.
ZIM_URL="https://download.kiwix.org/zim/wikipedia/wikipedia_de_climate-change_mini_2026-10.zim"
ZIM_SHA256="a7397f5a39ca3f6eb2fd82ecd686b62a3ddbbeb4ba450c08250a029bd5a4dc61"
ARCHIVE_SLUG="wikipedia-de-climate-change-mini"
ARCHIVE_READY=0
ENV_FILE="${WORK}/smoke.env"
PROJECT="ark-smoke"
FIREWALL_SUBNET=""

mkdir -p "${RUNTIME}/database" "${RUNTIME}/storage" "${RUNTIME}/logs" "${ZIM_DIR}"

cat > "${ENV_FILE}" <<ENV
APP_URL=${BASE}
ARK_HTTP_BIND=127.0.0.1
ARK_HTTP_PORT=${PORT}
PUID=$(id -u)
PGID=$(id -g)
ARK_RUNTIME_PATH=${RUNTIME}
ARK_ZIM_PATH=${ZIM_DIR}
ARK_ARCHIVE_URL=${ARCHIVE_BASE}
ARK_ARCHIVE_BIND=127.0.0.1
ARK_ARCHIVE_PORT=${ARCHIVE_PORT}
ARK_IMAGE_APP=ark-app:local
ARK_IMAGE_WEB=ark-web:local
ARK_IMAGE_KIWIX=ark-kiwix:local
ARK_ALLOWED_HOSTS=127.0.0.1,ark.test
ENV

dc() { "${COMPOSE_CMD[@]}" -f compose.yaml -f compose.build.yaml --env-file "${ENV_FILE}" -p "${PROJECT}" "$@"; }
step() { printf '\n== %s\n' "$1"; }
ok() { printf '   ok   %s\n' "$1"; }
die() { printf '   FEHLER   %s\n' "$1" >&2; exit 1; }

cleanup() {
    status=$?
    if [ "${status}" -ne 0 ]; then
        printf '\n== Protokolle der Container\n'
        dc ps -a || true
        dc logs --tail 60 || true
    fi
    if [ -n "${FIREWALL_SUBNET}" ]; then
        sudo iptables -D DOCKER-USER -s "${FIREWALL_SUBNET}" ! -d "${FIREWALL_SUBNET}" -j DROP || true
    fi
    dc down --remove-orphans >/dev/null 2>&1 || true
    rm -rf "${WORK}" 2>/dev/null || true
    exit "${status}"
}
trap cleanup EXIT

status_of() { curl -s -o /dev/null -w '%{http_code}' "$@" || true; }

wait_for_http() {
    for _ in $(seq 1 90); do
        [ "$(status_of "${BASE}/up")" = "200" ] && return 0
        sleep 2
    done
    die "ARK antwortet nach 180 Sekunden nicht auf ${BASE}/up"
}

expect_status() { # expected url [curl args...]
    local expected="$1" url="$2"; shift 2
    local got; got="$(status_of "$@" "${url}")"
    [[ "${got}" =~ ^(${expected})$ ]] || die "${url} lieferte ${got}, erwartet ${expected}"
    ok "${url} → ${got}"
}

expect_body() { # url text
    local body; body="$(curl -fsS "$1")"
    grep -qF "$2" <<< "${body}" || die "$1 enthält nicht: $2"
    ok "$1 enthält „$2“"
}

sha256_of() { if command -v sha256sum >/dev/null; then sha256sum "$1" | cut -d' ' -f1; else shasum -a 256 "$1" | cut -d' ' -f1; fi; }

catalog_entries() { # number of archives Kiwix offers, asked from inside the app container
    local feed; feed="$(dc exec -T app php -r 'echo @file_get_contents("http://kiwix:8080/catalog/v2/entries");' || true)"
    grep -o '<entry>' <<< "${feed}" | wc -l | tr -d ' '
}

wait_for_status() { # expected url
    for _ in $(seq 1 45); do
        [[ "$(status_of "$2")" =~ ^($1)$ ]] && { ok "$2 → $1"; return 0; }
        sleep 2
    done
    die "$2 lieferte nach 90 Sekunden nicht $1"
}

expect_no_body() { # url text
    local body; body="$(curl -sS "$1")"
    if grep -qF "$2" <<< "${body}"; then die "$1 enthält unerwartet: $2"; fi
    ok "$1 enthält nicht „$2“"
}

step "Version"
"${COMPOSE_CMD[@]}" version
docker version --format 'Docker Engine {{.Server.Version}} {{.Server.Os}}/{{.Server.Arch}}'

step "Images bauen"
dc build

step "Die Compose-Datei allein braucht keinen Quellcode (Weg über vorgebaute Images)"
if "${COMPOSE_CMD[@]}" -f compose.yaml --env-file "${ENV_FILE}" -p "${PROJECT}" config | grep -q 'context:'; then
    die "compose.yaml enthält Bauanweisungen"
fi
ok "compose.yaml verweist nur auf Images"

step "Erststart mit leerem Laufzeitordner"
dc up -d
wait_for_http
expect_body "${BASE}/" "Noch keine Inhalte freigegeben."
expect_body "${BASE}/" "Wissen durchsuchen"

# The program that reads the text of PDF documents for the search is part of the image.
dc exec -T app sh -c 'command -v pdftotext >/dev/null' || die "pdftotext fehlt im App-Image"
ok "pdftotext ist im App-Image vorhanden"

if [ -n "${ARK_VERSION:-}" ]; then
    step "Versionsangabe im Image"
    [ "$(dc exec -T app printenv ARK_VERSION | tr -d '[:space:]')" = "${ARK_VERSION}" ] || die "Das Image kennt seine Version nicht"
    ok "Das Image nennt die Version ${ARK_VERSION::7}"
fi

step "Dienste und Benutzerrechte"
running="$(dc ps --status running --services | sort | tr '\n' ' ')"
[ "${running}" = "app kiwix nginx scheduler worker " ] || die "Laufende Dienste: ${running}"
ok "app, kiwix, nginx, scheduler und worker laufen"
for service in app worker scheduler kiwix; do
    uid="$(dc exec -T "${service}" id -u)"
    [ "${uid}" = "$(id -u)" ] || die "${service} läuft als UID ${uid}, erwartet $(id -u)"
done
ok "app, worker, scheduler und kiwix laufen als UID $(id -u)"
foreign="$(find "${RUNTIME}" ! -user "$(id -u)" | wc -l | tr -d ' ')"
[ "${foreign}" = "0" ] || die "${foreign} Dateien im Laufzeitordner gehören einem anderen Benutzer"
ok "alle Dateien im Laufzeitordner gehören UID $(id -u)"
[ -s "${RUNTIME}/database/app.key" ] || die "app.key fehlt"
[ "$(stat -c '%a' "${RUNTIME}/database/app.key" 2>/dev/null || stat -f '%Lp' "${RUNTIME}/database/app.key")" = "600" ] || die "app.key ist nicht auf den Besitzer beschränkt"
ok "Anwendungsschlüssel erzeugt, nur für den Besitzer lesbar"
[ -s "${RUNTIME}/database/database.sqlite" ] || die "Datenbank fehlt"
for service in app worker scheduler kiwix; do
    bindings="$(docker inspect "$(dc ps -q "${service}")" -f '{{json .HostConfig.PortBindings}}')"
    [ "${bindings}" = "{}" ] || die "${service} veröffentlicht Ports: ${bindings}"
done
bindings="$(docker inspect "$(dc ps -q nginx)" -f '{{json .HostConfig.PortBindings}}')"
grep -q '"HostIp":"127.0.0.1"' <<< "${bindings}" || die "nginx ist nicht auf 127.0.0.1 beschränkt: ${bindings}"
ok "nur der Webserver ist veröffentlicht, und nur auf 127.0.0.1"

step "Statische Dateien, Kopfzeilen und Schutz"
home="$(curl -fsS "${BASE}/")"
css="$(grep -o '/build/assets/[^"]*\.css' <<< "${home}" | head -1 || true)"
[ -n "${css}" ] || die "kein gebautes Stylesheet in der Startseite"
headers="$(curl -fsSI "${BASE}${css}")"
grep -qi '^content-type: text/css' <<< "${headers}" || die "Stylesheet wird nicht als CSS ausgeliefert"
ok "${css} wird als CSS ausgeliefert"
headers="$(curl -fsSI "${BASE}/")"
grep -qi '^x-content-type-options: nosniff' <<< "${headers}" || die "Kopfzeile nosniff fehlt"
if grep -qi '^x-powered-by' <<< "${headers}"; then die "X-Powered-By wird gesendet"; fi
ok "Sicherheitskopfzeilen gesetzt, keine Versionsangaben"
expect_status 404 "${BASE}/.env"
expect_status 404 "${BASE}/artisan.php"
# Without a configured language model its pages do not exist and nothing is asked.
expect_status 404 "${BASE}/ki?q=test"
expect_body "${BASE}/ki/status" '"available":false'
expect_status 302 "${BASE}/admin"
expect_status 200 "${BASE}/admin/login"
expect_status 404 "${BASE}/admin/register"
expect_status 200 "${BASE}/" -H "Host: ark.test"
expect_status 400 "${BASE}/" -H "Host: fremd.example"

step "Beispielinhalte, Suche und Negativtest"
dc exec -T app php artisan db:seed --class=DevelopmentSeeder --force
expect_body "${BASE}/suche?q=Kartoffeln" "/artikel/kartoffeln-richtig-lagern"
expect_body "${BASE}/artikel/kartoffeln-richtig-lagern" "Der richtige Ort"
expect_status 200 "${BASE}/samples/kartoffelkiste.svg"
expect_body "${BASE}/suche?q=Quarzkolibri" "keine Treffer"
expect_no_body "${BASE}/suche?q=Quarzkolibri" "Notstrom"
expect_status 404 "${BASE}/artikel/entwurf-notstrom-planen"

step "Kiwix ohne Archive: läuft im Leerzustand und ist abgeschottet"
for _ in $(seq 1 45); do
    dc exec -T app php -r 'exit(str_contains((string) @file_get_contents("http://kiwix:8080/catalog/v2/entries"), "<feed") ? 0 : 1);' && break
    sleep 2
done
dc exec -T app php -r 'exit(str_contains((string) @file_get_contents("http://kiwix:8080/catalog/v2/entries"), "<feed") ? 0 : 1);' || die "Kiwix antwortet der Anwendung nicht"
[ "$(catalog_entries)" = "0" ] || die "Kiwix meldet Archive, obwohl der Ordner leer ist"
ok "Kiwix antwortet der Anwendung und meldet 0 Archive"
dc exec -T app php artisan ark:sync-archives
if dc exec -T kiwix wget -q -T 4 -O /dev/null http://1.1.1.1/ 2>/dev/null; then
    die "Der Kiwix-Container erreicht das Internet"
fi
ok "Kiwix hat keinen Weg ins Internet (internes Netz)"

step "Wissensarchiv: Datei ablegen, erkennen, freigeben, suchen, lesen"
if [ -n "${SMOKE_ZIM_FILE:-}" ]; then
    cp "${SMOKE_ZIM_FILE}" "${ZIM_DIR}/archive.zim.part"
elif ! curl -fsSL --retry 3 --max-time 180 -o "${ZIM_DIR}/archive.zim.part" "${ZIM_URL}"; then
    rm -f "${ZIM_DIR}/archive.zim.part"
fi
if [ -f "${ZIM_DIR}/archive.zim.part" ]; then
    [ -n "${SMOKE_ZIM_FILE:-}" ] || [ "$(sha256_of "${ZIM_DIR}/archive.zim.part")" = "${ZIM_SHA256}" ] || die "Prüfsumme des Testarchivs stimmt nicht"
    sleep 20
    [ "$(catalog_entries)" = "0" ] || die "Kiwix hat eine unfertige Datei (.part) übernommen"
    ok "unfertige Datei (.part) wird nicht angeboten"
    mv "${ZIM_DIR}/archive.zim.part" "${ZIM_DIR}/$(basename "${ZIM_URL}")"
    for _ in $(seq 1 45); do [ "$(catalog_entries)" = "1" ] && break; sleep 2; done
    [ "$(catalog_entries)" = "1" ] || die "Kiwix hat das Archiv nach 90 Sekunden nicht übernommen"
    ok "Kiwix hat das Archiv ohne Neustart übernommen"
    dc exec -T app php artisan ark:sync-archives
    expect_status 404 "${BASE}/quelle/${ARCHIVE_SLUG}/Gletscher"
    expect_no_body "${BASE}/suche?q=Gletscher" "/quelle/"
    ok "erkanntes Archiv ist ohne Freigabe für Leser unsichtbar"
    dc exec -T app php artisan tinker --execute='App\Models\Source::where("type", "zim")->update(["is_published" => true]);' >/dev/null
    expect_body "${BASE}/suche?q=Gletscher" "/quelle/${ARCHIVE_SLUG}/"
    expect_body "${BASE}/quelle/${ARCHIVE_SLUG}/Gletscher" "Gletscher"
    expect_body "${BASE}/" "Klimawandel"
    ARCHIVE_READY=1

    step "Originalansicht: Archivseiten kommen über die zweite Adresse und nur dort mit eigener Herkunft"
    policy_of() { curl -s -o /dev/null -D - "$1" | tr -d '\r' | grep -i '^content-security-policy:' || true; }
    expect_status 200 "${ARCHIVE_BASE}/original/${ARCHIVE_SLUG}/Gletscher"
    grep -q 'allow-same-origin' <<< "$(policy_of "${ARCHIVE_BASE}/original/${ARCHIVE_SLUG}/Gletscher")" || die "Die zweite Adresse gibt Archivseiten keine eigene Herkunft"
    ok "zweite Adresse: Skripte der Archivseite laufen in ihrer eigenen Herkunft"
    expect_status 200 "${BASE}/original/${ARCHIVE_SLUG}/Gletscher"
    main_policy="$(policy_of "${BASE}/original/${ARCHIVE_SLUG}/Gletscher")"
    grep -q 'sandbox' <<< "${main_policy}" || die "Auf der Adresse von ARK fehlt die Abschottung der Archivseite"
    if grep -q 'allow-same-origin' <<< "${main_policy}"; then die "Auf der Adresse von ARK dürfen Archivseiten keine Herkunft bekommen"; fi
    ok "Adresse von ARK: Archivseiten laufen ohne Herkunft"
    expect_status 404 "${ARCHIVE_BASE}/"
    expect_status 404 "${ARCHIVE_BASE}/admin/login"
    expect_status 404 "${ARCHIVE_BASE}/livewire/update"
    expect_status 404 "${ARCHIVE_BASE}/original/gibt-es-nicht/x"
    ok "zweite Adresse beantwortet nichts außer freigegebenen Archivinhalten"
    dc exec -T app php artisan tinker --execute='App\Models\Source::where("type", "zim")->update(["display" => "original"]);' >/dev/null
    expect_body "${BASE}/quelle/${ARCHIVE_SLUG}/Gletscher" "<iframe src=\"${ARCHIVE_BASE}/original/${ARCHIVE_SLUG}/Gletscher\""
    dc exec -T app php artisan tinker --execute='App\Models\Source::where("type", "zim")->update(["display" => "reader"]);' >/dev/null

    step "Ausfall von Kiwix: eigene Inhalte bleiben lesbar, Archiv meldet sich verständlich ab"
    dc stop kiwix >/dev/null
    expect_status 503 "${BASE}/quelle/${ARCHIVE_SLUG}/Gletscher"
    expect_status 200 "${BASE}/"
    expect_body "${BASE}/suche?q=Kartoffeln" "/artikel/kartoffeln-richtig-lagern"
    dc start kiwix >/dev/null
    wait_for_status 200 "${BASE}/quelle/${ARCHIVE_SLUG}/Gletscher"
else
    echo "   NICHT GEPRÜFT: Das Testarchiv ließ sich nicht herunterladen (${ZIM_URL})"
fi

step "Gleichzeitige Zugriffe: 60 Leseanfragen während wiederholter Schreibvorgänge"
(for _ in 1 2 3 4 5; do dc exec -T app php artisan db:seed --class=DevelopmentSeeder --force >/dev/null; done) &
writer=$!
codes="$(seq 1 60 | xargs -P 12 -I{} curl -s -o /dev/null -w '%{http_code}\n' "${BASE}/suche?q=wasser&n={}" | sort | uniq -c | tr -s ' ' | tr '\n' ';')"
wait "${writer}" || die "Schreibvorgänge sind fehlgeschlagen"
[ "${codes}" = " 60 200;" ] || die "Antworten: ${codes}"
ok "60 von 60 Anfragen mit 200 beantwortet, alle Schreibvorgänge erfolgreich"
[ "$(dc exec -T app php artisan tinker --execute='echo DB::scalar("pragma journal_mode");' | tr -d '[:space:]')" = "wal" ] || die "SQLite läuft nicht im WAL-Modus"
ok "SQLite im WAL-Modus"

step "Ausfall der Anwendung: Webserver bleibt erreichbar und erholt sich"
dc stop app >/dev/null
expect_status "502|504" "${BASE}/"
expect_status 200 "${BASE}${css}"
dc start app >/dev/null
wait_for_http
expect_status 200 "${BASE}/"

step "Neuaufbau der Container: Daten und Schlüssel bleiben erhalten"
key_before="$(cksum < "${RUNTIME}/database/app.key")"
dc down
dc up -d
wait_for_http
[ "$(cksum < "${RUNTIME}/database/app.key")" = "${key_before}" ] || die "Der Anwendungsschlüssel hat sich geändert"
ok "Anwendungsschlüssel unverändert"
expect_body "${BASE}/suche?q=Kartoffeln" "/artikel/kartoffeln-richtig-lagern"
dc restart >/dev/null
wait_for_http
expect_body "${BASE}/artikel/trinkwasser-sicher-aufbewahren" "Wie viel Wasser"
if [ "${ARCHIVE_READY}" = "1" ]; then
    wait_for_status 200 "${BASE}/quelle/${ARCHIVE_SLUG}/Gletscher"
    ok "Archiv und Freigabe sind nach Neuaufbau und Neustart wieder da"
fi

step "Sicherung und Wiederherstellung: ein gelöschter Artikel kommt aus der Sicherung zurück"
dc exec -T app php artisan ark:backup
backup="$(find "${RUNTIME}/database/backups" -mindepth 1 -maxdepth 1 -type d -name 'ark-*' | sort | tail -n 1)"
[ -n "${backup}" ] && [ -s "${backup}/database.sqlite" ] && [ -s "${backup}/app.key" ] || die "Die Sicherung enthält nicht Datenbank und Schlüssel"
ok "Sicherung mit Datenbank und Schlüssel liegt in runtime/database/backups"
dc exec -T app php artisan tinker --execute='App\Models\Article::where("slug", "kartoffeln-richtig-lagern")->delete();' >/dev/null
expect_status 404 "${BASE}/artikel/kartoffeln-richtig-lagern"
dc down
rm -f "${RUNTIME}/database/database.sqlite-wal" "${RUNTIME}/database/database.sqlite-shm"
cp "${backup}/database.sqlite" "${RUNTIME}/database/database.sqlite"
dc up -d
wait_for_http
expect_body "${BASE}/artikel/kartoffeln-richtig-lagern" "Der richtige Ort"
ok "Nach dem Zurückkopieren ist der gelöschte Artikel wieder lesbar"

step "Falsche Benutzernummer: verständliche Fehlermeldung statt Neustartschleife ohne Hinweis"
message="$(dc run --rm --no-deps --user 54321:54321 app 2>&1 || true)"
grep -q "Keine Schreibrechte" <<< "${message}" || die "Keine verständliche Meldung bei fehlenden Schreibrechten: ${message}"
ok "Meldung: $(grep 'Keine Schreibrechte' <<< "${message}" | head -1 || true)"

step "Betrieb ohne Internet"
if [ "${SMOKE_BLOCK_WAN:-0}" = "1" ]; then
    subnet="$(docker network inspect "${PROJECT}_ark" -f '{{(index .IPAM.Config 0).Subnet}}')"
    sudo iptables -I DOCKER-USER -s "${subnet}" ! -d "${subnet}" -j DROP
    FIREWALL_SUBNET="${subnet}"
    if dc exec -T app php -r 'exit(@fsockopen("1.1.1.1", 443, $e, $s, 4) ? 0 : 1);'; then
        die "Die Container erreichen trotz Sperre das Internet, der Test wäre wertlos"
    fi
    ok "Container sind vom Internet getrennt (${subnet})"
    dc restart >/dev/null
    wait_for_http
    expect_body "${BASE}/suche?q=Kartoffeln" "/artikel/kartoffeln-richtig-lagern"
    expect_body "${BASE}/artikel/kartoffeln-richtig-lagern" "Der richtige Ort"
    expect_status 200 "${BASE}/admin/login"
    if [ "${ARCHIVE_READY}" = "1" ]; then
        wait_for_status 200 "${BASE}/quelle/${ARCHIVE_SLUG}/Gletscher"
        expect_body "${BASE}/suche?q=Gletscher" "/quelle/${ARCHIVE_SLUG}/"
    fi
    ok "Neustart, Suche, Artikel, Archiv und Anmeldeseite funktionieren ohne Internet"
else
    echo "   NICHT GEPRÜFT (SMOKE_BLOCK_WAN=1 setzen, benötigt sudo und iptables)"
fi

printf '\nAlle Prüfungen bestanden.\n'
