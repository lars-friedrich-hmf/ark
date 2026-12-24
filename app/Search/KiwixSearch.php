<?php

namespace App\Search;

use App\Kiwix\KiwixClient;
use App\Kiwix\KiwixUnavailable;
use App\Models\Source;
use Illuminate\Support\Str;

/**
 * Searches archives through Kiwix. ZIM content is never copied into ARK's database.
 * If Kiwix does not answer in time the source is reported as unavailable and the
 * other sources are still searched.
 */
class KiwixSearch implements SearchProvider
{
    public function __construct(private KiwixClient $kiwix) {}

    public function search(Source $source, string $query, ?string $language, int $page, int $perPage): SourceResults
    {
        $terms = SearchTerms::from($query);

        if ($terms === [] || ($language !== null && $language !== $source->language)) {
            return new SourceResults($source, 0, []);
        }

        try {
            $found = $this->kiwix->search((string) $source->book, implode(' ', $terms), ($page - 1) * $perPage, $perPage);
        } catch (KiwixUnavailable) {
            return new SourceResults($source, 0, [], unavailable: true);
        }

        return $this->results($source, $found, $terms);
    }

    /**
     * The same for several archives side by side, each with a query of its own.
     *
     * @param  iterable<Source>  $sources
     * @param  array<int, string>  $queries  by source id
     * @return array<int, SourceResults> by source id
     */
    public function searchMany(iterable $sources, array $queries, ?string $language, int $page, int $perPage): array
    {
        $results = $searches = $terms = $asked = [];

        foreach ($sources as $source) {
            $terms[$source->id] = SearchTerms::from($queries[$source->id] ?? '');

            if ($terms[$source->id] === [] || ($language !== null && $language !== $source->language)) {
                $results[$source->id] = new SourceResults($source, 0, []);
            } else {
                $asked[$source->id] = $source;
                $searches[$source->id] = ['book' => (string) $source->book, 'pattern' => implode(' ', $terms[$source->id])];
            }
        }

        foreach ($this->kiwix->searchMany($searches, ($page - 1) * $perPage, $perPage) as $id => $found) {
            $results[$id] = $found === null
                ? new SourceResults($asked[$id], 0, [], unavailable: true)
                : $this->results($asked[$id], $found, $terms[$id]);
        }

        return $results;
    }

    /**
     * @param  array{total: int, items: list<array{title: string, path: string, excerpt: string}>}  $found
     * @param  list<string>  $terms
     */
    private function results(Source $source, array $found, array $terms): SourceResults
    {
        return new SourceResults($source, $found['total'], array_map(fn (array $item) => new SearchResult(
            sourceId: $source->id,
            sourceTitle: $source->title,
            title: $item['title'],
            excerpt: SearchTerms::mark(Str::limit(Str::squish($item['excerpt']), 260, ' …'), $terms),
            targetId: $item['path'],
            url: route('archive.show', ['source' => $source->slug, 'path' => $item['path']]),
            language: $source->language,
            version: $source->version,
        ), $found['items']));
    }
}
