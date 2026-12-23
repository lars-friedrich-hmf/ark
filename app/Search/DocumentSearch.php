<?php

namespace App\Search;

use App\Documents\DocumentIndex;
use App\Http\Controllers\ArchiveOriginalController;
use App\Models\Article;
use App\Models\Source;
use Illuminate\Support\Str;
use Throwable;

/**
 * Searches the text of PDF documents: files inside an archive and documents attached to own articles.
 * A hit is one page and leads straight to that page.
 */
class DocumentSearch
{
    public const PREFIX = 'pdf:';

    public function __construct(private DocumentIndex $index) {}

    /**
     * @return array{total: int, items: list<SearchResult>}
     */
    public function search(Source $source, string $query, ?string $language, int $offset, int $limit): array
    {
        if ($source->pdf_text_pages === 0 || ($language !== null && $language !== $source->language)) {
            return ['total' => 0, 'items' => []];
        }

        $terms = SearchTerms::from($query);

        // Own sources: the same rule as everywhere. Without release there is no hit either.
        $articles = $source->isArchive() ? null
            : Article::query()->visibleToReaders()->where('source_id', $source->id)->get(['id', 'slug', 'title'])->keyBy('id');

        try {
            $found = $this->index->search($source->id, $terms, $offset, $limit, $articles?->keys()->all());
        } catch (Throwable $e) {
            // The index is an extra. Without it the search still answers from the sources themselves.
            report($e);

            return ['total' => 0, 'items' => []];
        }

        return ['total' => $found['total'], 'items' => array_map(function (object $hit) use ($source, $terms, $articles): SearchResult {
            $article = $articles?->get($hit->article_id);
            $url = $article !== null
                ? route('articles.document', ['slug' => $article->slug, 'number' => $hit->path])
                : ArchiveOriginalController::url($source, $hit->path);

            return new SearchResult(
                sourceId: $source->id,
                sourceTitle: $source->title,
                title: ($article !== null ? $article->title.' · ' : '').$hit->title.' · '.__('ark.search.pdf_page', ['page' => $hit->page]),
                excerpt: SearchTerms::mark(Str::limit(Str::squish($hit->excerpt), 300, ' …'), $terms),
                targetId: self::PREFIX.$hit->document_id.':'.$hit->page,
                // PDF viewers of browsers open the page named after the "#".
                url: $url.'#page='.$hit->page,
                language: $source->language,
                version: $source->version,
            );
        }, $found['items'])];
    }
}
