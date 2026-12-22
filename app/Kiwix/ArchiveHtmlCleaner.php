<?php

namespace App\Kiwix;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Illuminate\Support\HtmlString;

/**
 * Archive HTML is foreign content. This class keeps a fixed allowlist of elements and
 * attributes and drops everything else: scripts, styles, forms, event handlers, classes.
 * Links inside the archive are rewritten to ARK routes, external links are labelled and
 * external images are removed, so reading an article never triggers a request to the internet.
 */
class ArchiveHtmlCleaner
{
    private const KEEP = [
        'p', 'br', 'hr', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'a', 'b', 'strong', 'i', 'em', 'u', 's', 'sub', 'sup', 'small', 'span', 'div', 'section',
        'blockquote', 'pre', 'code', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption',
        'figure', 'figcaption', 'img', 'abbr', 'cite', 'q', 'mark', 'time',
    ];

    /** Removed together with everything inside them. */
    private const DROP = [
        'script', 'style', 'link', 'meta', 'noscript', 'iframe', 'frame', 'object', 'embed', 'form',
        'input', 'button', 'select', 'textarea', 'svg', 'math', 'video', 'audio', 'source', 'track',
        'template', 'base', 'head', 'title', 'h1', 'map', 'area', 'canvas', 'dialog',
    ];

    private const ATTRIBUTES = [
        '*' => ['lang', 'dir', 'title'],
        'a' => ['href'],
        'img' => ['src', 'alt', 'width', 'height'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'ol' => ['start'],
        'time' => ['datetime'],
    ];

    private const HIDDEN_CLASSES = ['mw-editsection', 'Z3988', 'noprint', 'mw-empty-elt', 'navbox', 'catlinks'];

    /** Classes of the archive that are translated into ARK's own styling hooks. All others are dropped. */
    private const CLASS_MARKERS = ['zim-footer' => 'source-note', 'references' => 'references'];

    /** Prefix for all ids from the archive, so they cannot collide with ids of the ARK page. */
    public const ID_PREFIX = 'z-';

    /**
     * @param  callable(string): string  $urlFor  turns a path inside the archive into an ARK URL
     * @return array{title: string, html: HtmlString, infobox: ?HtmlString, toc: list<array{id: string, title: string}>}
     */
    public function clean(string $html, string $currentPath, callable $urlFor): array
    {
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR | LIBXML_COMPACT, 'UTF-8');

        $title = trim($document->querySelector('h1')?->textContent ?? '')
            ?: trim($document->querySelector('title')?->textContent ?? '');

        $root = $document->querySelector('#mw-content-text') ?? $document->body;

        if ($root === null) {
            return ['title' => $title, 'html' => new HtmlString(''), 'infobox' => null, 'toc' => []];
        }

        // A fact sheet ("infobox") is lifted out of the text and shown beside it.
        $infobox = null;
        $box = $root->querySelector('table.infobox');
        if ($box !== null) {
            $holder = $document->createElement('div');
            $box->parentNode->replaceChild($holder, $box);
            $holder->appendChild($box);
            $this->cleanChildren($holder, $currentPath, $urlFor);
            $this->pruneTables($holder);
            $this->dropEmptyHeadings($holder);
            $holder->remove();
            $infobox = trim($holder->textContent) !== '' ? new HtmlString($holder->innerHTML) : null;
        }

        $this->cleanChildren($root, $currentPath, $urlFor);
        $this->pruneTables($root);

        foreach (iterator_to_array($root->querySelectorAll('figure')) as $figure) {
            if ($figure->querySelector('img') === null) {
                $figure->remove();
            }
        }

        $toc = [];
        $used = [];
        foreach ($root->querySelectorAll('h2') as $index => $heading) {
            $text = trim($heading->textContent);
            if ($text === '') {
                continue;
            }
            $id = $heading->getAttribute('id') ?: self::ID_PREFIX.'abschnitt-'.($index + 1);
            if (in_array($id, $used, true)) {
                $id .= '-'.($index + 1);
            }
            $heading->setAttribute('id', $id);
            $used[] = $id;
            $toc[] = ['id' => $id, 'title' => $text];
        }

        foreach (iterator_to_array($root->querySelectorAll('table')) as $table) {
            if ($table->parentElement?->closest('table') !== null) {
                continue; // nested tables stay inside their cell
            }
            $wrapper = $document->createElement('div');
            $wrapper->setAttribute('class', 'table-scroll');
            $wrapper->setAttribute('tabindex', '0');
            $table->parentNode->replaceChild($wrapper, $table);
            $wrapper->appendChild($table);
        }

        return ['title' => $title, 'html' => new HtmlString($root->innerHTML), 'infobox' => $infobox, 'toc' => $toc];
    }

