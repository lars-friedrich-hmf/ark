<?php

namespace App\Search;

use App\Models\Source;

/** What one source contributed to a search. */
final readonly class SourceResults
{
    /**
     * @param  list<SearchResult>  $items
     */
    public function __construct(
        public Source $source,
        public int $total,
        public array $items,
        public bool $unavailable = false,
    ) {}
}
