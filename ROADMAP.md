# ARK · Entwicklungsphasen und Abnahme

Die NAS-Vorbereitung ist im lokalen Profil festgehalten. Die folgenden Aufgaben betreffen das noch zu erstellende Projekt. Hake sie erst nach erfolgreicher Prüfung ab.

## Phase 1 · Bedienbarer Prototyp auf dem Mac

- [x] Bestehenden Ordner prüfen, Laravel einrichten, Frontend mit Blade, Tailwind und Alpine bauen. Filament-Administration unter /admin mit sicherem lokalem Erstzugang.
- [x] Zwei kurze, eigene deutsche Beispielartikel über einen optionalen Entwicklungs-Seeder bereitstellen. Zusätzlich einen unveröffentlichten Eintrag mit eindeutigem Suchwort als Negativtest anlegen.
- [x] Startseite, Suche mit GET-Parameter, Trefferliste, Artikelseite, Tag-/Nachtmodus und sinnvollen Leerzustand implementieren. Einen Artikel in Filament freigeben und wieder zurückziehen können.
- [x] Deutsche README.md mit vollständiger Gliederung, ausführbaren lokalen Befehlen und bereits gesicherten DSM-Vorbereitungsschritten schreiben. Offene Release-Schritte deutlich kennzeichnen.
- [x] Prüfen, dass ein Gast den unveröffentlichten Eintrag weder per Suche noch Direktlink sieht. Gastzugriff auf Adminfunktionen sperren. Testsuite und Asset-Build ausführen, Oberfläche auf Smartphone- und Desktopbreite prüfen.

**Abnahme** · Nach dem lokalen Build findet ein Leser „Kartoffeln“ und öffnet einen Artikel ohne externe Anfragen. Ohne Beispielinhalte funktioniert der Leerzustand. Für diese Phase wird kein NAS-Zugang benötigt.

### Prüfprotokoll Phase 1 · 21.12.2026

Umgebung: macOS auf Apple Silicon, PHP 8.4.17, Composer 2.9.2, Node 26.13.1, npm 11.20.0, SQLite 3.51. Laravel 13.48.0, Filament 5.12.7, Livewire 4.4.13, Tailwind CSS 4.3.5, Alpine.js 3.17.6, Vite 8.4.4, PHPUnit 12.5.50. Docker ist auf dem Mac nicht installiert und wurde für diese Phase nicht benötigt.

Geprüft und bestanden:

- `php artisan test` · 25 Tests, 206 Assertions. Abgedeckt: Leerzustand auf Start, Suche und Bibliothek. Suche nach „Kartoffeln“ bis zur Artikelseite mit Bild, Anker und internem Link. Umlaute, Groß-/Kleinschreibung, mehrere Suchwörter, Filter nach Quelle und Sprache, wörtlich behandelte Platzhalter, maskierte Ausgabe des Suchtexts. Unveröffentlichter Eintrag unsichtbar in Suche, Direktlink, Startseite, Themen und Bibliothek, ebenso Artikel einer zurückgezogenen Quelle. Gast wird von /admin zur Anmeldung geleitet, Konto ohne Admin-Kennzeichen erhält 403, kein Registrierungsweg. Freigeben und Zurückziehen über die Filament-Tabellenaktion. Befehl `ark:create-admin`. Entfernen von HTML, Skripten und unsicheren Links aus Artikeltext.
- `npm run build` · erfolgreich, CSS 14 kB und JS 54 kB, keine Webfonts.
- `vendor/bin/pint --test` · ohne Befund.
- Sichtprüfung mit lokalem Server und Headless-Browser (Brave, über DevTools-Protokoll gesteuert) bei 375, 768 und 1440 px in hellem und dunklem Schema: Start, Suche, Bibliothek, Artikel, 404, Leerzustand mit leerer Datenbank, Anmeldeseite der Verwaltung. Kein horizontales Überlaufen. Sämtliche protokollierten Netzwerkanfragen gingen an den lokalen Server. Umschalter Automatisch → Hell → Dunkel funktioniert, die Auswahl bleibt nach neuem Seitenaufruf erhalten. Bedienelemente außerhalb des Fließtexts sind mindestens 44 px hoch.
- Kontraste der Farbpaare aus DESIGN.md rechnerisch geprüft: kleinster Wert 5,9 zu 1 (Sekundärtext auf hellem Hintergrund).

Nicht geprüft, bitte bei der Abnahme beachten:

- Kein Test auf einem echten Smartphone, nur emulierte Breiten. Kein Test mit 200 % Zoom, Screenreader oder vollständiger Tastaturbedienung von Hand.
- Die Anmeldung an der Verwaltung und das Bearbeiten wurden nicht von Hand im Browser durchgeklickt, nur über automatisierte Tests. Die Verwaltung innerhalb der Anmeldung wurde nicht visuell geprüft.
- Die DSM-, AdGuard- und Reverse-Proxy-Schritte der README stammen aus der gemeldeten Vorbereitung und wurden in dieser Phase nicht am Gerät nachvollzogen.
- Kein Git-Repository vorhanden, es wurde nichts committet.

Entscheidungen dieser Phase:

- Öffentliche Seiten nutzen ausschließlich das eigene Blade-Layout. Filament liefert nur /admin, mit Systemschrift und lokal gezeichnetem Avatar, damit auch dort nichts von außen geladen wird.
- Sichtbarkeit hat eine einzige Regel (`Article::visibleToReaders`): Artikel und Quelle müssen beide freigegeben sein. Nicht freigegebene Artikel antworten wie unbekannte mit 404.
- Die Suche ist ein lokaler Anbieter über eine normalisierte Textspalte (SQLite `LIKE` unterscheidet Umlaute sonst nach Groß- und Kleinschreibung). FTS5 und der Kiwix-Adapter folgen mit ihrem Anwendungsfall.
- Artikeltext ist Markdown. HTML wird entfernt, Bilder werden nur von lokalen Pfaden ausgegeben, externe Links sind gekennzeichnet.
- Erstzugang nur über `php artisan ark:create-admin`, kein Standardpasswort, Admin-Kennzeichen nicht massenweise zuweisbar.

## Phase 2 · Portable Installation

- [ ] Compose, Dockerfiles, .env.example und Installationspaket für Mac-Entwicklung und Linux-Host erstellen. Persistenz, Erststart und Neustart ohne Datenverlust prüfen.
  - Erledigt und auf Linux geprüft: `Dockerfile`, `deploy/compose.yaml`, `deploy/.env.example`, Erststart, Persistenz, Neustart.
  - Vorgebaute Images werden seit dem 22.12.2026 von GitHub veröffentlicht. Offen: Start auf dem Mac (kein laufendes Docker vorhanden).
- [x] Netzwerk, UID/GID, Schreibrechte und gleichzeitige Prozesse testen. Start ohne Kiwix-Daten, MLX oder WAN nach vorbereitetem Image-Download gewährleisten.
- [ ] DSM- und AdGuard-Kapitel der README vollständig anhand der tatsächlichen Konfiguration umsetzen. Vorhandenes AdGuard überspringt Neuinstallation. DNS-Fehler und Rückweg durchspielen.
- [ ] Lokale Compose-Prüfung und NAS-Installation getrennt protokollieren. Mit Freigabe des Eigentümers NAS-Test durchführen.
  - Compose-Prüfung protokolliert, siehe unten. Die NAS-Installation hat der Eigentümer am 22.12.2026 selbst durchgeführt, siehe „NAS-Installation“.

### NAS-Installation · 22.12.2026

Durchgeführt vom Eigentümer auf der Referenzinstallation (DS220+, `amd64`) nach Anleitung. Die folgenden Punkte beruhen auf seinen Rückmeldungen, nicht auf eigener Prüfung am Gerät.

Gemeldet:

- Registrierung `ghcr.io` im Container Manager eingetragen, Erstellen des Projekts scheiterte danach mit `unauthorized`. Nach `sudo docker login ghcr.io` per SSH ließ sich das Projekt mit `deploy/compose.yaml` und den vorgebauten Images erstellen.
- Anmeldung in der Verwaltung gelungen, nach Anlegen des Kontos, Reverse-Proxy-Regel und DNS-Umschreibung.
- Archiv „Klimawandel von Wikipedia“ (mini) über Verwaltung → Downloads geladen, „Klimawandel ist drin“.

- Der Container `worker` beendete sich stündlich („Maximum runtime“), DSM verschickte dazu jedes Mal eine E-Mail. Ursache war der beabsichtigte stündliche Neustart des Workers. Geändert in `1dde06e`: Der Container läuft durch, nur der Prozess wird ersetzt. Lokal mit 4 Sekunden Laufzeit geprüft (zwei Wechsel, sauberes Ende nach TERM), nicht im Container über eine volle Stunde.
- Aktualisieren auf die neueren Images: „Update hat geklappt“.
- Suche und Lesen am Handy: „Am Handy passt auch“.

Nicht gemeldet und deshalb offen: ob die stündlichen E-Mails nach dem Update ausbleiben, Zustand der einzelnen Container, Ergebnis des `curl`-Tests am NAS, Betrieb ohne Internet, Neustart des NAS, DNS-Fehler und Rückweg.

### Prüfprotokoll Compose · 22.12.2026

Ort der Prüfung: GitHub Actions, `ubuntu-latest`, linux/amd64, Docker Engine 29.4.2 mit Docker Compose 2.20.1 (die Compose-Version der Referenzinstallation, eigens heruntergeladen). Nicht auf dem Mac und nicht auf dem NAS. Der Ablauf steht in `docker/smoke-test.sh` und läuft bei jedem Push.

Geprüft und bestanden:

- Bau beider Images (`app` mit PHP 8.4 FPM auf Alpine, `web` mit nginx 1.30) aus dem Quellcode. Code, Composer-Pakete und gebaute Assets liegen im Image.
- Erststart mit leerem Laufzeitordner: Migrationen laufen einmal im Dienst `app`, bevor `worker` und `scheduler` starten. Startseite zeigt den Leerzustand.
- UID/GID: `app`, `worker` und `scheduler` laufen als vorgegebener Benutzer ohne Root-Rechte. Alle Dateien im Laufzeitordner gehören diesem Benutzer. Bei falscher Benutzernummer endet der Start mit einer verständlichen Meldung.
- Anwendungsschlüssel wird einmal erzeugt, ist nur für den Besitzer lesbar und bleibt bei Neuaufbau unverändert.
- Netzwerk: Nur nginx ist veröffentlicht, und nur auf 127.0.0.1. PHP-FPM hat keine Portfreigabe.
- Statische Dateien über nginx, Sicherheitskopfzeilen, kein Zugriff auf `.env` oder fremde PHP-Dateien, Gast wird von /admin zur Anmeldung geleitet, keine Registrierung, unbekannter Hostname wird mit 400 abgelehnt.
- Suche nach „Kartoffeln“ bis zum Artikel mit Bild. Negativtest: Suchwort des unveröffentlichten Eintrags ohne Treffer, Direktlink 404.
- Gleichzeitige Prozesse: 60 parallele Leseanfragen während fünf Schreibvorgängen, alle erfolgreich. SQLite im WAL-Modus mit Wartezeit bei Sperren.
- Ausfall von `app`: nginx bleibt erreichbar, liefert statische Dateien und 504, nach dem Start von `app` wieder 200.
- Neuaufbau (`down`, `up`) und Neustart: Inhalte und Schlüssel bleiben erhalten.
- Ohne WAN: Container per Firewall-Regel vom Internet getrennt (Sperre nachgewiesen), danach Neustart, Suche, Artikel und Anmeldeseite der Verwaltung erfolgreich.
- Zusätzlich im selben Lauf: `php artisan test` (25 Tests), `npm run build`, `vendor/bin/pint --test`.

Nicht geprüft:

- Docker Engine 24.0.2 (auf dem Prüfrechner lief 29.4.2), Synology-Dateisystem und -Rechte, Container Manager, DSM Reverse Proxy.
- Start auf macOS und auf `arm64`.
- `ark:create-admin` innerhalb des Containers und die Anmeldung über den Browser.
- Neustart des Hosts (Verhalten von `restart: unless-stopped` ohne Startreihenfolge).
- Kiwix und MLX sind noch nicht Teil des Compose-Projekts. Der Start ohne sie ist damit gegeben, aber kein eigener Testfall.

Entscheidungen dieser Phase:

- Ein Dockerfile mit zwei Zielen. Die Container laufen als `PUID:PGID`, deshalb schreibt Laravel auch seine Start-Caches in den eingebundenen Speicherpfad.
- Der Anwendungsschlüssel entsteht beim ersten Start in `runtime/database/app.key`, damit Einsteiger keinen Befehl dafür brauchen. Ein vorhandener Schlüssel kann über `APP_KEY` vorgegeben werden.
- Konfiguration der Installation liegt in `deploy/.env`, getrennt von der `.env` der lokalen Entwicklung.
- `ARK_ALLOWED_HOSTS` und `ARK_TRUSTED_PROXIES` sind vorbereitet und standardmäßig leer. Ohne Eintrag wird keinem Proxy geglaubt.
- Images werden bisher nur gebaut und getestet, nicht veröffentlicht.

## Phase 3 · Erstes echtes Wissensarchiv

- [x] Kleines ZIM erkennen, aktivieren und durchsuchen. Originalquellen, Bilder, Navigation und lesbare Fehlerzustände in ARK integrieren.
  - Lokal auf dem Mac und im Compose-Projekt in GitHub Actions geprüft (siehe „Kiwix im Compose-Projekt“). Offen: das NAS.
- [ ] Katalog, Download, Fortschritt, freigabepflichtige Aktivierung und geplante Aktualisierung umsetzen. Platzmangel und Abbruch simulieren. Letzte Version muss lesbar bleiben.
  - Umgesetzt und mit nachgestellten Serverantworten getestet: Katalog, Download, Fortschritt, Abbruch, Fortsetzen, Platzprüfung, Prüfsumme, Aktivierung nur nach Freigabe, geplante Aktualisierung mit Aufräumen (siehe „Geplante Aktualisierung“). Echter Download auf dem Mac durchgeführt, auf dem NAS vom Eigentümer gemeldet. Offen: ein echter Wechsel auf eine neuere Fassung.
- [ ] README bis zum ersten echten Suchtreffer und Offline-Neustart vervollständigen. Prüfen, dass ein Leser ohne Zugriff auf DSM oder Mac zurechtkommt.

### Prüfprotokoll Archivanbindung · 22.12.2026

Umgebung: macOS auf Apple Silicon, `kiwix-serve` aus kiwix-tools 3.8.2 (arm64) auf 127.0.0.1, Archiv `wikipedia_de_climate-change_mini_2026-10.zim` (7,6 MB, 3531 Einträge, Prüfsumme mit der veröffentlichten SHA-256 verglichen). Archiv und Werkzeug liegen außerhalb von Git.

Getestete Kiwix-Endpunkte:

| Zweck | Anfrage | Beobachtet |
|---|---|---|
| Archive auflisten | `GET /catalog/v2/entries` | OPDS-Feed mit Titel, Sprache (`deu`), Name, Variante, Anzahl, Datum und Verweis `/content/{Kennung}` |
| Suche | `GET /search?books.name={Kennung}&pattern=…&format=xml&start=…&pageLength=…` | RSS mit Titel, Verweis, Textauszug und Gesamtzahl. Ohne Treffer 200 mit Gesamtzahl 0, unbekannte Kennung 400 |
| Artikel und Medien | `GET /content/{Kennung}/{Pfad}` | 200 mit HTML oder Bild, 302 bei Weiterleitungen (auch mit Umlauten), 404 bei unbekanntem Pfad |

Geprüft und bestanden:

