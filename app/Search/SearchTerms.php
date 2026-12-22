<?php

namespace App\Search;

use App\Models\Article;
use Illuminate\Support\HtmlString;

final class SearchTerms
{
    public const MAX_TERMS = 8;

    /**
     * @return list<string> lowercased, unique, limited
     */
    public static function from(string $query): array
    {
        $words = preg_split('/\s+/u', Article::normalize($query), -1, PREG_SPLIT_NO_EMPTY);

        return array_slice(array_values(array_unique($words)), 0, self::MAX_TERMS);
    }

    /**
     * Escapes the text, then wraps every occurrence of a term in <mark>.
     *
     * @param  list<string>  $terms
     */
    public static function mark(string $text, array $terms): HtmlString
    {
        $html = e($text);
        $pattern = collect($terms)
            ->sortByDesc(fn (string $term) => mb_strlen($term))
            ->map(fn (string $term) => preg_quote(e($term), '/'))
            ->implode('|');

        if ($pattern !== '') {
            $html = preg_replace('/('.$pattern.')/iu', '<mark>$1</mark>', $html) ?? $html;
        }

        return new HtmlString($html);
    }
}
