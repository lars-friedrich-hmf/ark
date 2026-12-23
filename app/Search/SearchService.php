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

        return $sources->map(fn (Source $source) => $this->both(
            $source,
            $query,
            $language,
            $single ? $page : 1,
            $single ? self::PER_PAGE : self::PREVIEW,
        ))->values();
    }

    /**
     * Entries of the source first, then pages of its PDF documents. Both lists are counted together,
     * so the pages of a result list run through from one into the other.
     */
    private function both(Source $source, string $query, ?string $language, int $page, int $perPage): SourceResults
    {
        $entries = $this->providerFor($source)->search($source, $query, $language, $page, $perPage);

        $offset = max(0, ($page - 1) * $perPage - $entries->total);
        $room = $perPage - count($entries->items);
        $pages = $this->documents->search($source, $query, $language, $offset, max(0, $room));

        return new SourceResults($source, $entries->total + $pages['total'], [...$entries->items, ...$pages['items']], $entries->unavailable);
    }

    /** The best hits of one source for one query. The caller has already authorised the source. */
    public function top(Source $source, string $query, int $count): SourceResults
    {
        return $this->both($source, $query, null, 1, $count);
    }

    private function providerFor(Source $source): SearchProvider
    {
        return $source->isArchive() ? $this->kiwix : $this->local;
    }
}