- `php artisan test` · 44 Tests, davon 19 neu für Archive. Sie arbeiten mit eigenen kleinen Nachbildungen der Kiwix-Antworten, nicht mit Wikipedia-Inhalten.
- Erkennen über „Archive suchen“, zunächst nicht freigegeben und für Leser unsichtbar. Freigeben und Zurückziehen in der Quellenliste. Eine neue Version desselben Archivs aktualisiert die vorhandene Quelle und behält Freigabe und Titel.
- Suche über mehrere Quellen, nach Quelle gruppiert, mit Verweis auf alle Treffer einer Quelle und Blättern. Sprachfilter.
- Leseseite im ARK-Layout mit Quelle, Stand, Inhaltsverzeichnis, internen Verweisen, Ankern, Fußnoten und dem Lizenzhinweis des Archivs. Bilder der Archiv-Startseite werden über ARK ausgeliefert.
- Bereinigung des fremden HTML über eine feste Liste erlaubter Elemente und Attribute: keine Skripte, Stile, Formulare, Ereignisattribute, keine Bilder oder Ressourcen von fremden Servern, kein Verlassen des Archivs über Pfade. Andere Dateitypen als Bilder werden nicht durchgereicht.
- Fehlerzustände: Kiwix nicht erreichbar oder nicht eingerichtet (Suche nennt die Quelle und durchsucht die übrigen weiter, Leseseite antwortet mit 503 und Hinweis), unbekannter Eintrag 404, kaputtes HTML.
- Mit dem echten Archiv im Headless-Browser bei 375 und 1440 px: Suche nach „Gletscher“, Artikel „Gletscher“ und „Treibhauseffekt“, Weiterleitung „Gletscherrückgang“, Archiv-Startseite mit Bildern. Kein horizontales Überlaufen, alle Anfragen gingen an den lokalen ARK-Server.

Nicht geprüft:

- Artikel mit Bildern im Fließtext, großen Tabellen oder Formeln. Die Variante „mini“ enthält nur Einleitungen ohne Artikelbilder. Formeln (`math`) werden derzeit entfernt.
- Andere Archive als Wikipedia, andere Kiwix-Versionen, fehlerhafte ZIM-Dateien, mehrere Archive gleichzeitig.
- Kiwix im Compose-Projekt und auf dem NAS. Dateigröße der Archive wird noch nicht angezeigt.
- Die Schaltflächen in der Verwaltung wurden nur über automatisierte Tests bedient.

Entscheidungen:

- ARK erfährt von Archiven über den Katalog von Kiwix und braucht selbst keinen Zugriff auf die ZIM-Dateien.
- Suchtreffer werden je Quelle gezeigt und nicht zu einer gemeinsamen Rangliste vermischt, weil die Quellen unterschiedlich gewichten.
- Kennungen aus dem Archiv erhalten das Präfix `z-`, damit sie nicht mit Kennungen der ARK-Seite kollidieren.

### Vorgebaute Images · 22.12.2026

Entscheidung des Eigentümers: Gebaut wird auf GitHub, das NAS lädt nur Images. `deploy/compose.yaml` enthält deshalb keine Bauanweisungen mehr, sie stehen in `deploy/compose.build.yaml`. Der Compose-Job der CI veröffentlicht nach bestandenem Installationstest genau die getesteten Images des Hauptzweigs als `ghcr.io/lars-friedrich-hmf/ark-app`, `ark-web` und `ark-kiwix` mit den Marken `latest` und `sha-<Commit>`. Nur `amd64`. Die Images sind privat wie das Repository.

Geprüft in GitHub Actions (Lauf zu Commit `37a3a24`, Compose 2.20.1, Docker Engine 29.4.2, `linux/amd64`): Installationstest bestanden, danach alle drei Images mit beiden Marken veröffentlicht. Der Lauf davor schlug beim Veröffentlichen des Kiwix-Images fehl („denied“), weil es Schichten des offiziellen Kiwix-Images aus derselben Registry enthielt. Seitdem werden nur die Programme in ein eigenes Alpine-Image kopiert.

Nicht geprüft: Laden der Images auf dem NAS, Anmeldung des NAS an der Registry, `arm64`.

### Kiwix im Compose-Projekt · 22.12.2026

Umgesetzt: Dienst `kiwix` mit den unveränderten Programmen aus `ghcr.io/kiwix/kiwix-tools:3.8.2` in einem schlanken Alpine-Image und eigenem Startskript `docker/kiwix/start.sh`. Er startet mit leerer Bibliothek, sieht alle 15 Sekunden in den Ordner `ARK_ZIM_PATH`, übernimmt nur Dateien mit der Endung `.zim`, deren Größe sich nicht mehr ändert, und überspringt unlesbare Dateien. Der Dienst läuft als `PUID:PGID`, liest den Ordner nur, hat keinen veröffentlichten Port und hängt an einem internen Netz ohne Weg nach außen. ARK hängt nicht von seinem Start ab. Neuer Befehl `ark:sync-archives`.

Geprüft:

- Startskript auf dem Mac mit den Programmen aus kiwix-tools 3.8.2: Start ohne Archive, Archiv dazulegen (ohne Neustart übernommen), kaputte Datei wird gemeldet und übersprungen, Archiv entfernen, sauberes Beenden.
- `php artisan test` mit 48 Tests, davon einer neu für `ark:sync-archives`.
- Das Image `ghcr.io/kiwix/kiwix-serve:3.8.2` existiert für `amd64` und `arm64` (Abfrage der Registry). Sein Aufbau wurde im Quelltext nachgelesen.

- In GitHub Actions mit dem echten Testarchiv (7,6 MB, Prüfsumme verglichen): Kiwix läuft als `PUID` ohne Archive, hat keinen Weg ins Internet, übernimmt keine `.part`-Datei, übernimmt das Archiv ohne Neustart. Das Archiv ist bis zur Freigabe unsichtbar, danach durchsuchbar und lesbar. Bei gestopptem Kiwix antwortet die Archivseite mit 503, eigene Inhalte bleiben lesbar. Archiv und Freigabe überstehen Neuaufbau, Neustart und den Betrieb mit gesperrtem Internet.

Nicht geprüft:

- NAS, Dateien mit mehreren Gigabyte, sehr viele Archive.

### Download aus dem Katalog · 22.12.2026

Umgesetzt: Verwaltung → „Downloads“ mit Suche im öffentlichen Katalog des Kiwix-Projekts (`opds.library.kiwix.org`, Format am 22.12.2026 an einer echten Antwort geprüft), Download im Hintergrund über den Worker, Fortschritt, Abbrechen, erneutes Versuchen mit Fortsetzen. Die Datei entsteht als `.zim.part` und wird erst nach Vergleich mit der veröffentlichten SHA-256 umbenannt. Angenommen werden nur HTTPS-Adressen von `download.kiwix.org` und Unterdomänen. Nach dem Download wird das Archiv als nicht freigegebene Quelle eingetragen.

Geprüft (`php artisan test`, 64 Tests, davon 16 neu, alle mit nachgestellten Serverantworten und eigenen Testdaten):

- Erfolgreicher Download, falsche Prüfsumme (Datei verworfen), fehlende Prüfsumme (kein Download).
- Abgebrochene Übertragung: Teil bleibt erhalten, zweiter Versuch fordert nur den Rest an und ergibt die vollständige Datei.
- Platzmangel: Ein Download, der größer als der freie Speicher ist, startet nicht.
- Abbrechen eines wartenden und eines laufenden Downloads, Erkennen eines hängen gebliebenen Downloads.
- Fremde Adressen, HTTP und Dateinamen mit Pfadanteilen werden abgelehnt.
- Seite nur für Administratoren. Start aus dem Katalog, kein doppelter Download desselben Archivs.

Echter Durchlauf auf dem Mac (ohne Container): Katalog nach „klimawandel“ abgefragt, Variante „mini“ (7.966.031 Bytes) über den Worker geladen, Kiwix lief mit `docker/kiwix/start.sh` über einen zunächst leeren Ordner.

