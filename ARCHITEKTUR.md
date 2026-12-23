# ARK · Technischer Entwurf

## Datenfluss

Der Browser ruft einen Host auf. Der lokale DNS-Dienst löst dessen Namen auf. Der DSM-Reverse-Proxy übergibt die Anfrage an Nginx. Dieser liefert öffentliche Assets aus und reicht Anwendungsanfragen an Laravel weiter. Laravel autorisiert Zugriffe, liest SQLite und fragt Kiwix intern ab. HTML, Trefferlisten und Dateien gelangen über kontrollierte Routen zurück. Für den Gast gibt es keine zusätzlichen Dienstadressen.

## Laufzeit und Konfiguration

| Compose-Dienst | Verantwortung | Zugriff |
|---|---|---|
| nginx | Assets und FastCGI | Nur public, keine privaten Mounts |
| app | PHP-FPM, Blade, Filament, Leserechte | SQLite und Laufzeitpfade, freigegebene Quellen |
| worker | Importe, Downloads, Indizes | Eigene Arbeitsordner, freigegebene Zielpfade |
| scheduler | Fällige Aufträge einreihen | Einmal je Installation |
| kiwix | Lokale Archive | Nur freigegebene ZIM-Dateien lesend unter /data |

Gemeinsames PHP-Image für App, Worker und Scheduler. Kiwix erst mit nutzbarem Archiv aktivieren oder kontrolliert im Leerzustand betreiben. Ein fehlender Kiwix-Dienst darf den Start der Webanwendung nicht verhindern. Die NAS-Vorlage bindet nur den Webserver an 127.0.0.1:8181. Keine direkte Portfreigabe für PHP, SQLite, Kiwix oder MLX durch ARK. Lege eine nachvollziehbare lokale Startvariante für andere Hosts bei.

Ein gemeinsames Compose-Projekt mit eigenen Netzwerken. Keine Abhängigkeit von vorhandenen Containern des Hosts. Für die Entwicklung auf Apple Silicon und Produktion auf AMD64 geeignete Images je Architektur prüfen. Release-Images versionieren und Verfügbarkeit vor Dokumentation nachweisen. Berücksichtige Docker Engine 24 und Compose 2.20.1. Keine implizite Abhängigkeit von neueren Compose-Funktionen. In der Release-Konfiguration Quellcode, Composer-Abhängigkeiten und gebaute Assets ins Image legen. Ein leerer Host-Ordner darf sie nicht überdecken. Schreibbare Daten außerhalb der Images halten.

## Daten und Berechtigungen

- Hostpfade über Variablen konfigurieren. Im Container feste interne Pfade nutzen. SQLite im lokalen Dateisystem mit einem gemeinsam gemounteten Verzeichnis für Datenbank und Begleitdateien. Migrationen einmal vor konkurrierenden Prozessen ausführen. Kleine Transaktionen und ein Download-Worker zum Einstieg. Datenbankbasierte Queue, Sessions und Cache.
- Einrichten über lokalen, dokumentierten Prozess ohne Standardpasswort. Einmaligen APP_KEY sicher erzeugen und bei Neustarts bewahren. Keine Secrets in Build-Argumenten, Git oder Logs. Nur dem vorgesehenen Reverse Proxy vertrauen. Zugelassene Hostnamen und URLs konfigurierbar machen.
- Kein pauschales Mounten des NAS-Stammordners. private anfangs gar nicht einbinden. Später eigene Berechtigungen für Anzeige, Download, Index, Vorschaubilder, Suche, Cache und KI. Auch Dateinamen und Trefferzahlen dürfen keine privaten Informationen verraten.
- Ein Datensatz pro Quelle mit stabiler ID, Typ, Titel, Sprache, Sichtbarkeit, Version, Status und letzter erfolgreicher Prüfung. Dateipfade unter erlaubten Wurzeln auflösen. Downloads über IDs. Adminaktionen autorisieren, validieren und protokollieren.
- Speichere Installationsdaten und Versionsstand getrennt von Wissensarchiven. Sichere SQLite konsistent, etwa über die SQLite-Backup-Funktion. Wiederherstellung auf separatem Testpfad prüfen.

## Suche und Inhalte

Ein Suchtreffer enthält Quell-ID, Titel, Textauszug, interne Ziel-ID, Sprache und Stand. Implementiere zuerst einen lokalen Suchanbieter, dann Kiwix als eigenen Adapter. Autorisierung vor der Suche. SQLite FTS5 für geeignete eigene Dokumente nach Verfügbarkeitsprüfung. ZIM-Inhalte direkt über Kiwix durchsuchen. Begrenze Ergebnisse und Wartezeiten pro Quelle. Kein vollständiger Wikipedia-Import nach SQLite.

Prüfe die Schnittstellen der verwendeten Kiwix-Version an einem kleinen echten Archiv. Dokumentiere getestete Endpunkte für Suche, Artikel und Medien. Archiv-HTML ist fremder Inhalt. Sichere Darstellung mit gepflegter Allowlist, interner Linkauflösung und isolierter Ausgabe. Keine ungeprüfte HTML-Ausgabe, aktiven Skripte oder externen Ressourcen. Teste Bilder, Umlaute, Anker, Weiterleitungen, Quellennachweise und fehlerhafte Archive.

## Aktualisierungen

Reihenfolge je Quelle · Katalog prüfen → Platz für alte und neue Version prüfen → in temporäre Datei auf demselben Volume laden → Größe, verfügbare Prüfsumme und Lesbarkeit prüfen → neue Version aktivieren → Testabfrage → bisherigen Stand gemäß Aufbewahrung freigeben. Bei Fehlern alten Stand reaktivieren. Keine vom Gast gewählten Downloadziele. Freigegebene Herkunft und Umleitungen prüfen. Fortsetzen nur bei passender Version. Große Dateien streamen, Fortschritt speichern und parallele Aktualisierungen derselben Quelle sperren.

## Erweiterungen

Karten mit MapLibre und PMTiles. HTTP-Bereichsanfragen, lokale Styles, Glyphen, Sprites und Attribution testen. Der Text von PDF-Dokumenten liegt in einer eigenen SQLite-Datei mit Volltextindex. Sie enthält nur Kopien, wird im Hintergrund über den Worker gefüllt und darf fehlen: Die Suche antwortet dann aus den Quellen selbst. Optionale KI nur über eine konfigurierte lokale Schnittstelle mit kurzen Zeitlimits und Quellenbelegen. Adresse, Modell und Parameter stehen in der Verwaltung, gesprochen wird die OpenAI-kompatible Schnittstelle. Seiten warten nie auf das Modell: Der Zustand wird im Hintergrund abgefragt und kurz zwischengespeichert. Das Modell erhält nur Textstellen aus Quellen, die für Leser freigegeben sind. Keine Weitergabe an externe Modelle. Suchergebnisse bleiben bei Ausfall sichtbar. Modelle und Karten nicht als Voraussetzung für die erste Installation behandeln.
