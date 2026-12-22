<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Turns an article's Markdown into safe HTML for the reading view.
 * Raw HTML in the source is stripped, unsafe link schemes are removed.
 */
class ArticleRenderer
{
    /**
     * @return array{html: HtmlString, toc: list<array{id: string, title: string}>}
     */
    public function render(string $markdown): array
    {
        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);

        $toc = [];
        $used = [];

        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/su', function (array $match) use (&$toc, &$used): string {
            $title = html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $base = Str::slug($title, language: 'de') ?: 'abschnitt';
            $id = $base;
            for ($i = 2; in_array($id, $used, true); $i++) {
                $id = $base.'-'.$i;
            }
            $used[] = $id;
            $toc[] = ['id' => $id, 'title' => $title];

            return '<h2 id="'.e($id).'">'.$match[1].'</h2>';
        }, $html) ?? $html;

        // Wide tables scroll on their own instead of widening the page.
        $html = preg_replace('/<table>(.*?)<\/table>/su', '<div class="table-scroll" tabindex="0"><table>$1</table></div>', $html) ?? $html;

        // External links are labelled and never opened or fetched automatically.
        $html = preg_replace_callback('/<a href="(https?:\/\/[^"]*)"([^>]*)>(.*?)<\/a>/su', function (array $match): string {
            return '<a href="'.$match[1].'"'.$match[2].' class="external-link" rel="external noopener noreferrer">'
                .$match[3].'<span class="sr-only"> ('.e(__('ark.article.external_link')).')</span></a>';
        }, $html) ?? $html;

        // Images load lazily and only from this installation.
        $html = preg_replace_callback('/<img src="([^"]*)"([^>]*)>/u', function (array $match): string {
            if (! str_starts_with($match[1], '/') || str_starts_with($match[1], '//')) {
                return '';
            }

            return '<img src="'.$match[1].'"'.rtrim($match[2], ' /').' loading="lazy" decoding="async">';
        }, $html) ?? $html;

        return ['html' => new HtmlString($html), 'toc' => $toc];
    }
}