- Erster Versuch schlug fehl und deckte einen Fehler auf: Der Katalog nennt die Größe gerundet (7.966.720 Bytes), ARK hielt die vollständige Datei deshalb für abgebrochen. Behoben: Maßgeblich ist jetzt die Größe, die der Server für die Übertragung nennt, und am Ende die Prüfsumme. Test ergänzt.
- „Erneut versuchen“ übernahm danach den vorhandenen Teil ohne erneute Übertragung (Server antwortet 416), die Prüfsumme stimmte, die Datei wurde umbenannt.
- Kiwix bot das Archiv etwa 20 Sekunden später an, der automatische Abgleich lief 45 Sekunden nach dem Download, Suche und Artikel waren danach lesbar.
- Der vollständige Weg ohne vorhandenen Teil lief seit der Korrektur nur im automatischen Test, nicht noch einmal echt.

Nicht geprüft:

- Der Download über ARK lief nicht im Container. Der Compose-Test lädt sein Testarchiv mit `curl`.
- Die Quelle war aus einem früheren Test bereits freigegeben. Dass ein frisch geladenes Archiv zunächst unsichtbar bleibt, ist nur automatisch getestet.
- Volllaufen des Speichers während des Schreibens. Geprüft ist nur die Prüfung vor dem Start.
- Die Katalogsuche im Dialog wurde nicht im Browser bedient. Sehr große Dateien und langsame Leitungen.
- Geplante Aktualisierung und das Aufräumen älterer Fassungen fehlten zu diesem Zeitpunkt (siehe nächster Abschnitt).

### Geplante Aktualisierung · 22.12.2026

Umgesetzt: Schalter „Automatisch aktualisieren“ je Archiv (aus als Vorgabe), Befehl `ark:update-archives`, täglich um 04:15 Uhr über den Scheduler. Der Befehl gleicht mit Kiwix ab, entfernt abgelöste Dateien und fragt den öffentlichen Katalog mit `name=` nach der neuesten Fassung (Parameter am 22.12.2026 an einer echten Antwort geprüft). Eine neuere Fassung wird über den vorhandenen Download-Weg geladen. Die Quelle wechselt beim Abgleich auf die neue Fassung und behält ihre Freigabe. Ältere Dateien desselben Archivs werden erst gelöscht, wenn die Datei der aktuellen Fassung vorhanden ist und Kiwix sie anbietet.

Geprüft (`php artisan test`, 75 Tests, davon 11 neu, mit nachgestellten Serverantworten und eigenen Testdaten):

- Neuere Fassung wird einmal eingereiht, ein zweiter Lauf startet nichts doppelt. Aktuelles Archiv bleibt unberührt.
- Ohne markiertes Archiv geht keine einzige Anfrage hinaus.
- Vom Administrator abgebrochener Download wird nicht neu gestartet, ein fehlgeschlagener schon.
- Die alte Datei bleibt, solange Kiwix nur die alte Fassung anbietet. Nach dem Wechsel ist sie weg, andere Varianten und `.part`-Dateien bleiben, die Freigabe bleibt.
- Nicht markierte Archive verlieren nie Dateien. Fehlt die aktuelle Datei, wird nichts gelöscht.
- Ohne Internet meldet der Lauf den Fehler und ändert nichts. Der Zeitplan ist eingetragen. Der Schalter lässt sich in der Verwaltung setzen.

Echter Lauf auf dem Mac: Archiv „Klimawandel“ markiert, `php artisan ark:update-archives` gegen den echten Katalog ergab „0 Download(s) gestartet, 0 abgelöste Datei(en) entfernt“. Das ist richtig, der Katalog bietet dieselbe Fassung 2026-10 an.

Nicht geprüft:

- Ein echter Wechsel auf eine neuere Fassung, weil es derzeit keine gibt.
- Der Lauf über den Scheduler im Container und auf dem NAS.
- Der Schalter wurde nicht im Browser bedient, weder mobil noch am Desktop, nur über den automatischen Test.
- Archive, deren Dateiname nicht auf `_JJJJ-MM.zim` endet: Sie werden aktualisiert, alte Dateien bleiben aber liegen.

### Überarbeitung der Gestaltung · 22.12.2026

Anlass: Rückmeldung des Eigentümers nach der ersten Sichtprüfung (Farben unschön und lieblos, Inhalt nur in einem Drittel der Breite, Tabellen mit eigenem Scrollbereich wirken wie ein eingebetteter Rahmen, Infobox am Beispiel „Wasserstoff“ unbrauchbar).

Geändert: neue Farbpalette und Serifenschrift für Überschriften und Lesetext (siehe DESIGN.md), Startseite mit mittiger Suche und Höhenlinien, Karten im Raster, Leseansicht mit Begleitspalte oder mittiger Textspalte, Infobox als Steckbrief „Auf einen Blick“ neben dem Text, Tabellen ohne Rahmen und mit Umbruch, Ziertabellen ohne Inhalt und Kategorienlisten werden entfernt, Fußnoten und Lizenzhinweis treten zurück.

Geprüft: `php artisan test` mit 47 Tests bestanden, `npm run build`, `vendor/bin/pint`. Im Headless-Browser bei 375 und 1440 px, hell und dunkel: Startseite, Suche, Bibliothek, eigener Artikel, Archivartikel „Wasserstoff“ und „Gletscher“. Kein horizontales Überlaufen (vorher 343 px bei „Wasserstoff“ auf 375 px), keine externen Anfragen. Kontraste rechnerisch: Text mindestens 5,1 zu 1, Rahmen von Eingabefeldern mindestens 3,3 zu 1.

Nicht geprüft: Abnahme durch den Eigentümer steht aus. Kein echtes Smartphone, kein 200 % Zoom. Nachgebessert und am Desktop bei 1440 px gesichtet: verschachtelte Tabellen im Steckbrief (Isotope, NMR) passen ohne Wortumbruch, die leere Überschrift „Eigenschaften“ entfällt. Auf 375 px dafür nur das Überlaufen gemessen (0 px), nicht gesichtet.

### Sicherung der Datenbank · 22.12.2026

Vorgezogen aus Phase 4. Umgesetzt: Befehl `ark:backup`, täglich um 03:40 Uhr über den Scheduler. Er schreibt mit `VACUUM INTO` eine konsistente Kopie der SQLite-Datenbank im laufenden Betrieb, prüft sie mit `PRAGMA integrity_check`, legt den Anwendungsschlüssel dazu und behält die letzten sieben Sicherungen. In der Compose-Installation liegt das Ziel in `runtime/database/backups`, ein neuer Ordner oder ein neues Volume ist nicht nötig.

Geprüft (`php artisan test`, 80 Tests, davon 5 neu, auf einer Datenbankdatei statt der Speicherdatenbank):

- Die Sicherung ist eine vollständige, lesbare Datenbank mit Schlüssel, nur für den Besitzer lesbar.
- Zurückkopieren nach dem dokumentierten Weg stellt eine gelöschte Quelle wieder her.
- Aufbewahrung: Nur die neuesten bleiben, fremde Ordner werden nicht angefasst.
- Ein fehlgeschlagener Lauf hinterlässt nichts Halbfertiges und löscht keine ältere Sicherung.

Echter Lauf auf dem Mac: `php artisan ark:backup` bei laufendem Entwicklungsserver, Seite danach weiter erreichbar. Auf einer Kopie der Entwicklungsdatenbank: Sicherung, alle Artikel gelöscht (0), Sicherung zurückkopiert, danach wieder 3 Artikel und 2 Quellen.

Im Container geprüft (GitHub Actions, Lauf zu Commit `4b031c1`): Sicherung im laufenden Betrieb, Artikel gelöscht (404), Projekt angehalten, Datenbank zurückkopiert, gestartet, Artikel wieder lesbar.

Nicht geprüft:

