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

    public function __construct(private LocalArticleSearch $local, private KiwixSearch $kiwix) {}

    /**
     * @param  Collection<int, Source>  $sources  already limited to sources visible to readers
     * @return Collection<int, SourceResults>
     */
    public function search(Collection $sources, string $query, ?string $language, int $page): Collection
    {
        $single = $sources->count() === 1;

        return $sources->map(fn (Source $source) => $this->providerFor($source)->search(
            $source,
            $query,
            $language,
            $single ? $page : 1,
            $single ? self::PER_PAGE : self::PREVIEW,
        ))->values();
    }

    /** The best hits of one source for one query. The caller has already authorised the source. */
    public function top(Source $source, string $query, int $count): SourceResults
    {
        return $this->providerFor($source)->search($source, $query, null, 1, $count);
    }

    private function providerFor(Source $source): SearchProvider
    {
        return $source->isArchive() ? $this->kiwix : $this->local;
    }
}
