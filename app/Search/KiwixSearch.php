<?php

namespace App\Search;

use App\Kiwix\KiwixClient;
use App\Kiwix\KiwixUnavailable;
use App\Models\Source;
use Illuminate\Support\Str;

/**
 * Searches one archive through Kiwix. ZIM content is never copied into ARK's database.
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