- Der nächtliche Lauf über den Scheduler, das NAS, die Aufnahme in Hyper Backup.
- Wiederherstellung auf einem anderen Gerät und nach Verlust des Schlüssels. Sicherung unter hoher Schreiblast.

### Versionsanzeige · 22.12.2026

Umgesetzt: Der automatische Bau schreibt Commit und Bautag in das App-Image (`ARK_VERSION`, `ARK_BUILD_DATE`). Die Verwaltung zeigt beides am Fuß jeder Seite. Keine Abfrage nach außen, keine Meldung über neuere Versionen.

Geprüft: `php artisan test` (81 Tests, davon 1 neu): Angabe erscheint in der Verwaltung, Leseseiten nennen sie nicht, ohne Angabe steht „Entwicklungsstand“.

Im Container geprüft (GitHub Actions, Lauf zu Commit `4b031c1`): Das gebaute Image kennt seine Version.

Nicht geprüft: Aussehen im Browser (mobil und Desktop).

### Veröffentlichung · 22.12.2026

Auf Wunsch des Eigentümers: Repository neu und öffentlich angelegt, mit frischer Historie, MIT-Lizenz und ohne das lokale Installationsprofil und interne Arbeitsdateien. Das frühere private Repository und seine Images hat der Eigentümer gelöscht. Ältere Abschnitte dieser Datei nennen Commits aus der früheren Historie, die es hier nicht mehr gibt.

Geprüft:

- GitHub Actions, Lauf zu Commit `4b031c1`: Tests, Asset-Build und der vollständige Installationstest bestanden, alle drei Images veröffentlicht.
- Die Images `ark-app`, `ark-web` und `ark-kiwix` lassen sich ohne Anmeldung abfragen (Marken und Manifest von `latest` anonym abgerufen).
- Beobachtung: Der erste Push eines neuen Pakets wird von der Registry einmal mit „denied“ abgelehnt, der nächste Versuch gelingt. Das hat zwei Läufe scheitern lassen. Der Veröffentlichungsschritt versucht es jetzt bis zu dreimal.

Vom Eigentümer am 22.12.2026 gemeldet: Laden der öffentlichen Images auf dem NAS ohne Anmeldung „hat geklappt“, das Zugriffstoken ist gelöscht.

Nicht geprüft: `arm64`.

### Restarbeiten der Phasen 2 bis 4 · 22.12.2026

Umgesetzt:

- Verwaltung → Dashboard → „Nach neuer Version suchen“: fragt nach Bestätigung die Registry, welche Version das veröffentlichte Image hat. Von selbst fragt ARK nie. Ein Fund steht danach am Fuß der Verwaltung.
- Sicherung vor einer Aktualisierung: Stehen beim Start Änderungen an der Datenbank an, schreibt ARK zuerst eine Sicherung.
- CI: Installationstest zusätzlich auf `arm64`, Images für beide Architekturen unter einer Marke, danach eine Installation nur aus `compose.yaml` und `.env.example` mit den gerade veröffentlichten Images (Weg A der README).
- README: Neuinstallation von AdGuard Home, DNS-Fehlerhilfe und Rückweg, geplante Aufgabe zum Aktualisieren, Rückkehr zur vorherigen Version, Deinstallation.

Geprüft:

- `php artisan test`: 89 Tests, davon 8 neu (Versionsabfrage mit nachgestellter Registry, Sicherung nur bei anstehender Datenbankänderung, keine Abfrage beim bloßen Öffnen der Verwaltung).
- Versionsabfrage echt gegen `ghcr.io` vom Mac: Antwort `329dc80` vom 22.12.2026.
- GitHub Actions, Lauf zu Commit `c1f3337`: Tests, Installationstest auf `amd64` und auf `arm64` bestanden, Images beider Architekturen unter `latest` und `sha-c1f3337` zusammengeführt (anonym abgefragt: `amd64` und `arm64` vorhanden), danach Installation nur aus `compose.yaml` und `.env.example` mit diesen Images: alle fünf Dienste laufen, Startseite und Anmeldeseite antworten, das Image nennt seine Version.
- Verwaltung im Headless-Browser mit einem Testkonto, 1440 px hell und 375 px dunkel: Dashboard mit Knopf und Meldung „Zuletzt veröffentlicht“, Fußzeile mit Versionsangabe, Formular der Quelle mit dem Schalter „Automatisch aktualisieren“, Quellenliste. Kein waagerechtes Überlaufen, keine Fehler in der Konsole, keine Anfrage an fremde Server beim Öffnen der Seiten.

Nicht geprüft:

- Die Meldung „Neuere Version verfügbar“ im Browser. Lokal läuft ARK ohne Versionsangabe, dort erscheint „Zuletzt veröffentlicht“. Der Fall ist automatisch getestet.
- Alle mit 🚧 markierten Schritte der README: Neuinstallation von AdGuard Home, DNS-Fehlerhilfe, geplante Aufgabe in DSM, Rückkehr zur vorherigen Version, Löschen der Daten bei der Deinstallation.
- ARK auf einem echten Gerät mit `arm64`.
- Eine Installation in leerer Umgebung durch einen Menschen, der nur die README kennt.

### Viele Archive auf einmal · 22.12.2026

Umgesetzt: Befehl `ark:download-archives` (Namen als Argumente oder Datei, Variante mit Doppelpunkt, `--dry-run`, Rückfrage, kleinste zuerst) und Sammelaktionen „Ausgewählte freigeben“ und „Ausgewählte zurückziehen“ in der Quellenliste.

Geprüft:

- `php artisan test`: 96 Tests, davon 7 neu (Liste mit Kommentaren, Probelauf, Rückfrage, unbekannte Namen und Varianten, bereits vorhandene oder ladende Archive, kein Internet, Sammelfreigabe).
- Probelauf auf dem Mac gegen den echten Katalog mit einer Liste von 75 Archiven: alle gefunden, Summe 429,5 GB. Nichts geladen.

Nicht geprüft:

- Das tatsächliche Einreihen und Abarbeiten vieler Downloads nacheinander, der Befehl im Container.
- Die Leseansicht mit Archiven, die nicht von Wikipedia stammen (Stack Exchange, DevDocs, iFixit und andere). ARK liefert nur Textseiten und Bilder aus. PDF-Sammlungen, Karten und Simulationen sind damit nicht nutzbar.
- Die Sammelaktionen im Browser.

### Originalansicht für Archive und PDF-Dokumente · 22.12.2026

Anlass: ARK zeigte aus Archiven nur bereinigte Textseiten und Bilder. Archive, die kleine Web-Anwendungen sind oder aus PDF-Dateien bestehen, waren damit nicht nutzbar.

Umgesetzt:

- Darstellung je Archiv: Leseansicht (wie bisher) oder Originalansicht. Neue Archive bekommen die Originalansicht, außer sie gehören zu den Wikis der Wikimedia-Projekte.
- Originalansicht: unveränderte Archivseiten in einem Rahmen unter der Kopfzeile von ARK, ausgeliefert als Datenstrom mit Teilabrufen.
- Zweite Adresse (`ARK_ARCHIVE_URL`, eigener Port des Webservers): Archivseiten haben dort eine eigene Herkunft und erreichen weder Sitzung noch Verwaltung von ARK. Unter ihr wird nur `/original/…` beantwortet. Ohne sie läuft die Originalansicht auf der Adresse von ARK in einer Abschottung ohne Herkunft.
- PDF-Dateien aus Archiven zeigt der Browser im Rahmen an.
- Eigene Artikel: bis zu 20 PDF-Dokumente als Anhang, Auslieferung nur bei freigegebenem Artikel und freigegebener Quelle.
- Suche: Archive ohne Volltextindex gelten nicht mehr als „nicht erreichbar“.
- Speicherorte für Sicherungen und Anhänge stehen jetzt fest im Image und hängen nicht mehr davon ab, ob die `compose.yaml` der Installation die passende Zeile schon enthält.
- Die Verwaltung zeigt angehängte Dateien über Adressen unter `/anhang/…`, die mit dem Schlüssel der Anwendung signiert sind und nach kurzer Zeit verfallen. Ohne gültige Signatur gibt es dort nichts.

