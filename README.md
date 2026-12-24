# ARK

ARK ist ein Wissensportal für zu Hause, das ohne Internet funktioniert. Es läuft auf einem eigenen Gerät im Heimnetz, zum Beispiel auf einem NAS (Netzwerkspeicher). Jedes Gerät im WLAN öffnet die bekannte Adresse im Browser, sucht nach einem Begriff und liest den Artikel. Ein Konto brauchen Leser nicht.

> **Stand dieser Anleitung · 22.12.2026.** ARK läuft mit Docker Compose und vorgebauten Images für `amd64` und `arm64`. Bau, Start, Suche, Wissensarchiv, Sicherung und Betrieb ohne Internet werden bei jeder Änderung automatisch auf Linux geprüft. Auf einer Synology DS220+ hat der Eigentümer ARK nach dieser Anleitung installiert. Jedes Kapitel sagt oben, was getestet ist und von wem. Schritte mit der Markierung **🚧** sind beschrieben, aber noch nicht an einem Gerät geprüft.

## Sprungnavigation

- [Schnellstart für Entwickler](#schnellstart-für-entwickler) · heute ausführbar
- [Start mit Docker Compose](#weg-b--anderer-docker-host-bau-aus-dem-quellcode) · heute ausführbar auf Linux
- [1. Was ARK ist](#1-was-ark-ist)
- [2. Vorabcheck](#2-vorabcheck)
- [3. Eigene Werte finden](#3-eigene-werte-finden)
- [4. Synology vorbereiten](#4-synology-vorbereiten)
- [5. Installationspaket](#5-installationspaket)
- [6. Container starten](#6-container-starten)
- [7. AdGuard Home einrichten](#7-adguard-home-einrichten)
- [8. DSM Reverse Proxy](#8-dsm-reverse-proxy)
- [9. Erster Artikel](#9-erster-artikel)
- [10. Fehlerhilfe](#10-fehlerhilfe)
- [11. Betrieb](#11-betrieb)
- [12. KI-Antworten (optional)](#12-ki-antworten-optional)
- [Checkliste](#checkliste)
- [Lizenz und Inhalte](#lizenz-und-inhalte)

## Schnellstart für Entwickler

**Status · ausführbar und getestet** (macOS auf Apple Silicon, PHP 8.4.17, Composer 2.9.2, Node 26.13.1, npm 11.20.0, SQLite 3.51).

Dieser Abschnitt richtet sich an Menschen, die ARK auf dem eigenen Rechner ausprobieren oder weiterentwickeln. Für die spätere Installation auf einem NAS brauchst du ihn nicht.

Voraussetzungen: PHP ab 8.3 mit den Erweiterungen `pdo_sqlite`, `mbstring`, `intl`, `dom` und `fileinfo`, dazu Composer und Node.js mit npm. Internet ist nur für die folgenden Installationsbefehle nötig.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install --ignore-scripts
npm run build
php artisan serve
```

Danach zeigt <http://localhost:8000> die Startseite mit dem Hinweis „Noch keine Inhalte freigegeben.“ Das ist richtig so: Eine frische Installation enthält weder Inhalte noch Konten.

**Beispielartikel einspielen (optional).** Zwei kurze Artikel und ein absichtlich nicht freigegebener Entwurf:

```bash
php artisan db:seed --class=DevelopmentSeeder
```

Erfolgssignal: Die Suche nach „Kartoffeln“ findet „Kartoffeln richtig lagern“. Der Befehl kann mehrfach laufen, ohne Einträge zu verdoppeln.

**Administrationskonto anlegen.** Es gibt kein Standardpasswort und keine Registrierung im Browser. Das Konto entsteht nur über diesen Befehl auf dem Gerät selbst:

```bash
php artisan ark:create-admin
```

Der Befehl fragt Name, E-Mail-Adresse (dient nur als Anmeldename) und ein Passwort mit mindestens 12 Zeichen ab. Die Verwaltung liegt danach unter <http://localhost:8000/admin>. Dort lassen sich Quellen und Artikel anlegen, freigeben und zurückziehen.

**Wissensarchiv ausprobieren (optional).** ARK zeigt Archive im ZIM-Format an, das zum Beispiel Wikipedia für den Offline-Gebrauch anbietet. Ausgeliefert werden sie vom Programm `kiwix-serve` aus dem Paket „kiwix-tools“ des Kiwix-Projekts. Getestet mit kiwix-tools 3.8.2 und dem Archiv `wikipedia_de_climate-change_mini_2026-10.zim` (knapp 8 MB).

1. kiwix-tools für dein System und ein kleines ZIM-Archiv von der Kiwix-Downloadseite laden.
2. `kiwix-serve` nur für den eigenen Rechner starten:

   ```bash
   kiwix-serve --address 127.0.0.1 --port 8090 pfad/zum/archiv.zim
   ```

3. In `.env` die Zeile `KIWIX_URL=http://127.0.0.1:8090` eintragen und `php artisan serve` neu starten.
4. In der Verwaltung unter „Quellen“ auf „Archive suchen“ klicken. Erfolgssignal: Das Archiv erscheint in der Liste, noch **nicht** freigegeben.
5. In der Zeile des Archivs auf „Freigeben“ klicken. Danach erscheint es auf der Startseite, in der Bibliothek und in der Suche.

Für Downloads aus dem Katalog (Verwaltung → „Downloads“) muss zusätzlich `php artisan queue:work` in einem eigenen Terminal laufen. Die Dateien landen in `storage/app/zim`.

Leser sprechen nie direkt mit Kiwix. ARK holt den Artikel, entfernt Skripte, fremde Gestaltung und Bilder von fremden Servern und zeigt ihn im eigenen Layout. Verweise innerhalb des Archivs bleiben in ARK, externe Links sind gekennzeichnet.

**Tests und Qualitätsprüfung.**

```bash
php artisan test
npm run build
vendor/bin/pint --test
docker/smoke-test.sh    # optional, braucht Docker: startet die Compose-Installation und prüft sie
```

| Symptom | Ursache | Abhilfe |
|---|---|---|
| Seite ohne Gestaltung oder Fehler „Vite manifest not found“ | Assets wurden nicht gebaut | `npm run build` ausführen |
| „Database file does not exist“ | SQLite-Datei fehlt | `touch database/database.sqlite`, dann `php artisan migrate` |
| „No application encryption key“ | Schlüssel fehlt | `php artisan key:generate` |
| Port 8000 belegt | Anderer Dienst nutzt den Port | `php artisan serve --port=8010` |

Getestete Versionen: Laravel 13.48.0, Filament 5.12.7, Livewire 4.4.13, Tailwind CSS 4.3.5, Alpine.js 3.17.6, Vite 8.4.4, PHPUnit 12.5.50.

---

## 1. Was ARK ist

```text
  Handy / Laptop                Router                    NAS
 ┌──────────────┐   WLAN    ┌──────────┐   LAN    ┌──────────────────────────┐
 │   Browser    │──────────▶│  Heimnetz │────────▶│ DNS (z. B. AdGuard Home)  │
 │ ark.home.arpa│           │          │          │ Reverse Proxy des NAS     │
 └──────────────┘           └────┬─────┘          │ ARK  (Webserver, App)     │
                                 │                │ Kiwix (Wissensarchive)    │
                            Internet              └────────────┬─────────────┘
                       (nur für Einrichtung                    │ optional
                        und Aktualisierung)            Sprachmodell im Heimnetz
```

- **Wofür Internet nötig ist** · Einmalig für das Herunterladen von ARK und später für das Herunterladen oder Aktualisieren von Wissensarchiven. Das Lesen und Suchen braucht kein Internet.
- **Was mitgeliefert wird** · Nur das Programm. ARK liefert keine fremden Archive mit. Die zwei Beispielartikel sind eigene Texte zum Ausprobieren und optional.
- **Was lokal bleibt** · Alles. ARK sendet keine Nutzungsdaten, lädt keine Schriften oder Skripte aus dem Internet und verlangt keine Registrierung bei einem Dienst.
- **Was ohne Internet funktioniert** · Startseite, Suche, Bibliothek, Artikel mit Bildern und die Verwaltung.

Was heute fertig ist: Startseite, Suche, Bibliothek, Leseseite, helles und dunkles Erscheinungsbild, die geschützte Verwaltung für eigene Artikel sowie das Anzeigen und Durchsuchen von Wissensarchiven (ZIM-Dateien über Kiwix). Archive lädst du in der Verwaltung aus dem Katalog des Kiwix-Projekts oder legst sie selbst als Datei in einen Ordner. Optional beantwortet ein Sprachmodell im eigenen Netz Fragen mit Belegen aus deinen Quellen (Kapitel 12). Bücher und Karten folgen in späteren Phasen.

## 2. Vorabcheck

**Status · 🚧 Noch nicht verfügbar als Anleitung.** Es gibt noch kein Release, deshalb auch keine verbindlichen Mindestwerte.

Gesichert ist bisher nur die Referenzumgebung, auf der ARK zuerst laufen soll:

| Punkt | Referenzumgebung | Einordnung |
|---|---|---|
| Gerät | Synology DS220+ (Intel, Architektur `amd64`) | geprüft vorhanden, ARK dort noch nicht installiert |
| Docker | Docker Engine 24.0.2, Docker Compose 2.20.1 (Container Manager) | geprüft vorhanden |
| Arbeitsspeicher | etwa 10 GB eingebaut | Bedarf von ARK noch nicht gemessen |
| Freier Platz | abhängig von den Archiven | Für eine Aktualisierung muss das alte und das neue Archiv gleichzeitig Platz haben |

Vor dem ersten Release werden hier ergänzt: unterstützte DSM-Version, unterstützte CPU-Architekturen, gemessener Speicherbedarf und die Grenzen älterer NAS-Modelle. Du brauchst außerdem ein DSM-Konto mit Administratorrechten und Zugriff auf die Einstellungen deines Routers und deines DNS-Dienstes.

## 3. Eigene Werte finden

**Status · Tabelle nutzbar, Klickpfade werden in Phase 2 am Gerät abgenommen.**

Diese Anleitung verwendet durchgehend eine erfundene Beispielinstallation. Trage deine eigenen Werte ein, bevor du weitermachst.

| Wert | Beispiel | Dein Wert | Wo du ihn findest |
|---|---|---|---|
| IP-Adresse des NAS | `192.168.1.50` | | DSM → Systemsteuerung → Netzwerk → Netzwerk-Schnittstelle |
| DNS-Server im Heimnetz | `192.168.1.50` | | Router → Heimnetz- oder DHCP-Einstellungen |
| Volume | `/volume1` | | DSM → Speicher-Manager |
| Projektordner | `/volume1/docker/ark` | | legst du in Kapitel 4 an |
| Datenordner | `/volume1/ark` | | legst du in Kapitel 4 an |
| Freier Port für ARK | `8181` | | darf von keinem anderen Dienst belegt sein |
| Adresse (URL) | `http://ark.home.arpa` | | frei wählbar, Endung `.home.arpa` ist für Heimnetze reserviert |
| Benutzer für ARK | `ark` | | legst du in Kapitel 4 an |

Drei Begriffe, die oft verwechselt werden:

- **NAS-IP** (`192.168.1.50`) · die Adresse des NAS im Heimnetz. Diese Adresse nutzen andere Geräte.
- **localhost** oder `127.0.0.1` · bedeutet immer „dieses Gerät selbst“. Auf dem Handy zeigt `localhost` auf das Handy und nie auf das NAS.
- **Containername** (zum Beispiel `kiwix`) · ein Name, den nur die Container untereinander kennen. Im Browser funktioniert er nicht.

**NAS-IP reservieren.** Damit das NAS seine Adresse behält, reserviere sie im Router. Die Bezeichnung unterscheidet sich je nach Hersteller, meist heißt sie „Feste IP-Adresse“, „Immer dieselbe IP-Adresse zuweisen“ oder „DHCP-Reservierung“ und steht bei den Angaben zum jeweiligen Gerät im Heimnetz. Erfolgssignal: Nach einem Neustart des NAS zeigt DSM dieselbe Adresse.

## 4. Synology vorbereiten

**Status · Vorbereitung auf der Referenzinstallation durchgeführt und vom Eigentümer als erfolgreich gemeldet. Die Klickpfade beziehen sich auf DSM 7.2 und werden in Phase 2 Schritt für Schritt nachgeprüft.**

1. **Container Manager installieren** · DSM → Paket-Zentrum → nach „Container Manager“ suchen → Installieren. Erfolgssignal: Im Hauptmenü erscheint „Container Manager“.
2. **Ordner anlegen** · DSM → File Station. Lege diese Struktur an. Verzeichnisse mit *(automatisch)* erzeugt ARK später selbst.

   ```text
   /volume1/docker/ark/            Projektordner: Konfiguration und Laufzeitdaten
   ├── runtime/
   │   ├── database/               Datenbank und Schlüssel (Inhalt automatisch)
   │   ├── storage/                Zwischenspeicher  (Inhalt automatisch)
   │   └── logs/                   Protokolle        (Inhalt automatisch)
   /volume1/ark/                   Datenordner: Wissen
   └── knowledge/
       └── zim/                    Wissensarchive
   ```

3. **Eigenen Benutzer ohne Adminrechte anlegen** · DSM → Systemsteuerung → Benutzer & Gruppe → Erstellen. Name `ark`, keine Mitgliedschaft in „administrators“. Gib dem Benutzer Lese- und Schreibrechte nur auf die beiden Ordner oben. Keine pauschalen Vollzugriffsrechte und kein Zugriff auf private Ordner.
4. **Benutzernummern ermitteln (UID und GID)** · Container arbeiten mit Nummern statt Namen. So findest du sie heraus:
   1. DSM → Systemsteuerung → Terminal & SNMP → „SSH-Dienst aktivieren“ einschalten.
   2. Am Computer ein Terminal öffnen und `ssh dein-dsm-admin@192.168.1.50` eingeben. Das Passwort wird beim Tippen nicht angezeigt.
   3. `id ark` eingeben. Die Ausgabe sieht etwa so aus: `uid=1029(ark) gid=100(users)`. Notiere beide Zahlen.
   4. Mit `exit` abmelden und den SSH-Dienst in DSM **wieder ausschalten**.
5. **Rechte prüfen** · In File Station mit dem Benutzer `ark` anmelden, im Datenordner eine Testdatei anlegen und wieder löschen. Erfolgssignal: Beides gelingt, andere Ordner sind nicht sichtbar.

## 5. Installationspaket

**Status · Weg B (Bau aus dem Quellcode) ist für Docker-Hosts mit Linux ausführbar und automatisch getestet, auf `amd64` und `arm64`. Weg A (vorgebaute Images) wird nach jeder Veröffentlichung automatisch auf einem Linux-Host mit `amd64` geprüft (nur die zwei Dateien, Start, Erreichbarkeit) und wurde am 22.12.2026 vom Eigentümer auf der Referenzinstallation (DS220+) durchgeführt und als erfolgreich gemeldet. Die Images gibt es für `amd64` und `arm64`. Auf einem echten Gerät mit `arm64`, etwa einem Raspberry Pi, ist ARK 🚧 nicht getestet.**

### Weg A · Synology mit vorgebauten Images

Bei jedem Stand des Hauptzweigs baut GitHub die drei Images von ARK, prüft sie mit dem automatischen Installationstest und legt sie danach in der GitHub-Registry ab (`ghcr.io/lars-friedrich-hmf/ark-app`, `ark-web`, `ark-kiwix`). Das NAS lädt sie nur noch herunter. Auf dem NAS brauchst du keinen Quellcode.

1. **Zwei Dateien holen.** Aus dem Ordner `deploy` des Repositorys: `compose.yaml` und `.env.example`.
2. **In den Projektordner legen.** Kopiere beide mit File Station nach `/volume1/docker/ark`. Benenne `.env.example` in `.env` um. Sollte File Station Dateien mit führendem Punkt nicht anzeigen: Die Datei ist trotzdem da.
3. **`.env` anpassen.** Mit dem Text-Editor von DSM öffnen und eintragen:

   ```ini
   APP_URL=http://ark.home.arpa
   PUID=1029
   PGID=100
   ARK_RUNTIME_PATH=/volume1/docker/ark/runtime
   ARK_ZIM_PATH=/volume1/ark/knowledge/zim
   ARK_ALLOWED_HOSTS=ark.home.arpa
   ARK_ARCHIVE_URL=http://ark.home.arpa:8182
   ```

   `PUID` und `PGID` sind die Nummern aus Kapitel 4, `APP_URL` und `ARK_ALLOWED_HOSTS` dein Name aus Kapitel 3. Die Zeilen mit `ARK_IMAGE_…` bleiben auskommentiert.
4. **Kein Zugang nötig.** Die Images sind öffentlich. Das NAS lädt sie ohne Anmeldung und ohne Token. Prüfen per SSH: `sudo docker pull ghcr.io/lars-friedrich-hmf/ark-web:latest` lädt das Image. War das Gerät früher an `ghcr.io` angemeldet, räumt `sudo docker logout ghcr.io` die alte Anmeldung weg.

Die Bedeutung aller Einträge der `.env` steht in der Tabelle unter Weg B.

### Weg B · Anderer Docker-Host, Bau aus dem Quellcode

Getestet mit Docker Compose 2.20.1 auf Linux (`amd64`). Du brauchst Docker mit Compose und den Quellcode von ARK. Internet ist nur für den Bau nötig. Die Bauanweisungen stehen in der Zusatzdatei `compose.build.yaml`.

1. **In den Ordner `deploy` wechseln.** Dort liegen `compose.yaml` und die Vorlage `.env.example`.
2. **Konfiguration anlegen.** Die Datei `.env` beginnt mit einem Punkt und ist deshalb in vielen Dateimanagern versteckt.

   ```bash
   cd deploy
   cp .env.example .env
   mkdir -p runtime/database runtime/storage runtime/logs runtime/zim
   ```

3. **Eigene Images verwenden.** Entferne in `.env` das `#` vor den drei Zeilen `ARK_IMAGE_APP`, `ARK_IMAGE_WEB` und `ARK_IMAGE_KIWIX`.
4. **Benutzernummern eintragen.** `id -u` zeigt deine Benutzernummer, `id -g` die Gruppennummer. Trage beide in `.env` bei `PUID` und `PGID` ein. Unter diesem Benutzer schreibt ARK seine Dateien. Der Ordner `runtime` muss diesem Benutzer gehören.
5. **Adresse eintragen.** `APP_URL` ist die Adresse, die du später im Browser eingibst.

| Eintrag in `.env` | Bedeutung | Vorgabe |
|---|---|---|
| `APP_URL` | Adresse im Browser | `http://localhost:8181` |
| `ARK_HTTP_BIND` | `127.0.0.1` = nur von diesem Gerät erreichbar, `0.0.0.0` = im ganzen Netz | `127.0.0.1` |
| `ARK_HTTP_PORT` | Port des Webservers | `8181` |
| `ARK_ARCHIVE_URL` | Zweite Adresse für die Originalansicht von Archiven: wie `APP_URL`, aber mit dem Port aus `ARK_ARCHIVE_PORT` | `http://localhost:8182` |
| `ARK_ARCHIVE_PORT`, `ARK_ARCHIVE_BIND` | Port und Netzwerkadresse dieser zweiten Adresse. Sie muss aus dem Heimnetz erreichbar sein | `8182`, `0.0.0.0` |
| `PUID`, `PGID` | Benutzer- und Gruppennummer | `1000` |
| `ARK_RUNTIME_PATH` | Ordner für Datenbank, Schlüssel und Protokolle | `./runtime` |
| `ARK_ZIM_PATH` | Ordner mit den Wissensarchiven (`.zim`). Muss dem Benutzer aus `PUID` gehören und genug Platz bieten | `./runtime/zim` |
| `ARK_ALLOWED_HOSTS` | Optional: nur diese Hostnamen annehmen | leer |
| `ARK_IMAGE_APP`, `ARK_IMAGE_WEB`, `ARK_IMAGE_KIWIX` | Welche Images verwendet werden. Auskommentiert = die veröffentlichten | auskommentiert |
| `APP_KEY` | Leer lassen, ARK erzeugt den Schlüssel selbst | leer |

**Der Anwendungsschlüssel.** Beim ersten Start erzeugt ARK einen geheimen Schlüssel und legt ihn in `runtime/database/app.key` ab. Er schützt Anmeldungen. Bewahre diese Datei zusammen mit der Datenbank in deiner Sicherung auf und gib sie nie weiter.

## 6. Container starten

**Status · Für Weg B ausführbar und automatisch getestet. Weg A über den Synology Container Manager wurde am 22.12.2026 vom Eigentümer auf der Referenzinstallation durchgeführt: Projekt erstellt, Anmeldung in der Verwaltung gelungen. Das Aktualisieren ist 🚧 noch nicht durchgespielt.**

### Weg B · Start auf einem Docker-Host

```bash
cd deploy
docker compose -f compose.yaml -f compose.build.yaml up -d --build
```

Alle weiteren Befehle in dieser Anleitung (`docker compose ps`, `logs`, `exec`, `restart`, `down`) kommen ohne die Angabe der Dateien aus.

Der erste Bau dauert einige Minuten. Erfolgssignal: `docker compose ps` zeigt fünf Dienste mit dem Zustand „running“, `app` und `kiwix` zusätzlich mit „healthy“.

| Dienst | Aufgabe |
|---|---|
| `nginx` | Webserver. Der einzige Dienst mit einem veröffentlichten Port |
| `app` | Die Anwendung. Richtet beim Start die Datenbank ein |
| `worker` | Erledigt Aufgaben im Hintergrund |
| `scheduler` | Stößt geplante Aufgaben an |
| `kiwix` | Liefert Wissensarchive an ARK. Startet auch ohne Archiv, hat keinen veröffentlichten Port und keinen Weg ins Internet |

Öffne danach auf demselben Gerät <http://localhost:8181>. Erwartet wird die Startseite mit „Noch keine Inhalte freigegeben.“

**Administrationskonto anlegen.** Es gibt kein Standardpasswort.

```bash
docker compose exec app php artisan ark:create-admin
```

Der Befehl selbst ist getestet, sein Aufruf innerhalb des Containers wurde bisher nicht automatisch geprüft.

**Protokolle ansehen** · `docker compose logs --tail 50`. **Neu starten** · `docker compose restart`. **Anhalten** · `docker compose down`. Die Daten im Ordner `runtime` bleiben dabei erhalten.

**Von anderen Geräten nicht erreichbar?** Das ist die Vorgabe. ARK wird nur unter `127.0.0.1:8181` veröffentlicht, also nur für das Gerät selbst. Von deinem PC aus funktioniert `http://192.168.1.50:8181` deshalb absichtlich **nicht**. Auf einem NAS öffnet erst der Reverse Proxy in Kapitel 8 den Weg ins Heimnetz. Ohne Reverse Proxy setzt du `ARK_HTTP_BIND=0.0.0.0` und startest neu.

### Weg A · Synology Container Manager

1. Container Manager → Projekt → Erstellen.
2. Projektname `ark`, Pfad `/volume1/docker/ark`. Als Quelle „Vorhandene docker-compose.yml verwenden“ wählen. Der Container Manager findet die `compose.yaml` aus Kapitel 5.
3. Die Frage nach dem Web-Portal überspringen. Den Zugang richtet Kapitel 8 ein.
4. „Fertig“ wählen. Der Container Manager lädt die Images und startet fünf Container. Erfolgssignal: Das Projekt `ark` steht auf grün, alle fünf Container laufen.
5. Am NAS selbst antwortet ARK jetzt unter `http://127.0.0.1:8181`, aus dem Heimnetz noch nicht. Das ist Absicht, siehe unten.

**Administrationskonto anlegen.** Solange SSH noch eingeschaltet ist: `sudo docker exec -it ark-app-1 php artisan ark:create-admin` und den Fragen folgen. Ohne SSH: Container Manager → Container → `ark-app-1` → Aktion → Terminal öffnen → Erstellen, dann `php artisan ark:create-admin` (dieser zweite Weg ist 🚧 nicht getestet).

**Prüfen, bevor der Reverse Proxy steht.** Am NAS per SSH: `curl -s -o /dev/null -w "%{http_code}\n" -H "Host: ark.home.arpa" http://127.0.0.1:8181/` meldet `200`. Ohne die Angabe des Hostnamens antwortet ARK mit `400`, wenn `ARK_ALLOWED_HOSTS` gesetzt ist.

**Aktualisieren.** Container Manager → Projekt → `ark` → Aktion → Stoppen, danach Aktion → Erstellen (lädt neuere Images) und wieder starten. Per SSH im Projektordner geht dasselbe mit `sudo docker compose pull` und `sudo docker compose up -d`; diesen Weg hat der Eigentümer am 22.12.2026 als gelungen gemeldet. Ändert eine neue Version die Datenbank, legt ARK beim Start vorher von selbst eine Sicherung an (Kapitel 11).

## 7. AdGuard Home einrichten

**Status · DNS-Umschreibung auf der Referenzinstallation eingerichtet und vom Eigentümer als funktionierend gemeldet. Die Neuinstallation von AdGuard Home (Fall B) ist beschrieben, aber 🚧 nicht getestet, weil auf der Referenzinstallation bereits ein AdGuard Home lief.**

Damit `ark.home.arpa` zum NAS führt, muss der DNS-Dienst im Heimnetz den Namen kennen. DNS ist das „Telefonbuch“, das Namen in IP-Adressen übersetzt.

**Fall A · AdGuard Home läuft bereits.** Installiere keine zweite Instanz.

1. AdGuard-Oberfläche öffnen → Filter → DNS-Umschreibungen → „DNS-Umschreibung hinzufügen“.
2. Domain: `ark.home.arpa` · ohne `http://` und ohne Port.
3. Antwort: die LAN-IP des NAS, im Beispiel `192.168.1.50`.
4. Speichern. Erfolgssignal: Der Eintrag steht in der Liste.

**Fall B · Noch kein AdGuard Home.** 🚧 Diese Schritte sind nicht getestet. Prüfe zuerst Fall C: Kann dein Router einen lokalen Namen auf eine IP-Adresse legen, brauchst du AdGuard Home nicht.

1. **Ports prüfen.** AdGuard Home braucht Port 53 für DNS. Ist in DSM das Paket „DNS Server“ installiert, ist der Port belegt: Entscheide dich für eines von beiden. Die Ports 80 und 443 gehören DSM, die Oberfläche von AdGuard bekommt deshalb einen eigenen Port, hier 3000.
2. **Ordner anlegen.** Mit File Station `/volume1/docker/adguard/work` und `/volume1/docker/adguard/conf`. Dort liegen später Einstellungen und Protokolle.
3. **Container erstellen.** Container Manager → Registrierung → `adguard/adguardhome` suchen und herunterladen. Dann Container → Erstellen: Netzwerk „host“ (damit AdGuard die echten Adressen der Geräte sieht), die beiden Ordner nach `/opt/adguardhome/work` und `/opt/adguardhome/conf` einbinden, automatischen Neustart einschalten.
4. **Einrichtungsassistent.** Im Browser `http://<NAS-IP>:3000` öffnen. Oberfläche auf Port 3000 lassen, DNS auf Port 53, Benutzername und ein starkes Passwort vergeben.
5. **Funktion prüfen, bevor du etwas umstellst.** Am Computer: `nslookup example.org <NAS-IP>` liefert eine Adresse. Erst dann weiter.
6. **DNS-Umschreibung anlegen** wie in Fall A.
7. **Ein einzelnes Gerät umstellen.** Trage an einem Computer von Hand die NAS-IP als DNS-Server ein und öffne `http://ark.home.arpa`. Funktioniert das und laufen andere Seiten weiter, stelle im Router unter DHCP den DNS-Server auf die NAS-IP. Geräte übernehmen das nach dem nächsten Verbinden mit dem WLAN.

Fällt das NAS aus, hat mit dieser Einstellung kein Gerät im Heimnetz mehr Namensauflösung. Der Rückweg steht unter „Vorher notieren“.

**Fall C · Anderer lokaler DNS-Dienst.** Viele Router und DNS-Dienste können einen lokalen Namen auf eine IP-Adresse legen. Trage dort `ark.home.arpa` → NAS-IP ein. AdGuard ist keine Voraussetzung.

**Vorher notieren.** Schreibe die bisherigen DNS-Einstellungen deines Routers auf, bevor du etwas änderst. Fällt der DNS-Dienst aus, trägst du die alten Werte wieder ein und das Heimnetz funktioniert wie zuvor. Teste Änderungen zuerst an einem einzelnen Gerät.

**Wenn der Name nicht ankommt.** 🚧 Diese Hinweise sind nicht an einem Gerät durchgespielt.

- **Gerät fragt einen anderen DNS-Dienst.** Browser mit „sicherem DNS“ (DNS über HTTPS), ein eingeschaltetes VPN oder „Privat-Relay“ umgehen den lokalen DNS-Dienst. Für den Test ausschalten.
- **IPv6.** Verteilt der Router zusätzlich einen DNS-Server über IPv6, fragen manche Geräte dort zuerst. Trage im Router auch dafür das NAS ein oder schalte die Verteilung des IPv6-DNS ab.
- **Alte Antwort gemerkt.** Gerät kurz vom WLAN trennen und neu verbinden.
- **Prüfen.** `nslookup ark.home.arpa` nennt die NAS-IP und als antwortenden Server deinen DNS-Dienst. Steht dort ein anderer Server, liegt es an den DNS-Einstellungen des Geräts oder Routers.

**Rückweg.** Im Router wieder die notierten DNS-Werte eintragen, Geräte neu verbinden. ARK bleibt dabei unverändert und ist am NAS weiter unter `http://127.0.0.1:8181` erreichbar.

## 8. DSM Reverse Proxy

**Status · Regel auf der Referenzinstallation eingerichtet. Am 22.12.2026 meldete der Eigentümer die Anmeldung in der Verwaltung von ARK über diesen Weg als erfolgreich. HTTPS und geschützter Verwaltungszugang sind 🚧 offen (Phase 2).**

Ein Reverse Proxy nimmt Anfragen aus dem Heimnetz an und reicht sie an ARK weiter. DSM → Systemsteuerung → Anmeldeportal → Erweitert → Reverse Proxy → Erstellen.

| Feld | Wert im Beispiel | Bedeutung |
|---|---|---|
| Beschreibung | `ARK` | frei wählbar |
| Quelle · Protokoll | `HTTP` | so ruft der Browser ARK auf |
| Quelle · Hostname | `ark.home.arpa` | der Name aus Kapitel 7 |
| Quelle · Port | `80` | Standardport für HTTP, im Browser unsichtbar |
| Ziel · Protokoll | `HTTP` | Weitergabe innerhalb des NAS |
| Ziel · Hostname | `127.0.0.1` | „dieses NAS selbst“ |
| Ziel · Port | `8181` | der Port aus Kapitel 3 |

Richte keine Portfreigabe im Router ein. ARK ist für das eigene Netz gedacht und gehört nicht ins Internet.

**Wichtig für die Verwaltung.** Über ungeschütztes HTTP im WLAN sollen keine Passwörter gesendet werden. Bis der geschützte Zugang mit vertrauenswürdigem Zertifikat beschrieben und getestet ist, melde dich an der Verwaltung noch nicht über das Heimnetz an. Klicke Zertifikatswarnungen nicht weg.

## 9. Erster Artikel

**Status · Für eigene Artikel ausführbar und getestet. Wissensarchive in der Compose-Installation sind automatisch getestet (Datei ablegen, erkennen, freigeben, suchen, lesen, auch ohne Internet). Der Download aus dem Katalog ist automatisch getestet. Auf der Referenzinstallation hat der Eigentümer am 22.12.2026 ein kleines Archiv über die Verwaltung geladen und als vorhanden gemeldet.**

So gibst du heute einen eigenen Artikel frei:

1. Verwaltung öffnen (`/admin`) und anmelden.
2. Menü „Quellen“ → „Erstellen“. Titel und Stand eintragen, „Freigegeben“ einschalten, speichern.
3. Menü „Artikel“ → „Erstellen“. Titel, Quelle und Text eintragen und speichern. Neue Artikel sind zunächst **nicht** freigegeben.
4. In der Artikelliste auf „Freigeben“ klicken. Erfolgssignal: Der Haken in der Spalte „Freigegeben“ ist grün.
5. Startseite öffnen, einen Begriff aus dem Artikel suchen und den Treffer öffnen.
6. Zurückziehen: in der Artikelliste „Zurückziehen“ wählen und bestätigen. Der Artikel verschwindet sofort aus Suche, Bibliothek und Direktlink.

So lädst du ein Wissensarchiv aus dem Katalog (das Gerät braucht dafür Internet):

1. Verwaltung → „Downloads“ → „Archiv im Katalog suchen“.
2. Sprache wählen, im Feld „Archiv“ einen Suchbegriff eingeben, zum Beispiel „Wikipedia“. Jeder Treffer nennt Variante, Stand und **Größe**. Fang mit einem kleinen Archiv an: Varianten mit „mini“ oder „nopic“ sind deutlich kleiner als „maxi“.
3. „Herunterladen“ wählen. Der Download läuft im Hintergrund weiter, auch wenn du die Seite schließt. Die Liste zeigt den Fortschritt.
4. Nach „Fertig“ etwa eine Minute warten. Das Archiv erscheint unter „Quellen“ und ist dort **nicht** freigegeben. Fehlt es, hilft „Archive suchen“.
5. In der Quellenliste auf „Freigeben“ klicken, dann auf der Startseite suchen.

Was dabei gilt:

- ARK lädt nur über HTTPS von `download.kiwix.org` und übernimmt eine Datei erst, wenn ihre Prüfsumme (SHA-256) mit der veröffentlichten übereinstimmt.
- Vor dem Start prüft ARK den freien Speicherplatz und lässt 200 MB Reserve.
- Bricht die Verbindung ab, bleibt der geladene Teil erhalten. „Erneut versuchen“ setzt dort fort.
- Eine neue Fassung eines Archivs wird als eigene Datei geladen. Die bisherige bleibt lesbar, bis du sie selbst löschst oder die automatische Aktualisierung sie ablöst.

So lädst du viele Archive auf einmal:

1. Schreibe eine Textdatei mit einem Katalognamen je Zeile, zum Beispiel `liste.txt`. Gibt es ein Archiv in mehreren Varianten, hänge die gewünschte mit Doppelpunkt an. Zeilen mit `#` sind Kommentare.

   ```text
   wikipedia_de_all:nopic
   klexikon_de_all:maxi
   devdocs_en_php
   ```

2. Lege die Datei in den Ordner mit den Wissensarchiven (`ARK_ZIM_PATH`). Im Container heißt er `/data/zim`.
3. Erst ansehen, was geladen würde: `docker compose exec app php artisan ark:download-archives --file=/data/zim/liste.txt --dry-run`. Die Ausgabe nennt jede Datei mit Größe, die Summe und den freien Platz. Unbekannte Namen und fehlende Varianten werden mit den möglichen Varianten genannt.
4. Einreihen: derselbe Befehl ohne `--dry-run`. Nach der Rückfrage laufen die Downloads nacheinander im Hintergrund, die kleinsten zuerst. Fortschritt, Abbrechen und erneutes Versuchen wie gewohnt unter „Downloads“.
5. Freigeben: unter „Quellen“ mehrere Archive ankreuzen und „Ausgewählte freigeben“ wählen. Auf demselben Weg schaltest du mit „Automatisch aktualisieren“ die automatische Aktualisierung für mehrere Archive ein.

Den Katalognamen eines Archivs findest du im Suchdialog unter „Downloads“ nicht direkt. Er ist der Dateiname ohne Variante und Datum: Aus `wikipedia_de_all_nopic_2026-10.zim` wird `wikipedia_de_all:nopic`. Geprüft ist der Befehl automatisch und im Probelauf gegen den echten Katalog, 🚧 nicht im Container.

**Was ARK aus einem Archiv anzeigt.** In der Leseansicht Textseiten und Bilder, Skripte entfernt ARK dort. Archive aus PDF-Sammlungen, Simulationen oder mit eigener Bedienung brauchen die Originalansicht, siehe unten. Lade bei unbekannten Quellen zuerst ein kleines Archiv und sieh es dir an.

So hält ARK ein Archiv von selbst aktuell (aus, solange du es nicht einschaltest):

1. Verwaltung → „Quellen“ → beim Archiv „Bearbeiten“ → „Automatisch aktualisieren“ einschalten und speichern.
2. ARK fragt dann einmal täglich (04:15 Uhr) den öffentlichen Katalog nach einer neueren Fassung dieses Archivs. Gibt es eine, erscheint sie unter „Downloads“ und wird wie jeder Download geprüft.
3. Sobald Kiwix die neue Fassung anbietet, wechselt die Quelle auf sie. Die Freigabe bleibt, wie sie war. Erst danach löscht ARK die ältere Datei dieses Archivs.

Was dabei gilt:

- Ohne ein markiertes Archiv fragt ARK nichts im Internet ab. Ist das Gerät offline, passiert nichts, und der nächste Lauf versucht es wieder.
- Während des Wechsels liegen beide Fassungen auf dem Gerät. Reicht der Platz dafür nicht, startet der Download nicht und die bisherige Fassung bleibt.
- Brichst du einen solchen Download unter „Downloads“ ab, startet ARK ihn nicht von selbst neu.
- Gelöscht werden nur ältere Dateien desselben Archivs mit dem üblichen Namen (`…_JJJJ-MM.zim`), und nur bei eingeschalteter Aktualisierung.
- Sofort statt nachts: `docker compose exec app php artisan ark:update-archives`.
- 🚧 Ein echter Wechsel auf eine neuere Fassung wurde noch nicht beobachtet, weil der Katalog seit der Umsetzung keine neuere anbietet. Geprüft ist der Ablauf mit nachgestellten Serverantworten.

So fügst du ein Wissensarchiv von Hand hinzu (Weg B):

1. **Archiv besorgen.** Lade an einem Gerät mit Internet eine ZIM-Datei, zum Beispiel von der Downloadseite des Kiwix-Projekts. Fang mit einer kleinen Datei an. Beachte die Lizenz des Archivs.
2. **Datei ablegen.** Kopiere sie in den Ordner aus `ARK_ZIM_PATH` (Vorgabe `deploy/runtime/zim`). Der Dateiname muss auf `.zim` enden. Der ARK-Benutzer braucht Leserechte.
3. **Kurz warten.** Kiwix sieht alle 15 Sekunden in den Ordner und übernimmt die Datei, sobald sie vollständig kopiert ist. Ein Neustart ist nicht nötig. Erfolgssignal: `docker compose logs kiwix` zeigt „1 Archiv(e) in /data/zim“.
4. **Erkennen.** Verwaltung → „Quellen“ → „Archive suchen“. Das Archiv erscheint in der Liste, ist aber **nicht** freigegeben. Ohne Browser geht dasselbe mit `docker compose exec app php artisan ark:sync-archives`.
5. **Freigeben.** In der Quellenliste auf „Freigeben“ klicken.
6. **Prüfen.** Startseite öffnen: Das Archiv steht unter „Wissensarchive“. Einen Begriff suchen und einen Treffer öffnen.

**Leseansicht und Originalansicht.** Jedes Archiv hat unter „Quellen“ → „Bearbeiten“ eine Darstellung:

- **Leseansicht** · ARK bereinigt die Seiten und zeigt sie im eigenen Layout. Passt zu Wikipedia und verwandten Wikis und ist dort die Vorgabe.
- **Originalansicht** · ARK zeigt die Seiten des Archivs unverändert in einem Rahmen unter der eigenen Kopfzeile. Das brauchen Archive mit eigener Bedienung, Skripten, PDF-Dateien oder Videos, zum Beispiel Stack Exchange, DevDocs, PhET-Simulationen oder PDF-Sammlungen. Für alle Archive außer den Wikis ist das die Vorgabe.

**Die zweite Adresse.** Seiten in der Originalansicht führen eigene Skripte aus. Damit diese Skripte nie an die Verwaltung von ARK herankommen, liefert ARK sie über eine zweite Adresse aus: denselben Namen mit einem anderen Port, in der Vorgabe 8182. Für den Browser ist das eine fremde Herkunft. Unter dieser Adresse beantwortet ARK nichts außer freigegebenen Archivinhalten.

- In `.env` steht dafür `ARK_ARCHIVE_URL`, zum Beispiel `http://ark.home.arpa:8182`. Der Name muss derselbe sein wie in `APP_URL`.
- Der Port muss aus dem Heimnetz direkt erreichbar sein. Er läuft nicht über den Reverse Proxy aus Kapitel 8. Ist in DSM die Firewall eingeschaltet, gib Port 8182 für das Heimnetz frei (Systemsteuerung → Sicherheit → Firewall, 🚧 Klickpfad nicht geprüft).
- Ohne `ARK_ARCHIVE_URL` bleibt die Originalansicht auf der Adresse von ARK und sperrt Skripte in eine strengere Abschottung. Einfache Archive funktionieren damit, Simulationen, Lehrbuch- und PDF-Sammlungen starten nicht.
- 🚧 Rufst du ARK über HTTPS auf, blockiert der Browser eine zweite Adresse mit `http://`. Sie braucht dann ebenfalls HTTPS, zum Beispiel über einen zweiten Reverse-Proxy-Eintrag. Das ist noch nicht beschrieben und nicht geprüft.

Geprüft auf dem Entwicklungsrechner mit je einem kleinen Archiv: DevDocs, Stack Exchange, NHS Medicines, Open Textbook Library, PhET und einer PDF-Sammlung (`zimgit-water`), einschließlich Anzeige einer PDF-Datei im Rahmen. Im Container ist die zweite Adresse automatisch getestet, auf dem NAS 🚧 noch nicht. Nicht geprüft sind Karten (`maps_…`), Videos und sehr große Dateien.

**Suche in PDF-Dokumenten.** Kiwix durchsucht bei PDF-Sammlungen nur die Übersichtsseite, nicht die Dateien. ARK liest deshalb den Text der PDF-Dateien selbst ein, aus Archiven und aus den Dokumenten an eigenen Artikeln. Ein Treffer ist eine Seite: Er nennt Datei und Seitenzahl und öffnet das PDF an dieser Seite. Die KI (Kapitel 12) bekommt dieselben Seiten als Fundstellen.

- **Wann eingelesen wird** · Von selbst, im Hintergrund über den Dienst `worker`: jede Stunde alle Archive, die neu sind oder eine neuere Fassung haben, und sofort, wenn sich die Dokumente eines Artikels ändern. Von Hand: Verwaltung → „Quellen“ → Quellen auswählen → „PDF-Texte der Ausgewählten einlesen“. Per Befehl, sofort und mit Ausgabe je Archiv: `docker compose exec app php artisan ark:index-documents --now` (mit `--all` auch bereits eingelesene).
- **Erfolgssignal** · In der Liste der Quellen steht in der Spalte „PDF-Suche“ zum Beispiel „7 PDFs · 303 von 314 Seiten mit Text“. Ein Strich bedeutet: keine PDF-Dateien in dieser Quelle.
- **Seiten ohne Text** · Gescannte Seiten sind nur ein Bild. Sie werden mitgezählt, aber nicht gefunden. Eine Texterkennung gibt es nicht. Ist der Anteil „mit Text“ klein, ist die Sammlung über die Suche kaum erschließbar.
- **Was gefunden wird** · Seiten, auf denen alle Suchwörter vorkommen. Englische Wortformen zählen mit („filter“ findet „filters“ und „filtering“), deutsche nicht: „Filter“ findet nicht „Filtern“. Je Quelle werden höchstens 5.000 Seiten gezählt; nur bis zu dieser Zahl stehen die besten Treffer vorn. Es wird nicht übersetzt: Englische Dokumente brauchen englische Suchwörter. Tabellen und mehrspaltige Seiten können durcheinander ankommen, Zeichnungen gar nicht.
- **Wo der Text liegt** · In `runtime/database/documents.sqlite`. Die Datei enthält nur Kopien und lässt sich jederzeit neu aufbauen. Sie ist nicht Teil der täglichen Sicherung. Wird sie gelöscht, liest ARK die betroffenen Archive beim nächsten stündlichen Lauf von selbst neu ein. Bei großen Sammlungen wird sie mehrere GB groß (gemeldet: 8 GB bei rund zwei Millionen Seiten).
- **Die Suche ist langsam** · `docker compose exec app php artisan ark:search-timing "water"` misst je Quelle, wie lange die Suche nach Einträgen und nach PDF-Seiten dauert, und nennt die langsamsten zuerst. Die erste Suche nach einem Wort ist auf Festplatten deutlich langsamer als die zweite, weil die Archive erst von der Platte gelesen werden. ARK fragt vier Archive gleichzeitig und wartet je Archiv höchstens zehn Sekunden; danach erscheint die Quelle als „gerade nicht erreichbar“.
- **Neuaufbau nach dem Update vom 23.12.2026** · Ein Index, der mit der ersten Fassung eingelesen wurde, machte die Suche bei großen Sammlungen minutenlang. Nach dem Update durchsucht ARK ihn nicht mehr; die übrige Suche läuft sofort wieder normal. Zur Minute 25 der nächsten Stunde, oder sofort mit `docker compose exec app php artisan ark:index-documents`, verwirft ARK die alte Indexdatei und liest alle PDF-Dokumente neu ein. Das dauert so lange wie das erste Einlesen. Die Spalte „PDF-Suche“ zeigt den Fortschritt je Quelle.
- **„fehlgeschlagen“ in der Spalte** · Das Programm zum Auslesen fehlt oder Kiwix war nicht erreichbar. Näheres steht im Protokoll von `worker`. Danach erneut von Hand anstoßen.

Geprüft auf dem Entwicklungsrechner: sieben Archive in 1,6 Sekunden eingelesen, darunter eine PDF-Sammlung mit 7 Dateien und 314 Seiten und ein Lehrbuch mit 516 Seiten, dazu ein Dokument an einem eigenen Artikel. Mit einem nachgebauten Index von 1,5 Millionen Seiten in 20 Quellen dauerte die Suche nach einem häufigen Wort über alle Quellen 0,2 bis 0,3 Sekunden. 🚧 Nicht geprüft: Neuaufbau und Suchtempo auf dem NAS mit seinen Festplatten.

**Dokumente an eigenen Artikeln.** Im Formular eines Artikels lassen sich unter „Dokumente (PDF)“ bis zu 20 PDF-Dateien mit je höchstens 60 MB anhängen, zum Beispiel die Anleitung eines Geräts. Leser finden sie unter dem Artikel, sobald er freigegeben ist. Die Suche findet den Dateinamen, nicht den Inhalt der Datei. Die Dateien liegen in `runtime/database/attachments`.

Ein Archiv entfernen: zuerst in der Verwaltung zurückziehen, dann die Datei löschen.

Suche und Lesen am Handy im WLAN hat der Eigentümer am 22.12.2026 auf der Referenzinstallation als in Ordnung gemeldet.

## 10. Fehlerhilfe

**Status · Zeilen zu DNS, Netz und Proxy sind allgemeine Erfahrung und werden in Phase 2 am Gerät durchgespielt. Zeilen mit 🚧 betreffen Funktionen, die es noch nicht gibt.**

| Symptom | Mögliche Ursache | Test | Abhilfe |
|---|---|---|---|
| „Seite nicht erreichbar“ bei `ark.home.arpa` | Gerät nutzt nicht den lokalen DNS-Dienst | `http://192.168.1.50` öffnen. Erscheint DSM, liegt es am DNS | DNS-Umschreibung und DNS-Einstellung des Routers prüfen (Kapitel 7) |
| Am Handy nicht erreichbar, am PC schon | Handy nutzt Mobilfunk statt WLAN | WLAN-Symbol prüfen, mobile Daten kurz ausschalten | Mit dem Heim-WLAN verbinden |
| Nur im Gast-WLAN nicht erreichbar | Gastnetz ist vom Heimnetz getrennt | Im normalen WLAN testen | Gerät ins Heimnetz nehmen |
| Es erscheint die DSM-Anmeldeseite | Reverse-Proxy-Regel greift nicht | Hostname der Regel mit der Adresszeile vergleichen | Regel aus Kapitel 8 korrigieren |
| Fehler 502 oder 504 | Der Dienst `app` läuft nicht oder falscher Zielport | `docker compose ps` oder Container Manager → Projekt → Status | Projekt starten, Zielport prüfen |
| Fehler 400 „Bad Request“ | Der aufgerufene Hostname steht nicht in `ARK_ALLOWED_HOSTS` | Eintrag in `.env` mit der Adresszeile vergleichen | Hostnamen ergänzen oder Eintrag leeren, neu starten |
| Fehler 404 bei einem Artikel | Artikel oder Quelle ist nicht freigegeben | In der Verwaltung beide Haken prüfen | Artikel und Quelle freigeben |
| Browser springt auf `https://` | Browser erzwingt HTTPS oder alte Umleitung | Adresse mit `http://` ausschreiben, privates Fenster nutzen | Bis Phase 2 HTTP verwenden |
| Startseite zeigt „Noch keine Inhalte freigegeben.“ | Leere Bibliothek | Verwaltung → Artikel | Inhalte anlegen und freigeben (Kapitel 9) |
| „… ist gerade nicht erreichbar.“ bei einem Archiv | Der Dienst `kiwix` läuft nicht oder die Datei wurde entfernt | `docker compose ps` und `docker compose logs kiwix` | Dienst starten, Datei zurücklegen. Eigene Artikel bleiben währenddessen lesbar |
| „Archive suchen“ findet eine abgelegte Datei nicht | Datei endet nicht auf `.zim`, ist unvollständig oder nicht lesbar | `docker compose logs kiwix` zeigt „Uebersprungen“ oder „0 Archiv(e)“ | Dateiname, Leserechte und `ARK_ZIM_PATH` prüfen, Datei neu kopieren |
| Suche findet einen vorhandenen Artikel nicht | Artikel nicht freigegeben oder anderes Wort | Kürzeren Begriff suchen | Freigabe prüfen |
| Dienst `app` startet immer wieder neu | Fehlende Schreibrechte oder falsche Benutzernummer | `docker compose logs app` zeigt „ARK: Keine Schreibrechte auf …“ | `PUID` und `PGID` in `.env` prüfen, Ordner `runtime` dem Benutzer zuweisen |
| 🚧 Container startet nicht auf dem NAS | Falsches Volume oder falsche Architektur | folgt mit dem NAS-Test | folgt mit dem NAS-Test |
| Projekt startet nicht, Meldung „port is already allocated“ (🚧 nicht nachgestellt) | Anderer Dienst nutzt den Port aus `ARK_HTTP_PORT` | Am NAS per SSH: `sudo netstat -tlnp \| grep 8181` | In `.env` einen freien Port eintragen, Projekt neu erstellen und die Reverse-Proxy-Regel anpassen |
| Download zeigt „Fehlgeschlagen“ | Verbindung unterbrochen, zu wenig Speicherplatz oder falsche Prüfsumme | Der Grund steht in der Liste unter dem Zustand | Bei Verbindungsabbruch „Erneut versuchen“. Bei Platzmangel Platz schaffen, dann erneut versuchen |
| Download bleibt bei „Wartet“ | Der Dienst `worker` läuft nicht | `docker compose ps` | Projekt starten. Auf dem Entwicklungsrechner `php artisan queue:work` starten |
| Download zeigt „Unterbrochen“ | ARK wurde während des Downloads neu gestartet | Liste in der Verwaltung | „Erneut versuchen“ setzt an der gleichen Stelle fort |

Namensauflösung mit Terminal prüfen: `nslookup ark.home.arpa` funktioniert unter macOS, Linux und Windows. Erwartet wird die IP-Adresse des NAS.

**Protokolle teilen.** Entferne vor dem Weitergeben alle Zeilen mit `APP_KEY`, Passwörtern, E-Mail-Adressen und IP-Adressen. Die Datei `.env` gibst du nie weiter.

## 11. Betrieb

**Status · Erhalt der Daten bei Neustart und Neuaufbau, Sicherung und Wiederherstellung der Datenbank sind automatisch im Container getestet. Aktualisieren hat der Eigentümer auf der Referenzinstallation als gelungen gemeldet. Die nächtliche Sicherung auf dem NAS, die geplante Aufgabe, die Rückkehr zur vorherigen Version und die Deinstallation sind 🚧 nicht getestet.**

Was wo liegt:

| Ordner | Inhalt | Sichern? |
|---|---|---|
| `runtime/database` | Datenbank mit Artikeln, Konten und Freigaben, dazu der Schlüssel `app.key` | Ja, immer beides zusammen |
| `runtime/database/backups` | Tägliche Kopien von Datenbank und Schlüssel, die letzten sieben | Ja, das ist der Ordner für deine Sicherung |
| `runtime/database/documents.sqlite` | Text der PDF-Dokumente für die Suche | Nein, wird neu eingelesen |
| `runtime/database/attachments` | PDF-Dokumente, die an eigenen Artikeln hängen | Ja. Sie sind nicht Teil der täglichen Datenbankkopie |
| `runtime/storage` | Zwischenspeicher | Nein, wird neu erzeugt |
| `runtime/logs` | Protokolle | Nach Bedarf |
| `runtime/zim` (oder `ARK_ZIM_PATH`) | Wissensarchive | Nach Bedarf, lassen sich neu herunterladen |
| `.env` | Deine Einstellungen | Ja |

- **Neustart und Neuaufbau** · `docker compose down` und `docker compose up -d` löschen keine Daten. Getestet: Artikel, Freigaben und Schlüssel bleiben erhalten.
- **Aktualisieren (Weg A)** · Neuere Images laden und neu starten: `docker compose pull`, dann `docker compose up -d`. Im Container Manager siehe Kapitel 6. Auf der Referenzinstallation hat der Eigentümer das am 22.12.2026 per SSH durchgeführt und als gelungen gemeldet.
- **Alte Images aufräumen** · Auf der Referenzinstallation bestätigt (Rückmeldung vom 24.12.2026). Docker überschreibt beim Aktualisieren nichts: Das bisherige Image bleibt ohne Etikett liegen und erscheint im Container Manager unter „Image“ als `<none>`. Nach jedem Update sammelt sich so ein weiterer Stand an. Aufräumen: `sudo docker image prune -f`. Das löscht nur Images ohne Etikett, die kein Container mehr benutzt, auf dem ganzen Gerät und nicht nur von ARK. Laufende Container und alle Daten bleiben unberührt. Im Container Manager lassen sich die Einträge `<none>` auch einzeln markieren und löschen. Alles in einem Zug: `sudo docker compose pull && sudo docker compose up -d && sudo docker image prune -f`.
- **Meldungen des Workers** · Im Protokoll von `worker` steht stündlich, dass der Worker wegen erreichter Höchstlaufzeit beendet wurde. Das ist Absicht: Der Prozess wird ersetzt, der Container läuft weiter.
- **Wenn eine neue Version eine neue `compose.yaml` braucht** · Manche Versionen bringen neue Einstellungen oder Ports mit, zuletzt die zweite Adresse für Archive. Ersetze dann `compose.yaml` im Projektordner durch die neue Datei aus dem Ordner `deploy`, ergänze die neuen Zeilen in `.env` und erstelle das Projekt neu. Deine Daten bleiben dabei erhalten.
- **Welche Version läuft** · Die Verwaltung nennt am Fuß jeder Seite den Stand des laufenden Images, zum Beispiel „ARK · Version 1dde06e vom 22.12.2026“. Die Angabe entsteht beim automatischen Bau. Bei selbst gebauten Images (Weg B) steht dort „Entwicklungsstand ohne Versionsangabe“, solange du `ARK_VERSION` beim Bau nicht setzt. Dafür fragt ARK nichts im Internet ab.
- **Neue Version suchen** · Verwaltung → Dashboard → „Nach neuer Version suchen“. Erst nach deiner Bestätigung fragt ARK bei der Registry von GitHub, welche Version zuletzt veröffentlicht wurde. Es wird nichts geladen und nichts verändert. Gibt es eine neuere, steht der Hinweis danach am Fuß der Verwaltung, bis du aktualisiert hast. Von selbst sucht ARK nie.
- **Warum es keinen Knopf „Aktualisieren“ gibt** · Ein Container kann sich nicht selbst ersetzen. Dafür müsste ARK Docker auf dem Gerät steuern dürfen, und das käme vollen Rechten über alle anderen Container gleich.
- **Automatisch aktualisieren (Synology)** · 🚧 Nicht getestet. DSM → Systemsteuerung → Aufgabenplaner → Erstellen → Geplante Aufgabe → Benutzerdefiniertes Skript. Benutzer `root`, Zeitplan zum Beispiel wöchentlich nachts, Skript: `cd /volume1/docker/ark && docker compose pull && docker compose up -d && docker image prune -f`. ARK ist dabei für etwa eine Minute nicht erreichbar. Wer lieber selbst entscheidet, wann sich etwas ändert, lässt die Aufgabe weg.
- **Aktualisieren (Weg B)** · Neuen Quellcode holen, dann `docker compose -f compose.yaml -f compose.build.yaml up -d --build`. Die Datenbank wird beim Start automatisch angepasst. Lege vorher eine Kopie von `runtime/database` an. 🚧 Der Wechsel zwischen zwei Versionen wurde noch nicht getestet, weil es erst eine gibt.
- **Sicherung** · ARK schreibt jede Nacht um 03:40 Uhr eine vollständige Kopie der Datenbank und des Schlüssels nach `runtime/database/backups/ark-JJJJMMTT-HHMMSS` und behält die letzten sieben. Das geht im laufenden Betrieb. Sofort statt nachts: `docker compose exec app php artisan ark:backup`. Diese Kopien liegen auf demselben Datenträger wie das Original. Nimm den Ordner `runtime/database/backups` deshalb in deine eigene Sicherung auf ein anderes Gerät auf (auf Synology zum Beispiel mit Hyper Backup). Kopiere nie die laufende `database.sqlite` selbst, sie kann mitten in einer Änderung stecken. Die Dateien enthalten Konten und den Schlüssel, gib sie nicht weiter.
- **Wiederherstellen** · 1. ARK anhalten (`docker compose down` oder Projekt im Container Manager stoppen). 2. In `runtime/database` die Dateien `database.sqlite-wal` und `database.sqlite-shm` löschen, falls vorhanden. 3. `database.sqlite` aus dem gewünschten Sicherungsordner nach `runtime/database/database.sqlite` kopieren. Nach einem Verlust des ganzen Ordners auch `app.key` zurückkopieren. 4. ARK starten. Erfolgssignal: Anmeldung und Artikel sind auf dem Stand der Sicherung. Alles, was danach geändert wurde, ist weg. Wissensarchive sind nicht Teil der Sicherung; fehlen sie, lade sie neu.
- **Sicherung vor einer Aktualisierung** · Bringt eine neue Version eine Änderung an der Datenbank mit, schreibt ARK beim Start zuerst eine Sicherung des alten Stands in denselben Ordner. Schlägt sie fehl, startet ARK trotzdem und meldet das im Protokoll von `app`.
- **Zurück zur vorherigen Version** · 🚧 Nicht getestet. 1. Vor dem Aktualisieren die laufende Version am Fuß der Verwaltung notieren, zum Beispiel `329dc80`. 2. ARK anhalten. 3. In `.env` die drei Zeilen `ARK_IMAGE_APP`, `ARK_IMAGE_WEB` und `ARK_IMAGE_KIWIX` aktivieren und auf die alte Marke setzen, zum Beispiel `ARK_IMAGE_APP=ghcr.io/lars-friedrich-hmf/ark-app:sha-329dc80`. 4. Hat die neue Version die Datenbank geändert, die Sicherung von vor der Aktualisierung zurückkopieren (siehe „Wiederherstellen“). 5. ARK starten.
- **Deinstallieren** · 1. Projekt im Container Manager stoppen und löschen, oder `docker compose down`. Getestet: Dabei bleiben alle Daten im Laufzeitordner erhalten, ein erneutes Erstellen bringt ARK mit allen Inhalten zurück. 2. Erst wenn du die Daten wirklich nicht mehr brauchst: den Laufzeitordner und den Ordner mit den Wissensarchiven löschen. Das lässt sich nicht rückgängig machen. 3. Reverse-Proxy-Regel aus Kapitel 8 und DNS-Umschreibung aus Kapitel 7 entfernen. 4. Nicht mehr benötigte Images im Container Manager unter „Image“ löschen. Die Schritte 2 bis 4 sind 🚧 nicht getestet.
- **Wissensarchive** lassen sich neu herunterladen und müssen nicht zwingend gesichert werden.
- **DNS zuerst zurückstellen.** Wenn du den DNS-Dienst abschalten willst, trage vorher im Router wieder die alten DNS-Werte ein. Sonst verliert das ganze Heimnetz die Namensauflösung.

## 12. KI-Antworten (optional)

**Status · Die Seite von ARK ist automatisch getestet (15 Tests) und auf dem Entwicklungsrechner mit einem nachgestellten Modellserver im Browser geprüft. Mit einem echten Modell (MLX-Serve mit Qwen3.8-27B auf einem Mac) wurden dort rund ein Dutzend Fragen gestellt, die Ergebnisse stehen in der Roadmap. 🚧 Noch nicht geprüft: die Referenzinstallation und der Weg über den Reverse Proxy.**

ARK kann Fragen an ein Sprachmodell weitergeben, das auf einem anderen Gerät in deinem Netz läuft, zum Beispiel auf einem Mac mit MLX oder Ollama. ARK selbst enthält kein Modell und lädt keines herunter. Ohne diese Einrichtung ändert sich nichts: Der Knopf erscheint dann gar nicht.

**Was du siehst** · Neben „Suchen“ steht der Knopf „KI befragen“. Er ist ausgegraut, solange das Modell nicht antwortet, etwa weil das andere Gerät aus ist. Die Antwort erscheint Wort für Wort. Aussagen aus deinen Quellen tragen eine Nummer, darunter stehen die Fundstellen zum Anklicken. Findet sich nichts Passendes, antwortet das Modell aus eigenem Wissen, und ARK schreibt dazu, dass es dafür keinen Beleg in deinen Quellen gibt.

**Was das Modell erhält** · Die Frage und kurze Textstellen aus Quellen, die für Leser freigegeben sind. Nicht freigegebene Artikel und Quellen gelangen nie dorthin. ARK schickt das an die Adresse, die du einträgst. Liegt sie im eigenen Netz, verlässt nichts dein Netz.

**Einrichten**

1. Auf dem anderen Gerät einen Server mit OpenAI-kompatibler Schnittstelle starten, der Anfragen aus dem Netz annimmt (nicht nur vom eigenen Gerät). Das können unter anderem MLX, Ollama, LM Studio und llama.cpp. Das Gerät braucht eine feste Adresse im Netz.
2. In ARK anmelden → Verwaltung → „KI“.
3. „Adresse der Schnittstelle“ eintragen, zum Beispiel `http://192.168.1.50:8080/v1`. Die Zahl nach dem Doppelpunkt ist der Port des Servers.
4. „Verbindung prüfen“ anklicken. Erfolgssignal: „Der Server antwortet.“ mit der Liste der vorhandenen Modelle.
5. Einen Namen aus dieser Liste bei „Modell“ eintragen, „KI einschalten“ aktivieren, „Speichern“.
6. Startseite öffnen. Erfolgssignal: Der Knopf „KI befragen“ ist anklickbar.

| Feld | Bedeutung | Vorgabe |
|---|---|---|
| Schlüssel | Nur wenn der Server einen verlangt. Wird verschlüsselt gespeichert und nicht wieder angezeigt | leer |
| Temperatur | Niedrig hält die Antwort näher an den Fundstellen | 0,2 |
| Höchstlänge der Antwort | In Tokens, grob drei Viertel eines Wortes | 700 |
| Zeitlimit | Sekunden, nach denen ARK eine Antwort abbricht | 120 |
| Fundstellen je Frage | Wie viele Textstellen das Modell erhält | 6 |
| Zusätzliche Felder der Anfrage | JSON für Besonderheiten des Servers, zum Beispiel `{"enable_thinking": false}` | leer |
| Zusätzliche Anweisungen | Eigener Text, der an die festen Anweisungen angehängt wird | leer |

**Typische Fehler**

- **„Der Server antwortet nicht.“** · Gerät aus oder im Ruhezustand, falscher Port, `/v1` vergessen, oder der Server nimmt nur Anfragen vom eigenen Gerät an. Auch eine Firewall auf dem anderen Gerät kann die Anfrage ablehnen.
- **Knopf bleibt ausgegraut** · ARK fragt höchstens alle 20 Sekunden nach. Seite nach kurzer Zeit neu laden.
- **Antwort bricht nach etwa einer Minute ohne Text ab** · 🚧 Vermutung, nicht geprüft: Ein Reverse Proxy vor ARK beendet Verbindungen, auf denen eine Minute lang nichts kommt. Das kann passieren, wenn das Modell erst geladen werden muss. Noch einmal versuchen, oder im Reverse Proxy das Zeitlimit erhöhen.
- **Antwort beginnt erst nach langer Pause** · Manche Modelle denken zuerst nach. ARK blendet das aus, die Wartezeit bleibt. Abhilfe je nach Server über „Zusätzliche Felder der Anfrage“.

Grenzen: Jede Frage steht für sich, es gibt keinen Gesprächsverlauf. Archive ohne Volltextindex liefern keine Fundstellen. PDF-Dateien in Archiven und an eigenen Artikeln werden durchsucht, sobald ihr Text eingelesen ist (Kapitel 9, „Suche in PDF-Dokumenten“). Gescannte Seiten ohne Text bleiben außen vor. Höchstens zehn Fragen pro Minute je Gerät. Antworten können Fehler enthalten.

## Checkliste

Heute möglich (Prototyp auf dem Entwicklungsrechner):

- [ ] `php artisan test` meldet keine Fehler
- [ ] `npm run build` läuft durch
- [ ] Startseite ohne Inhalte zeigt „Noch keine Inhalte freigegeben.“
- [ ] Nach dem Einspielen der Beispiele findet die Suche „Kartoffeln“
- [ ] Der Artikel öffnet sich mit Bild, Inhaltsverzeichnis und internem Link
- [ ] Administrationskonto mit `php artisan ark:create-admin` angelegt
- [ ] Artikel in der Verwaltung freigegeben und wieder zurückgezogen

Mit Docker Compose auf einem Linux-Host (Weg B):

- [ ] `.env` angelegt, `PUID` und `PGID` eingetragen
- [ ] `docker compose ps` zeigt vier laufende Dienste
- [ ] Startseite unter der eingetragenen Adresse erreichbar
- [ ] `runtime/database/backups` in die eigene Sicherung auf ein anderes Gerät aufgenommen

Auf der Synology, sobald das Release vorliegt (🚧):

- [ ] Eigene Werte aus Kapitel 3 eingetragen
- [ ] Ordner und Benutzer angelegt, SSH wieder ausgeschaltet
- [ ] Container laufen
- [ ] `ark.home.arpa` öffnet ARK am Handy im WLAN
- [ ] Erster Artikel aus einem Archiv gelesen
- [ ] Neustart überstanden und Test ohne Internet bestanden
- [ ] Sicherung eingerichtet

## Lizenz und Inhalte

ARK steht unter der MIT-Lizenz, siehe [LICENSE](LICENSE). Die mitgelieferten Bibliotheken und Programme haben eigene Lizenzen, siehe [Hinweise zu Drittanbietern](DRITTANBIETER.md). Die Lizenzen der Wissensquellen sind davon getrennt und gelten je Quelle. ARK zeigt den Quellenhinweis unter jedem Artikel an. ARK liefert keine fremden Archive oder geschützten Inhalte mit, enthält keine Telemetrie und verlangt keine externe Registrierung.
