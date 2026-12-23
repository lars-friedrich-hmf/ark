# ARK · Gestaltung und Bedienung

Stand 23.12.2026. Dieses Konzept ersetzt das frühere „Feldhandbuch“ (warmes Papier, Waldgrün, Serifen des Systems) vollständig.

## Leitidee · „Leuchtfeuer“

ARK ist ein ruhiger, heller Katalog mit einem einzigen deutlichen Signal. Es soll sich anfühlen wie ein gut gemachtes Werkzeug von heute, nicht wie eine Behördenseite und nicht wie ein Notfallplakat. Drei Entscheidungen tragen das Konzept:

1. **Ein Licht.** Hinter der Suche auf der Startseite liegt ein weicher Farbverlauf aus Indigo, Koralle und Bernstein. Derselbe Verlauf kehrt nur an drei Stellen wieder: im Zeichen, im betonten Wort der Überschrift und in der Fortschrittslinie beim Lesen. Sonst ist die Oberfläche neutral.
2. **Jede Quelle hat ein Gesicht.** Aus dem Namen einer Quelle entstehen zwei Buchstaben und ein Farbton. Dieses Monogramm steht auf der Karte der Quelle, neben jedem Suchtreffer, über jedem Artikel und in der Leiste der Originalansicht. So erkennt man ohne Lesen, woher etwas stammt.
3. **Drei Stimmen in der Schrift.** Bedienung und Überschriften in einer klaren Grotesk, langer Text in einer Serifenschrift, Zahlen und Angaben wie Stand, Anzahl und Art in einer Festbreitenschrift. Wer die Seite überfliegt, unterscheidet damit Inhalt, Bedienung und Katalogangabe.

Das Zeichen ist ein Bogen mit einem Punkt darunter: ein Tor, ein Gewölbe, ein Ort, der etwas bewahrt.

## Farben

Die verbindlichen Werte stehen in `resources/css/app.css`.

| Rolle | Hell | Dunkel |
|---|---|---|
| Hintergrund | #F6F5F1 | #0C0D12 |
| Fläche | #FFFFFF | #15171E |
| Getönte Fläche | #EEEDE7 | #1C1F29 |
| Text | #14161B | #EDEEF2 |
| Sekundärtext | #5A5F6B | #A3A8B5 |
| Akzent für Links, Schaltflächen und Fokus | #4A3FE0 | #A9ABFF |
| Zweite Stimme für Themen und Hinweise | #B4470C | #FFA873 |
| Linie | #E3E1D9 | #252833 |
| Licht (nur Schmuck) | #6D5DFC, #FF8A4C, #FFC94D | #5B4BFF, #FF7A3D, #C98A1A |

Der Hintergrund ist leicht warm, damit die Seite nicht kalt wirkt. Die Farben des Lichts tragen nie Text. Standardmäßig dem Betriebssystem folgen, eine ausdrückliche Wahl lokal speichern und vor dem ersten Zeichnen anwenden.

## Schrift

| Aufgabe | Schrift |
|---|---|
| Bedienung, Überschriften | Geist |
| Langer Text in der Leseansicht | Source Serif 4 mit optischen Größen |
| Angaben: Stand, Anzahl, Art, Abschnittstitel | Geist Mono |

Alle drei sind Teil des Asset-Builds und werden vom eigenen Server ausgeliefert. Nichts kommt von einem fremden Host. Fließtext 19 px bei Zeilenhöhe 1,68, höchstens etwa 44 rem breit. Große Überschriften eng gesetzt und fett.

## Bausteine

- **Kopfzeile** · Bleibt beim Scrollen oben, leicht durchscheinend. Links Zeichen und Name, rechts Bibliothek und Umschalter für das Farbschema. Auf allen Seiten ohne eigene große Suche steht ein kompaktes Suchfeld in der Kopfzeile, auf dem Handy ein Lupensymbol.
- **Karten** · Weiße Flächen mit großem Radius und feiner Linie. Beim Überfahren heben sie sich leicht, der Titel nimmt die Akzentfarbe an und ein Pfeil unten rechts füllt sich. Karten einer Quelle zeigen Monogramm, Umfang, Stand, Sprache und bei Archiven mit eigener Bedienung das Kennzeichen „Originalansicht“.
- **Zeilenlisten** · Suchtreffer und Dokumente stehen als Zeilen in einer gemeinsamen Karte, getrennt durch Linien. Das liest sich schneller als viele einzelne Kästen.
- **Abschnittstitel** · Klein, in Festbreitenschrift und Großbuchstaben, mit einer Linie bis zum Rand.