Geprüft:

- `php artisan test`: 114 Tests, davon 18 neu (Rahmenseite, Abschottung mit und ohne zweite Adresse, gefälschte Host-Angabe, abschließender Schrägstrich, PDF mit Teilabruf, Sichtbarkeit, Pfade, Darstellung neuer Archive, Dokumente an Artikeln).
- Auf dem Mac mit zwei Entwicklungsservern als erste und zweite Adresse und sechs echten kleinen Archiven, geladen über `ark:download-archives` (erster echter Lauf des Sammelbefehls, sechs Downloads nacheinander): DevDocs Bash, Stack Exchange Sustainability, NHS Medicines, Open Textbook Library (sl), PhET (oc), `zimgit-water`. Alle zeigen im Headless-Browser ihre Startseite mit funktionierender Bedienung, eine PDF-Datei aus `zimgit-water` erscheint im Rahmen. Bildschirmfotos bei 1440 px, zwei bei 375 px gesichtet.
- Ohne zweite Adresse (strenge Abschottung) starteten Open Textbook Library, PhET und `zimgit-water` nicht, DevDocs schon. Das ist der Grund für die zweite Adresse.
- Dokument an einem Artikel: Anzeige unter dem Artikel bei 1440 px hell und 375 px dunkel, Abruf der Datei. Im Artikelformular der Verwaltung im Headless-Browser: vorhandene Datei wird angezeigt, eine Test-PDF hochgeladen und gespeichert, danach unter dem Artikel sichtbar. Keine Konsolenfehler, kein Überlauf bei 1440 und 375 px.
- CI zu `62367c4`: alle sechs Jobs erfolgreich, darunter der neue Schritt „Originalansicht“ im Compose-Test auf amd64 und arm64 (zweite Adresse hinter nginx, Abschottung auf beiden Adressen, nichts außer Archivinhalten erreichbar) und die Installation nach Weg A.
- Fehler nach der ersten Fassung, auf dem Mac gefunden: Unter einem anderen Namen der Hauptadresse blieb der Rahmen leer, weil die zweite Adresse das Einbetten nur unter demselben Rechnernamen erlaubte. Behoben, die Einschränkung gilt nur noch auf der Adresse von ARK.
- Vom Nutzer am NAS gemeldet, nicht von mir geprüft: Update eingespielt und erreichbar (Aufruf über `http://`), Sammel-Download läuft. Dabei aufgefallen: Geladene Archive erschienen erst nach dem letzten Download der Warteschlange unter „Quellen“, weil die Erkennung hinter allen wartenden Downloads eingereiht war. Behoben: Jeder Download erkennt zuerst, was seine Vorgänger hinterlassen haben (115 Tests). Auf dem NAS noch nicht bestätigt.
- Vom Nutzer am NAS gemeldet: „Archive suchen“ erkannte nur zehn Archive. Ursache: Kiwix beantwortet die Katalogabfrage ohne Angabe einer Anzahl nur mit den ersten zehn Einträgen. ARK fragt jetzt den ganzen Katalog ab (`count=-1`, gegen das lokale Kiwix 3.8.2 mit sieben Archiven geprüft: `count=3` liefert drei, `count=-1` alle sieben; 116 Tests). Mit mehr als zehn Archiven nur auf dem NAS prüfbar, dort noch nicht bestätigt.
- Sammelaktionen „Automatisch aktualisieren“ und „Nicht mehr automatisch aktualisieren“ unter „Quellen“, wirken nur auf Archive (117 Tests). Im Headless-Browser bei 1440 px hell und 375 px dunkel: Knöpfe erscheinen nach der Auswahl, kein Überlauf, keine Konsolenfehler. Das Auslösen selbst ist nur automatisch getestet.

Nicht geprüft:

- Die zweite Adresse auf dem NAS, die Firewall von DSM.
- Karten (`maps_…`), Videos, Dateien mit mehreren hundert Megabyte, iFixit, die großen Archive.
- Hochladen im Container und auf dem NAS, Dateien nahe der Grenze von 60 MB.
- Die Originalansicht auf einem echten Smartphone. HTTPS.

### Neues Gestaltungskonzept „Leuchtfeuer“ · 22.12.2026

Auf Wunsch des Eigentümers ein vollständig neues Design, unabhängig von den bisherigen Vorgaben. Beschreibung in `DESIGN.md`. Im Zweig `redesign` entstanden und nach seiner Durchsicht in den Hauptzweig übernommen. Das zunächst gezeigte Tastenkürzel `/` für die Suche ist auf seinen Wunsch wieder entfernt.

Umgesetzt: neues Stylesheet, neues Zeichen und Favicon, Kopfzeile mit Suche, Monogramm je Quelle, Start, Suche, Bibliothek, Leseansicht mit mitlaufendem Inhaltsverzeichnis und Fortschrittslinie, Dokumentliste, Leiste der Originalansicht, Fehlerseite. Drei Schriften (Geist, Geist Mono, Source Serif 4) als Teil des Asset-Builds. Die Verwaltung übernimmt nur die Akzentfarbe.

Geprüft:

- `php artisan test`: 118 Tests bestanden. `npm run build` erfolgreich, Schriften liegen in `public/build`, keine Anfrage an fremde Hosts.
- Headless-Browser, gesichtete Bildschirmfotos: Start (1440 hell und dunkel, 375 hell), Bibliothek (1440 hell), eigener Artikel mit Dokument (1440 hell, 375 dunkel), Wikipedia-Artikel (1440 dunkel; mit Steckbrief 1440 und 375 hell), Suche (1440 hell), Originalansicht (1440 hell). Kein waagerechter Überlauf, keine Konsolenfehler der eigenen Seiten.
- Dabei gefunden und behoben (eigener Commit): Manche Archive liefern Stylesheets und Skripte ohne Typangabe. Der Browser verwarf sie in der Originalansicht. ARK leitet den Typ jetzt aus dem Dateinamen ab.

Nicht geprüft: 768 px, 200 % Zoom, Tastaturbedienung von Hand, Messung der Kontraste, Safari und Firefox, echtes Smartphone, das Image im Container (die Schriften vergrößern den Build), die Fehlerseite und die Suche bei 375 px als gesichtetes Bild.

### KI-Antworten über ein Sprachmodell im Netz (23.12.2026)

Umgesetzt: Verwaltung → „KI“ mit Adresse, Modell, Schlüssel, Temperatur, Höchstlänge, Zeitlimit, Zahl der Fundstellen, zusätzlichen Feldern der Anfrage und zusätzlichen Anweisungen. Knopf „KI befragen“ neben „Suchen“, ausgegraut solange das Modell nicht antwortet. Antwortseite mit Wort für Wort eintreffendem Text, Belegnummern und Fundstellen. ARK spricht die OpenAI-kompatible Schnittstelle (`/models`, `/chat/completions`), nichts ist an ein Gerät oder Programm gebunden. Das Modell formuliert zuerst Suchwörter auf Deutsch und Englisch, ARK sucht damit in den freigegebenen Quellen und gibt die besten Textstellen mit.

Geprüft:

