<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Source;
use Illuminate\Database\Seeder;

/**
 * Optional sample content for development and for trying out the interface.
 * The texts were written for ARK. Running the seeder twice does not duplicate anything.
 */
class DevelopmentSeeder extends Seeder
{
    /** Appears only in the unpublished entry. Tests use it to prove that readers cannot find it. */
    public const HIDDEN_SEARCH_WORD = 'Quarzkolibri';

    public function run(): void
    {
        $source = Source::updateOrCreate(['slug' => 'ark-beispielwissen'], [
            'type' => 'local',
            'title' => 'ARK Beispielwissen',
            'language' => 'de',
            'version' => '2026-12',
            'license_note' => 'Eigene Beispieltexte des ARK-Projekts zum Ausprobieren der Oberfläche. Sie ersetzen keine fachliche Beratung.',
            'is_published' => true,
            'last_verified_at' => now(),
        ]);

        Article::updateOrCreate(['slug' => 'kartoffeln-richtig-lagern'], [
            'source_id' => $source->id,
            'title' => 'Kartoffeln richtig lagern',
            'topic' => 'Vorräte',
            'language' => 'de',
            'excerpt' => 'Dunkel, kühl und luftig bleiben Kartoffeln über Monate genießbar. So gelingt die Lagerung im Keller und in der Wohnung.',
            'is_featured' => true,
            'is_published' => true,
            'body' => <<<'MD'
                Kartoffeln sind ein dankbarer Vorrat. Sie brauchen keinen Strom und halten bei guter Lagerung vom Herbst bis ins Frühjahr. Entscheidend sind drei Dinge: Dunkelheit, kühle Temperatur und Luft.

                ![Kartoffeln in einer luftigen Holzkiste](/samples/kartoffelkiste.svg)

                ## Der richtige Ort

                Ideal ist ein dunkler, frostfreier Raum mit etwa 4 bis 8 °C, zum Beispiel ein Keller oder eine unbeheizte Kammer. Die Luft darf leicht feucht sein, die Knollen selbst müssen trocken bleiben.

                - **Dunkel** · Licht lässt Kartoffeln grün werden und keimen.
                - **Kühl** · Wärme über 10 °C fördert Keime, Kälte unter 4 °C macht die Knollen süßlich.
                - **Luftig** · Holzkisten, Körbe oder Jutesäcke lassen Feuchtigkeit entweichen. Geschlossene Plastiktüten sind ungeeignet.

                ## Vor dem Einlagern

                1. Nur unverletzte, trockene Knollen einlagern. Erde nicht abwaschen, nur grob abstreifen.
                2. Beschädigte Kartoffeln aussortieren und bald verbrauchen.
                3. Höchstens 30 bis 40 cm hoch schichten, damit die unteren Knollen nicht drücken und Luft bekommen.

                ## Abstand zu Äpfeln

                Äpfel und andere reifende Früchte geben Ethylen ab. Das Gas lässt Kartoffeln schneller keimen. Lagere beides getrennt, am besten in verschiedenen Räumen. Wie du daneben Wasser bevorratest, steht im Artikel [Trinkwasser sicher aufbewahren](/artikel/trinkwasser-sicher-aufbewahren).

                ## Regelmäßig kontrollieren

                Sieh alle zwei bis drei Wochen nach dem Vorrat. Entferne faulige Knollen sofort, weil sie die Nachbarn anstecken. Kurze Keime kannst du großzügig herausschneiden.

                > Grüne Stellen und Keime enthalten Solanin. Schneide sie großzügig weg. Stark grüne oder bitter schmeckende Kartoffeln gehören nicht mehr auf den Teller.

                ## Richtwerte auf einen Blick

                | Lagerort | Temperatur | Übliche Haltbarkeit |
                |---|---|---|
                | Kühler, dunkler Keller | 4 bis 8 °C | mehrere Monate |
                | Unbeheizte Speisekammer | 10 bis 15 °C | einige Wochen |
                | Küche bei Zimmertemperatur | um 20 °C | ein bis zwei Wochen |

                Die Werte sind Erfahrungswerte. Sorte, Erntezeitpunkt und Zustand der Knollen verändern die Haltbarkeit deutlich.
                MD,
        ]);

        Article::updateOrCreate(['slug' => 'trinkwasser-sicher-aufbewahren'], [
            'source_id' => $source->id,
            'title' => 'Trinkwasser sicher aufbewahren',
            'topic' => 'Wasser',
            'language' => 'de',
            'excerpt' => 'Wie viel Wasser ein Haushalt für einige Tage braucht und wie der Vorrat sauber und genießbar bleibt.',
            'is_featured' => true,
            'is_published' => true,
            'body' => <<<'MD'
                Ohne Wasser wird es schneller eng als ohne Essen. Ein kleiner Vorrat überbrückt eine Störung der Versorgung und kostet wenig Platz.

                ## Wie viel Wasser

                Als Faustwert gelten etwa zwei Liter Getränke pro Person und Tag. Für zehn Tage sind das rund 20 Liter je Person. Rechne zusätzlich Wasser zum Kochen und für die nötigste Hygiene ein, wenn du Platz hast.

                ## Geeignete Behälter

                - Gekauftes Mineralwasser in der ungeöffneten Originalflasche ist am einfachsten.
                - Für Leitungswasser eignen sich saubere, lebensmittelechte Kanister mit dichtem Verschluss.
                - Behälter, in denen vorher Reinigungsmittel oder Kraftstoff waren, sind tabu.

                ## Lagern und tauschen

                Lagere den Vorrat kühl und dunkel. Licht und Wärme fördern Algen und Keime. Beschrifte selbst gefüllte Kanister mit dem Fülldatum und tausche das Wasser regelmäßig aus. Gekauftes Wasser verbrauchst du am besten im Alltag und ersetzt es laufend. So wird nichts alt.

                ## Im Zweifel abkochen

                Riecht oder schmeckt gelagertes Leitungswasser auffällig, verwende es nicht zum Trinken. Bei Unsicherheit das Wasser sprudelnd aufkochen und abkühlen lassen. Trübes Wasser vorher durch ein sauberes Tuch filtern.

                Im selben kühlen Raum fühlen sich auch Vorräte wohl. Mehr dazu im Artikel [Kartoffeln richtig lagern](/artikel/kartoffeln-richtig-lagern).
                MD,
        ]);

        Article::updateOrCreate(['slug' => 'entwurf-notstrom-planen'], [
            'source_id' => $source->id,
            'title' => 'Entwurf: Notstrom planen',
            'topic' => 'Energie',
            'language' => 'de',
            'excerpt' => 'Unfertiger Entwurf. Nicht freigegeben.',
            'is_featured' => true,
            'is_published' => false,
            'body' => "## Notizen\n\nDieser Entwurf ist nicht freigegeben. Kennwort für den Negativtest: ".self::HIDDEN_SEARCH_WORD.'.',
        ]);
    }
}
