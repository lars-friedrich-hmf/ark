<?php

namespace App\Search;

use App\Models\Source;
use Illuminate\Support\Collection;

/**
 * Runs a search over every source a reader may see and keeps the results per source.
 * There is deliberately no merged ranking: the sources rank in incomparable ways.
 */
class SearchService
{
    /** Hits shown per source while several sources are listed together. */
    public const PREVIEW = 5;

    /** Hits per page once a single source is selected. */
    public const PER_PAGE = 20;

    public function __construct(private LocalArticleSearch $local, private KiwixSearch $kiwix, private DocumentSearch $documents) {}

    /**
     * @param  Collection<int, Source>  $sources  already limited to sources visible to readers
     * @return Collection<int, SourceResults>
     */
    public function search(Collection $sources, string $query, ?string $language, int $page): Collection
    {
        $single = $sources->count() === 1;

        return collect($this->many($sources, $sources->mapWithKeys(fn (Source $source) => [$source->id => $query])->all(), $language, $single ? $page : 1, $single ? self::PER_PAGE : self::PREVIEW));
    }

    /**
     * The best hits of several sources, each for a query of its own. The caller has already authorised the sources.
     *
     * @param  Collection<int, Source>  $sources
     * @param  array<int, string>  $queries  by source id
     * @return array<int, SourceResults> by source id
     */
    public function top(Collection $sources, array $queries, int $count): array
    {
        return collect($this->many($sources, $queries, null, 1, $count))->keyBy(fn (SourceResults $results) => $results->source->id)->all();
    }

    /**
     * Archives are asked side by side: on a slow disk that is what the time goes into.
     *
     * @param  Collection<int, Source>  $sources
     * @param  array<int, string>  $queries  by source id
     * @return list<SourceResults> in the order of the sources
     */
    private function many(Collection $sources, array $queries, ?string $language, int $page, int $perPage): array
    {
        $archives = $this->kiwix->searchMany($sources->filter(fn (Source $source) => $source->isArchive()), $queries, $language, $page, $perPage);

        return $sources->map(function (Source $source) use ($archives, $queries, $language, $page, $perPage): SourceResults {
            $query = $queries[$source->id] ?? '';
            $entries = $archives[$source->id] ?? $this->local->search($source, $query, $language, $page, $perPage);

            return $this->both($entries, $query, $language, $page, $perPage);
        })->values()->all();
    }

    /**
     * Entries of the source first, then pages of its PDF documents. Both lists are counted together,
     * so the pages of a result list run through from one into the other.
     */
    private function both(SourceResults $entries, string $query, ?string $language, int $page, int $perPage): SourceResults
    {
        $source = $entries->source;
        $offset = max(0, ($page - 1) * $perPage - $entries->total);
        $room = $perPage - count($entries->items);
        $pages = $this->documents->search($source, $query, $language, $offset, max(0, $room));

        return new SourceResults($source, $entries->total + $pages['total'], [...$entries->items, ...$pages['items']], $entries->unavailable);
    }
}