- `php artisan test`: 133 Tests bestanden, davon 15 neu, alle mit nachgestellten Serverantworten: kein Knopf und keine Seite ohne Einrichtung, keine Anfrage an das Modell beim Seitenaufbau, ausgegrauter Knopf bei nicht erreichbarem Modell, Antwortstrom mit Fundstellen aus eigenen Artikeln und aus einem Archiv, nicht freigegebene Inhalte erreichen das Modell nie, Rückfall auf die Frage selbst ohne brauchbare Suchwörter, Ausblenden von `<think>`-Abschnitten, Fehlermeldung bei Ausfall, Begrenzung auf zehn Fragen pro Minute, Einstellungsseite nur für Administratoren, Schlüssel verschlüsselt und nicht in der Seite, Eingabeprüfung, Verbindungsprüfung.
- Auf dem Mac mit einem kleinen nachgestellten Modellserver (kein Sprachmodell): Antwort trifft im Browser Wort für Wort ein, Fundstellen kamen aus einem eigenen Artikel und einem echten Archiv über das lokale Kiwix.
- Headless-Browser, gesichtete Bildschirmfotos: Antwortseite (1440 hell, 375 dunkel), Start mit Knopf (375 dunkel; 1440 hell mit ausgegrautem Knopf nach gestopptem Server), Fehlermeldung mit „Noch einmal versuchen“ (375 hell), Einstellungsseite (1440 hell). Kein waagerechter Überlauf, keine Konsolenfehler, alle Anfragen gingen an den lokalen ARK-Server.

Mit einem echten Modell auf dem Mac (MLX-Serve, Qwen3.8-27B in 4-bit, Nachdenken über das Zusatzfeld `{"enable_thinking": false}` abgeschaltet), lokale Entwicklungskopie mit acht Quellen, rund ein Dutzend Fragen:

- Erste Fassung fiel durch: Beide Suchen finden nur Einträge, die alle Wörter enthalten (für Kiwix 3.8.2 am lokalen Archiv nachgeprüft). Der eigene Artikel „Trinkwasser sicher aufbewahren“ wurde mit den Suchwörtern „trinkwasser lagerung hygiene“ nicht gefunden, und das Modell beschrieb unpassende Fundstellen, statt zu antworten.
- Behoben: Suchwörter werden vom Ende her weggelassen, bis eine Quelle genug Treffer liefert. Treffer, die nur ein Suchwort irgendwo im Text haben, werden verworfen. Eigene Artikel haben Vorrang. Die Anweisungen verbieten Sätze über die Fundstellen selbst.
- Danach: „Was ist der Treibhauseffekt?“, „Wie lange halten Kartoffeln im Keller?“, „Wie schreibe ich eine for-Schleife in Bash?“ und „Wie hoch ist die Dosis von Ibuprofen für Erwachsene?“ wurden mit zutreffenden Belegen aus dem passenden deutschen oder englischen Archiv beantwortet, die Trinkwasserfrage mit dem eigenen Artikel. „Wie weit ist die Sonne von der Erde entfernt?“ kam aus Modellwissen ohne Beleg. Erstes Wort nach 1,5 bis 3 Sekunden, ganze Antwort nach 4 bis 21 Sekunden, das Laden des Modells beim ersten Mal rund 12 Sekunden.
- Beobachtete Schwächen: In einem Lauf setzte das Modell eine Belegnummer hinter Allgemeinwissen. In einem anderen hängte es trotz Verbot den Satz an, die Fundstellen enthielten nichts dazu, und nannte ein falsches Datum. Bei der Trinkwasserfrage mischte es Aussagen aus einem nur am Rand passenden englischen Treffer ein.
- Bildschirmfoto gesichtet: Antwort mit Codeblöcken bei 375 px hell, kein Überlauf.

Nicht geprüft: der Antwortstrom durch nginx im Container und durch den Reverse Proxy des NAS, das NAS, viele Quellen gleichzeitig (je Frage eine Suchanfrage pro Quelle), „Verbindung prüfen“ per Klick im Browser, Einstellungsseite bei 375 px als gesichtetes Bild, Antwort aus Modellwissen als gesichtetes Bild.

### Suche in PDF-Dokumenten (23.12.2026)

Anlass: Kiwix durchsucht bei PDF-Sammlungen nur die Übersichtsseite (am lokalen Archiv `zimgit-water` nachgeprüft: null Treffer für Begriffe aus den Dateien). Damit fehlten der Suche und der KI genau die Handbücher.

Umgesetzt: ARK liest das Inhaltsverzeichnis einer ZIM-Datei selbst (kein Zusatzwerkzeug), holt jede PDF-Datei über Kiwix, liest den Text je Seite mit `pdftotext` (poppler-utils, neu im App-Image) und legt ihn in einen Volltextindex in einer eigenen Datei `documents.sqlite` (SQLite FTS5). Dasselbe für Dokumente an eigenen Artikeln. Treffer erscheinen in der Suche hinter den Einträgen der Quelle, mit Datei, Seitenzahl und Sprung auf die Seite, und gehen als Fundstellen an die KI. Einlesen stündlich für neue und aktualisierte Archive, sofort bei geänderten Dokumenten eines Artikels, von Hand über eine Sammelaktion und per Befehl `ark:index-documents`. Die Liste der Quellen zeigt je Quelle Zahl der PDFs und den Anteil der Seiten mit Text.

Geprüft:

- `php artisan test`: 143 Tests bestanden, davon 10 neu: Inhaltsverzeichnis einer nachgebauten ZIM-Datei, Abweisen einer Datei, die kein Archiv ist, Treffer mit Seitenzahl und Adresse, alle Wörter nötig, Wortanfang genügt, Sprachfilter, erneutes Einlesen ohne Dopplung, nicht freigegebenes Archiv und nicht freigegebener Artikel ohne Treffer, entferntes Dokument ohne Treffer, Suche trotz unbrauchbarem Index, fehlendes Programm als Fehlschlag, Befehl merkt nur fällige Archive vor, Spalte und Sammelaktion der Verwaltung, Seite als Fundstelle der KI, `pdftotext` an einer echten zweiseitigen PDF-Datei (läuft nur, wo das Programm vorhanden ist).
- Auf dem Mac mit echten Archiven: sieben Archive in 1,6 Sekunden eingelesen. `zimgit-water`: 7 PDFs, 314 Seiten, 303 mit Text. Open Textbook Library (sl): 1 PDF, 516 Seiten, 515 mit Text. Die übrigen fünf ohne PDF. Dokument am eigenen Artikel: 4 Seiten, 3 mit Text. Indexdatei 2,7 MB.
- Suche „chlorine“ im Wasser-Archiv: 52 Treffer mit Seitenzahl, das verlinkte PDF kommt über die zweite Adresse. „water storage“ über alle Quellen: das Dokument am eigenen Artikel erscheint als Treffer.
- KI mit echtem Modell: „Wie desinfiziere ich Wasser mit Chlor?“ wurde in sechs Schritten aus Seite 112 eines PDFs beantwortet, mit Beleg.
- Dabei gefunden und behoben: Ein Namenskonflikt im Index ließ die ganze Suche mit einem Fehler enden. Die Suche fängt Fehler des Index jetzt ab und antwortet aus den Quellen selbst.

Vom Nutzer am 23.12.2026 per Bildschirmfoto der Quellenliste gemeldet, Referenzinstallation, Einlesen nach dem Update am selben Tag (nicht selbst geprüft): Survivor Library 11.797 PDFs, 1.901.182 von 3.058.347 Seiten mit Text. Wikibooks en 293 PDFs (48.754 von 52.775), Wikibooks de 143 (11.241 von 11.732), Wikiversity de 3.497 (35.758 von 36.919), Wikiversity en 2.086 (40.710 von 48.641), Wikipedia en 37 (796 von 1.441), Wikipedia de 50 (2.662 von 5.380), Water Treatment Library 7 (303 von 314). Archive ohne PDF zeigen einen Strich. Damit läuft `pdftotext` im Container auf dem NAS. Dauer, Größe der Indexdatei und Tempo der Suche bei diesem Umfang sind nicht gemeldet.

Nicht geprüft: Dauer und Größe der Indexdatei auf dem NAS, das Tempo der Suche bei rund zwei Millionen Seiten, Dauer und Platzbedarf bei großen Sammlungen (`zimgit-post-disaster`, Survivor Library), der Anteil gescannter Seiten dort, sehr große Archive (das Inhaltsverzeichnis von Wikipedia hat Millionen Einträge und wird ganz durchlaufen), der Sprung auf die Seite in Safari und Firefox und am Handy, die Spalte der Verwaltung als gesichtetes Bild, EPUB.

