# ARK · Gestaltung und Bedienung

## Leitidee

Wie ein gut lesbares Feldhandbuch mit schneller Suche. Der Artikel bekommt den meisten Platz. Ein kleines, selbst gezeichnetes Lesezeichen mit einer abstrahierten Bergkante kann als Zeichen neben ARK stehen. Eine feine Höhenlinie eignet sich als dezentes Motiv auf der leeren Startseite. Keine Tarnmuster, Neonanzeigen oder dauernden Warnbanner.

## Farben und Schrift

Warmes Papier, Waldgrün und wenig Terrakotta. Überarbeitet am 22.12.2026 nach der ersten Sichtprüfung durch den Eigentümer, der den ersten Entwurf als kalt und lieblos empfand. Die verbindlichen Werte stehen in `resources/css/app.css`.

| Rolle | Hell | Dunkel |
|---|---|---|
| Hintergrund | #F8F5EE | #161A1A |
| Fläche | #FFFFFF | #1E2424 |
| Getönte Fläche | #EFEADF | #252C2B |
| Text | #1E2622 | #EBE8E1 |
| Sekundärtext | #5A645D | #A7AFA9 |
| Akzent für Links, Schaltflächen und Fokus | #1D5C46 | #8FCFAE |
| Hinweis | #9A4A17 | #EFB07A |
| Linie | #E2DCCD | #2F3837 |

Überschriften und Fließtext der Leseansicht in einer Serifenschrift des Systems (Iowan Old Style, Palatino, Georgia), Bedienelemente in der Systemschrift. Keine Webfonts. Fließtext 19 px bei Zeilenhöhe 1,7.

Prüfe Kontrast in den tatsächlichen Kombinationen. Standardmäßig dem Betriebssystem folgen, explizite Auswahl lokal speichern. Theme vor dem ersten Zeichnen anwenden.

## Ansichten

**Start** · Oben links ARK, rechts Bibliothek und Umschalter. Ein deutlich beschriftetes Suchfeld „Wissen durchsuchen“ mit sichtbarer Suchschaltfläche. Darunter drei bis sechs tatsächlich verfügbare Themen und redaktionell gewählte Schnellzugriffe. Anzahl und Stand der Quellen in einer schlichten Fußzeile. Speicherdiagramme und Warteschlangen gehören in die Verwaltung.

**Suche** · Suchtext oben stehen lassen. Ergebnisse als Liste mit Titel, markiertem Textausschnitt, Quelle und Stand. Filter nach Quelle und Sprache. Zurück erhält Filter und Scrollposition. Fehlende Quelle und null Treffer getrennt behandeln.

**Lesen** · Quelle und Archivdatum über dem Titel. Mit Inhaltsverzeichnis oder Steckbrief steht eine Begleitspalte neben dem Text, sonst ist die Textspalte mittig. Der Steckbrief („Auf einen Blick“, aus der Infobox eines Archivartikels) steht auf großem Bildschirm offen neben dem Text und ist auf dem Handy eingeklappt. Bilder auf Spaltenbreite begrenzen. Tabellen umbrechen ihren Text und haben keinen eigenen Rahmen mit Scrollbereich. Nur eine dann noch zu breite Tabelle lässt sich seitlich verschieben. Interne Links bleiben in ARK. Externe Links erkennbar kennzeichnen und nie automatisch nachladen.

**Karte** · Fast bildschirmfüllend mit zurückhaltender Werkzeugleiste und dauerhaft sichtbar bleibenden Quellenhinweisen. Ortsdetails auf dem Handy von unten einblenden. Bei fehlender Standortfreigabe bleibt manuelles Navigieren möglich.

## Beispieltexte

- Leer · „Noch keine Inhalte freigegeben.“
- Ohne Treffer · „Zu deiner Suche gibt es keine Treffer. Probiere einen kürzeren Begriff.“
- Teilweise verfügbar · „Wikipedia ist gerade nicht erreichbar. Deine Dokumente werden weiterhin durchsucht.“
- KI · „Der lokale Assistent ist offline. Du kannst alle verfügbaren Quellen durchsuchen.“

## Sichtprüfung

Teste 375, 768 und 1440 px, beide Farbschemata, Tastaturbedienung, sichtbaren Fokus, beschriftete Schaltflächen, 200 % Zoom und lange deutsche Titel. Plane Touchziele um 44 px. Keine Information allein über Farbe vermitteln. Auf gemeinsam genutzten Geräten keinen persönlichen Verlauf ohne bewusste Aktivierung anzeigen.