## Ansichten

**Start** · Die Überschrift „Wissen, das bleibt.“, direkt darunter die große Suche und die Themen. Danach Schnellzugriffe und Wissensarchive als Karten. Kein erklärender Text über oder unter der Überschrift. Speicherdiagramme und Warteschlangen gehören in die Verwaltung.

**KI-Antwort** · Neben „Suchen“ ein zweiter, heller Knopf „KI befragen“ mit Stern. Er ist grau, solange das Modell nicht antwortet, und fehlt ganz, wenn keine KI eingerichtet ist. Auf dem Handy stehen beide Knöpfe unter dem Eingabefeld. Die Antwort steht in einer Karte mit Akzentrand, Belege als kleine Nummern im Text und als Liste darunter, beide öffnen die Fundstelle in einem neuen Tab, damit die Antwort stehen bleibt. Ohne Beleg steht ein Hinweis, dass die Antwort aus dem Wissen des Modells stammt.

**Suche** · Suchtext bleibt oben stehen. Filter nach Quelle und Sprache darunter. Treffer je Quelle gruppiert, mit Monogramm, Anzahl, markiertem Textausschnitt und Stand. Fehlende Quelle und null Treffer getrennt behandeln.

**Bibliothek** · Große Überschrift, Themen als Leiste, die auf dem Handy seitlich scrollt, dann Archive und eigene Quellen mit ihren Artikeln.

**Lesen** · Über dem Titel die Quelle als Plakette mit Monogramm und Stand. Titel sehr groß. Der Text in Serifenschrift, Zwischenüberschriften in der Grotesk mit einer Linie darüber. Rechts das Inhaltsverzeichnis, das beim Lesen mitläuft und den aktuellen Abschnitt hervorhebt, oder der Steckbrief „Auf einen Blick“. Auf dem Handy sind beide eingeklappt. Eine dünne Linie am oberen Rand zeigt den Lesefortschritt. Dokumente eines Artikels stehen als Zeilenliste unter dem Text. Tabellen umbrechen ihren Text, nur eine dann noch zu breite Tabelle lässt sich seitlich verschieben. Externe Links sind gekennzeichnet und werden nie automatisch nachgeladen.

**Originalansicht** · Unter der Kopfzeile eine schmale Leiste mit Zurück, Monogramm, Titel, Stand und „Ohne Rahmen öffnen“. Der Rest des Fensters gehört dem Archiv.

**Karte** · Noch nicht gebaut. Fast bildschirmfüllend mit zurückhaltender Werkzeugleiste und dauerhaft sichtbaren Quellenhinweisen.

## Regeln, die bleiben

- Alles funktioniert ohne JavaScript. Fortschrittslinie und mitlaufendes Inhaltsverzeichnis sind Zugaben.
- Kontrast in den tatsächlichen Kombinationen prüfen. Keine Information allein über Farbe.
- Touchziele mindestens 44 px, sichtbarer Fokus, beschriftete Schaltflächen.
- Bewegung ist kurz und zurückhaltend und entfällt bei „Bewegung reduzieren“.
- Auf gemeinsam genutzten Geräten keinen persönlichen Verlauf ohne bewusste Aktivierung anzeigen.

## Beispieltexte

- Leer · „Noch keine Inhalte freigegeben.“
- Ohne Treffer · „Zu deiner Suche gibt es keine Treffer. Probiere einen kürzeren Begriff.“
- Teilweise verfügbar · „Wikipedia ist gerade nicht erreichbar. Deine Dokumente werden weiterhin durchsucht.“

## Sichtprüfung

Teste 375, 768 und 1440 px, beide Farbschemata, Tastaturbedienung, sichtbaren Fokus, 200 % Zoom und lange deutsche Titel.