### PDF-Suche: Tempo bei großen Sammlungen, PDFs aus Sammlungen im neuen Tab (23.12.2026)

Anlass, vom Nutzer von der Referenzinstallation gemeldet: Indexdatei 8 GB. Die Suche nach „Water“ lief eine Minute und endete mit der Fehlerseite des DSM-Proxys. Eine KI-Frage brauchte 65 Sekunden. Ein Klick auf ein PDF in der Water Treatment Library endete mit `ERR_BLOCKED_BY_CLIENT`.

Ursache Tempo: Der Index kannte die Quelle einer Seite nicht. Jede Abfrage ging durch die Treffer aller Quellen, zählte sie vollständig und sortierte sie. Nachgestellt mit einem künstlichen Index (1,5 Millionen Seiten, 20 Quellen, 3,6 GB, auf SSD): Zählen für die größte Quelle 7,9 Sekunden, für jede kleine rund 0,5 Sekunden.

Umgesetzt: Jede Seite trägt ihre Quelle als eigenes Suchwort, der Index grenzt selbst ein. Gezählt wird je Quelle bis 5.000, nur bis dahin wird nach Güte sortiert. Statt Wortanfängen gelten englische Wortstämme (Wortanfänge waren im selben Versuch zehnmal langsamer). Ein Index der ersten Fassung wird nicht mehr durchsucht; der stündliche Befehl verwirft die Datei und liest alle Dokumente neu ein. Eine Umstellung durch Kopieren war gebaut und gemessen (2 Minuten 49 Sekunden am künstlichen Index), ist aber auf Wunsch des Nutzers wieder entfernt: Sie hätte dauerhaft Code für einen einmaligen Fall und eine doppelt so große Datei hinterlassen. Neuer Befehl `ark:search-timing` misst die Suche je Quelle.

Ursache PDF: Die Sammlung öffnet ihre Dateien in einem neuen Tab. Der erbte die Abschottung der Archivseite, und darin startet der PDF-Betrachter des Browsers nicht. Auf der zweiten Adresse dürfen neue Tabs die Abschottung jetzt verlassen; HTML-Seiten bekommen sie mit ihrer eigenen Antwort wieder.

Geprüft:

- `php artisan test`: 144 Tests bestanden. Neu: Ein Index der ersten Fassung wird nicht durchsucht, vom Befehl verworfen und neu eingelesen, auch für eigene Artikel; Kopfzeile für neue Tabs nur auf der zweiten Adresse.
- Künstlicher Index wie oben im neuen Format: Suche über alle 20 Quellen „water“ 0,2 Sekunden, „water filter“ 0,3 Sekunden (direkt in SQLite gemessen).
- Lokal eine Indexdatei der ersten Fassung eingesetzt: Suche antwortet ohne PDF-Treffer, der Befehl verwirft die Datei und liest alle Quellen neu ein, danach liefert „chlorine“ wieder Seiten der Wasser-Sammlung und „water storage“ das Dokument am eigenen Artikel.
- PDF-Klick im Headless-Browser (Brave) über die zweite Adresse: ohne die Änderung `ERR_BLOCKED_BY_CLIENT`, mit ihr öffnet der neue Tab das PDF.

Nicht geprüft: Neuaufbau und Suchtempo auf dem NAS (Festplatten, 8 GB, über zwei Millionen Seiten), der Anteil von Kiwix an den 65 Sekunden der KI-Frage, der PDF-Klick in Safari und Firefox und ohne zweite Adresse. Deutsche Wortformen findet die PDF-Suche nicht mehr über den Wortanfang.

### Suche: Archive gleichzeitig abfragen (24.12.2026)

Anlass, vom Nutzer von der Referenzinstallation mit 76 freigegebenen Quellen gemeldet, nach dem Update vom Vortag: erste Suche nach „Water“ fast eine Minute, dabei „Mathematics Q&A“ und zweimal „Wikipedia“ als nicht erreichbar gemeldet, zweite Suche rund 5 Sekunden ohne Meldung. `ark:search-timing "water"` (nach der Suche im Browser): Einträge zusammen 5,1 s, PDF-Seiten 4,0 s. `ark:search-timing "earth"` (neues Wort): Einträge 15,5 s, PDF-Seiten 1,3 s. Die PDF-Suche ist damit nicht mehr der Engpass, sondern Kiwix auf Festplatten beim ersten Lesen, und ARK fragte ein Archiv nach dem anderen.

Umgesetzt: Suche und KI fragen bis zu vier Archive gleichzeitig. Die KI stellt ihre bis zu drei Runden je Runde an alle Quellen zugleich. Zeitlimit je Archiv von 4 auf 10 Sekunden, damit ein großes Archiv beim ersten Lesen nicht als nicht erreichbar gilt. Der stündliche Lauf liest Archive neu ein, deren Dokumente im Index fehlen (Indexdatei von Hand gelöscht).

Geprüft:

- `php artisan test`: 145 Tests bestanden, einer neu (Neueinlesen nach verlorenem Index). Die vorhandenen Tests zu nicht erreichbaren Archiven laufen unverändert über den neuen Weg.
- Nachgestelltes Kiwix, das je Suche 0,5 Sekunden braucht, sieben Archive: nacheinander 3,57 s, zu viert gleichzeitig 1,04 s.
- Gegen das echte lokale Kiwix: Suche „chlorine“ unverändert 106 Treffer, KI-Frage zum Chlor mit Fundstellen nach 0,9 s und Beleg aus dem PDF.

Nicht geprüft: der Gewinn auf dem NAS. Dort teilen sich zwei Prozessorkerne und Festplatten die Arbeit, der Faktor wird kleiner sein als im Versuch.

## Phase 4 · Erste öffentliche Version

- [ ] Frische Installation in leerer Umgebung ausschließlich nach README. Jeden manuellen Zusatzschritt nachtragen. Teststatus für DSM und generische Docker-Installation separat ausweisen.
- [ ] Sicherung und Wiederherstellung verifizieren. Fehlerhilfe, Update und Deinstallation ohne Datenverlust testen.
  - Sicherung und Wiederherstellung der Datenbank sind umgesetzt und lokal geprüft (siehe „Sicherung der Datenbank“). Offen: Container, NAS, Deinstallation.
- [ ] Lokales NAS-Profil, persönliche Werte, Archive, Datenbanken und Secrets aus der Veröffentlichung ausschließen. Interne Dateiverweise für die öffentliche Fassung bereinigen. Lizenzentscheidung und Drittanbieterhinweise klären.
  - Erledigt am 22.12.2026: lokales Installationsprofil und interne Arbeitsdateien aus dem Repository genommen, Lizenz MIT. Drittanbieterhinweise stehen in `DRITTANBIETER.md` (PHP-Pakete aus `composer licenses --no-dev`, die übrigen Angaben von Hand zusammengestellt und nicht rechtlich geprüft).
- [ ] Vor öffentlicher Freigabe dokumentierte Versionsstände und Release-Links prüfen. Keine Veröffentlichung ohne ausdrücklichen Auftrag.

## Danach

- [ ] PDF und EPUB, Textsuche mit Fundstellen (PDF-Textsuche umgesetzt, siehe „Suche in PDF-Dokumenten“; offen: EPUB, Texterkennung für gescannte Seiten), getrennte private Bibliothek mit Tests für Rechte und Suchindizes.
- [ ] Lokale Karten einschließlich Test ohne externe Ressourcen und mit fehlender Standortfreigabe.
- [ ] Optionaler MLX-Chat mit sichtbaren Fundstellen und Timeout-Test bei ausgeschaltetem Mac.
  - Die Seite von ARK ist umgesetzt, als einzelne Frage mit Antwort statt als Gespräch (siehe „KI-Antworten über ein Sprachmodell im Netz“). Offen: echtes Modell, NAS, ausgeschalteter Mac.
- [ ] Medien und Lernmaterial nach tatsächlichem Bedarf.