    private function cleanChildren(Node $parent, string $currentPath, callable $urlFor): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $node instanceof Element) {
                $node->parentNode->removeChild($node); // comments, processing instructions, CDATA

                continue;
            }

            $name = strtolower($node->localName);

            if (in_array($name, self::DROP, true) || $this->isHidden($node)) {
                $node->remove();

                continue;
            }

            $this->cleanChildren($node, $currentPath, $urlFor);

            if (! in_array($name, self::KEEP, true) || $node->namespaceURI !== 'http://www.w3.org/1999/xhtml') {
                $this->unwrap($node);

                continue;
            }

            $keep = $this->cleanAttributes($node, $name);

            if ($keep && $name === 'a') {
                $keep = $this->rewriteLink($node, $currentPath, $urlFor);
            } elseif ($keep && $name === 'img') {
                $keep = $this->rewriteImage($node, $currentPath, $urlFor);
                if (! $keep) {
                    $node->remove();

                    continue;
                }
            }

            if (! $keep) {
                $this->unwrap($node);
            }
        }
    }

    /**
     * Some tables only make sense with the archive's own colours and positioning, for example a
     * miniature periodic table made of empty coloured cells. Without that styling they are noise.
     */
    private function pruneTables(Element $root): void
    {
        foreach (array_reverse(iterator_to_array($root->querySelectorAll('table'))) as $table) {
            $cells = iterator_to_array($table->querySelectorAll('td, th'));
            $filled = count(array_filter($cells, fn (Element $cell) => $this->hasContent($cell)));

            if ($filled === 0 || (count($cells) >= 8 && $filled / count($cells) < 0.3)) {
                $row = $table->parentElement?->closest('tr');
                $table->remove();

                // What is left in the surrounding row is usually just the caption of the removed table.
                if ($row !== null && mb_strlen(trim($row->textContent)) < 40) {
                    $row->remove();
                }
            }
        }

        foreach (array_reverse(iterator_to_array($root->querySelectorAll('tr'))) as $row) {
            if (! $this->hasContent($row)) {
                $row->remove();
            }
        }
    }

    /** A heading row directly followed by the next heading row, or by nothing, has lost its content. */
    private function dropEmptyHeadings(Element $root): void
    {
        $isHeading = fn (?Element $row) => $row !== null
            && $row->querySelector('td') === null
            && $row->querySelectorAll('th')->length === 1;

        foreach (iterator_to_array($root->querySelectorAll('tr')) as $row) {
            if ($row->parentElement?->closest('table')?->parentElement?->closest('table') !== null) {
                continue; // only rows of the fact sheet itself
            }
            $next = $row->nextElementSibling;
            if ($isHeading($row) && ($next === null || $isHeading($next)) && mb_strlen(trim($row->textContent)) < 30) {
                $row->remove();
            }
        }
    }

    private function hasContent(Element $element): bool
    {
        return trim(str_replace("\u{00A0}", ' ', $element->textContent)) !== '' || $element->querySelector('img') !== null;
    }

    private function isHidden(Element $node): bool
    {
        $style = strtolower(str_replace(' ', '', (string) $node->getAttribute('style')));
        if (str_contains($style, 'display:none') || str_contains($style, 'position:absolute')) {
            return true;
        }

        $classes = preg_split('/\s+/', (string) $node->getAttribute('class'), -1, PREG_SPLIT_NO_EMPTY);

        return array_intersect($classes, self::HIDDEN_CLASSES) !== [];
    }

    private function cleanAttributes(Element $node, string $name): bool
    {
        $allowed = array_merge(self::ATTRIBUTES['*'], self::ATTRIBUTES[$name] ?? []);
        $id = $node->getAttribute('id');
        $markers = array_values(array_intersect_key(
            self::CLASS_MARKERS,
            array_flip(preg_split('/\s+/', (string) $node->getAttribute('class'), -1, PREG_SPLIT_NO_EMPTY)),
        ));

        foreach (iterator_to_array($node->attributes) as $attribute) {
            if (! in_array(strtolower($attribute->name), $allowed, true)) {
                $node->removeAttribute($attribute->name);
            }
        }

        if ($id !== null && preg_match('/^[\p{L}\p{N}_.:-]{1,200}$/u', $id)) {
            $node->setAttribute('id', self::ID_PREFIX.$id);
        }

        if ($markers !== []) {
            $node->setAttribute('class', implode(' ', $markers));
        }

        return true;
    }

    private function rewriteLink(Element $link, string $currentPath, callable $urlFor): bool
    {
        $href = trim((string) $link->getAttribute('href'));

        if ($href === '') {
            return false;
        }

        if (str_starts_with($href, '#')) {
            $link->setAttribute('href', '#'.self::ID_PREFIX.substr($href, 1));

            return true;
        }

        if (preg_match('#^https?://#i', $href)) {
            $link->setAttribute('class', 'external-link');
            $link->setAttribute('rel', 'external noopener noreferrer');
            $label = $link->ownerDocument->createElement('span');
            $label->setAttribute('class', 'sr-only');
            $label->textContent = ' ('.__('ark.article.external_link').')';
            $link->appendChild($label);

            return true;
        }

        // Any other scheme (javascript:, data:, mailto:, protocol-relative) loses its link.
        if (preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $href)) {
            return false;
        }

        [$path, $fragment] = array_pad(explode('#', $href, 2), 2, null);
        $resolved = $this->resolve($currentPath, explode('?', $path)[0]);

        if ($resolved === null) {
            return false;
        }

        $link->setAttribute('href', $urlFor($resolved).($fragment !== null && $fragment !== '' ? '#'.self::ID_PREFIX.$fragment : ''));

        return true;
    }

    private function rewriteImage(Element $image, string $currentPath, callable $urlFor): bool
    {
        $src = trim((string) $image->getAttribute('src'));

        // Placeholders, inline data and anything from another host are never shown or loaded.
        if ($src === '' || preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $src)) {
            return false;
        }

        $resolved = $this->resolve($currentPath, explode('?', explode('#', $src)[0])[0]);

        if ($resolved === null) {
            return false;
        }

        $image->setAttribute('src', $urlFor($resolved));
        $image->setAttribute('loading', 'lazy');
        $image->setAttribute('decoding', 'async');
        if (! $image->hasAttribute('alt')) {
            $image->setAttribute('alt', '');
        }

        return true;
    }

    /**
     * Resolves a relative reference against the path of the current entry.
     * Returns null when it would leave the archive.
     */
    private function resolve(string $currentPath, string $reference): ?string
    {
        $segments = explode('/', $currentPath);
        array_pop($segments);

        foreach (explode('/', rawurldecode($reference)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                if ($segments === []) {
                    return null;
                }
                array_pop($segments);

                continue;
            }
            $segments[] = $segment;
        }

        return $segments === [] ? null : implode('/', $segments);
    }

    private function unwrap(Element $node): void
    {
        $parent = $node->parentNode;
        while ($node->firstChild !== null) {
            $parent->insertBefore($node->firstChild, $node);
        }
        $parent->removeChild($node);
    }
}
