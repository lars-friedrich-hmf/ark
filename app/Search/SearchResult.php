<?php

namespace App\Search;

use Illuminate\Support\HtmlString;

final readonly class SearchResult
{
    public function __construct(
        public int $sourceId,
        public string $sourceTitle,
        public string $title,
        public HtmlString $excerpt,
        public string $targetId,
        public string $url,
        public string $language,
        public ?string $version,
    ) {}
}
