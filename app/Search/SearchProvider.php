<?php

namespace App\Search;

use App\Models\Source;

interface SearchProvider
{
    /**
     * Searches one source that the caller has already authorised for readers.
     */
    public function search(Source $source, string $query, ?string $language, int $page, int $perPage): SourceResults;
}
