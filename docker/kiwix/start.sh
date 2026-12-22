#!/bin/sh
# ARK · runs kiwix-serve over every *.zim file in one folder.
#
# kiwix-serve itself refuses to start without an archive and does not notice new files.
# This script keeps a library file up to date instead: it starts with an empty library,
# looks into the folder regularly and lets kiwix-serve reload the library when it changed.
# Files that are still being copied are picked up once their size stops changing.

ZIM_DIR="${ARK_ZIM_DIR:-/data/zim}"
LIBRARY="${ARK_LIBRARY_FILE:-/tmp/ark-library.xml}"
INTERVAL="${ARK_ZIM_SCAN_SECONDS:-15}"
PORT="${ARK_KIWIX_PORT:-8080}"

log() { echo "ARK-Kiwix: $*"; }

signature() { ls -ln "$ZIM_DIR"/*.zim 2>/dev/null; }

rebuild() {
    new="$LIBRARY.new"
    rm -f "$new"
    count=0

    for file in "$ZIM_DIR"/*.zim; do
        [ -f "$file" ] || continue
        if kiwix-manage "$new" add "$file" >/dev/null 2>&1; then
            count=$((count + 1))
        else
            log "Uebersprungen, kein lesbares ZIM-Archiv: $file"
        fi
    done

    if [ "$count" -eq 0 ]; then
        printf '<?xml version="1.0" encoding="UTF-8"?>\n<library version="20110515"></library>\n' > "$new"
    fi

    mv "$new" "$LIBRARY"
    log "$count Archiv(e) in $ZIM_DIR"
}

if [ ! -d "$ZIM_DIR" ] || [ ! -r "$ZIM_DIR" ]; then
    log "Der Ordner $ZIM_DIR fehlt oder ist fuer Benutzer $(id -u):$(id -g) nicht lesbar. Kiwix startet ohne Archive."
fi

rebuild
applied="$(signature)"
previous="$applied"

kiwix-serve --port "$PORT" --library "$LIBRARY" --monitorLibrary --nolibrarybutton --blockexternal &
server=$!
trap 'kill "$server" 2>/dev/null; exit 0' TERM INT

while kill -0 "$server" 2>/dev/null; do
    sleep "$INTERVAL" &
    wait $!
    current="$(signature)"
    if [ "$current" != "$applied" ] && [ "$current" = "$previous" ]; then
        rebuild
        applied="$current"
    fi
    previous="$current"
done

wait "$server"
exit $?
