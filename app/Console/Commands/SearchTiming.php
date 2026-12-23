<?php

namespace App\Console\Commands;

use App\Models\Source;
use App\Search\DocumentSearch;
use App\Search\KiwixSearch;
use App\Search\LocalArticleSearch;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ark:search-timing {query : Suchtext}')]
#[Description('Misst, wie lange jede Quelle für eine Suche braucht')]
class SearchTiming extends Command
{
    public function handle(KiwixSearch $kiwix, LocalArticleSearch $local, DocumentSearch $documents): int
    {
        $query = (string) $this->argument('query');
        $rows = [];
        $sum = [0.0, 0.0];

        foreach (Source::query()->visibleToReaders()->orderBy('title')->get() as $source) {
            $start = microtime(true);
            $entries = ($source->isArchive() ? $kiwix : $local)->search($source, $query, null, 1, 5);
            $middle = microtime(true);
            $pages = $documents->search($source, $query, null, 0, 5);
            $end = microtime(true);

            $sum[0] += $middle - $start;
            $sum[1] += $end - $middle;
            $rows[] = [$source->title, $entries->unavailable ? 'nicht erreichbar' : $entries->total, sprintf('%.2f s', $middle - $start), $pages['total'], sprintf('%.2f s', $end - $middle), $end - $start];
        }

        // The slowest sources first: they are the ones worth looking at.
        usort($rows, fn (array $a, array $b) => $b[5] <=> $a[5]);

        $this->table(['Quelle', 'Einträge', 'Dauer', 'PDF-Seiten', 'Dauer'], array_map(fn (array $row) => array_slice($row, 0, 5), array_slice($rows, 0, 15)));
        $this->info(sprintf('%d Quellen. Einträge zusammen %.1f s, PDF-Seiten zusammen %.1f s.', count($rows), $sum[0], $sum[1]));

        return self::SUCCESS;
    }
}
