<?php

namespace App\Search;

use App\Models\Article;
use App\Models\Source;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Searches ARK's own articles. Authorisation happens in the query itself,
 * so unpublished entries never reach result lists or hit counts.
 */
class LocalArticleSearch implements SearchProvider
{
    public function search(Source $source, string $query, ?string $language, int $page, int $perPage): SourceResults
    {
        $terms = SearchTerms::from($query);

        if ($terms === []) {
            return new SourceResults($source, 0, []);
        }

        $builder = Article::query()->visibleToReaders()->where('source_id', $source->id);

        foreach ($terms as $term) {
            $builder->where('search_text', 'like', '%'.$this->escapeLike($term).'%');
        }

        $builder->when($language, fn ($q) => $q->where('language', $language));

        $total = (clone $builder)->count();

        // Title matches first, then alphabetical for a stable order.
        $articles = $builder
            ->orderByRaw('case when lower(title) like ? then 0 else 1 end', ['%'.$this->escapeLike($terms[0]).'%'])
            ->orderBy('title')
            ->forPage($page, $perPage)
            ->get();

        return new SourceResults($source, $total, $articles->map(fn (Article $article) => new SearchResult(
            sourceId: $source->id,
            sourceTitle: $source->title,
            title: $article->title,
            excerpt: $this->excerpt($article, $terms),
            targetId: $article->slug,
            url: route('articles.show', $article->slug),
            language: $article->language,
            version: $source->version,
        ))->all());
    }

    /**
     * @param  list<string>  $terms
     */
    private function excerpt(Article $article, array $terms): HtmlString
    {
        $text = Str::squish($article->excerpt.' '.Article::plainText($article->body));
        $lower = mb_strtolower($text);

        $position = null;
        foreach ($terms as $term) {
            $found = mb_strpos($lower, $term);
            if ($found !== false && ($position === null || $found < $position)) {
                $position = $found;
            }
        }

        $start = max(0, ($position ?? 0) - 60);
        $snippet = mb_substr($text, $start, 220);
        $cutEnd = $start + 220 < mb_strlen($text);

        // Do not start or end in the middle of a word.
        if ($start > 0 && ($space = mb_strpos($snippet, ' ')) !== false && $space < 40) {
            $snippet = mb_substr($snippet, $space + 1);
        }
        if ($cutEnd && ($space = mb_strrpos($snippet, ' ')) !== false && $space > 150) {
            $snippet = mb_substr($snippet, 0, $space);
        }

        return SearchTerms::mark(($start > 0 ? '… ' : '').$snippet.($cutEnd ? ' …' : ''), $terms);
    }

    private function escapeLike(string $term): string
    {
        return addcslashes($term, '\\%_');
    }
}
