<?php

namespace Tests\Unit;

use App\Kiwix\ArchiveHtmlCleaner;
use Tests\TestCase;

class ArchiveHtmlCleanerTest extends TestCase
{
    private function cleaned(string $path = 'Kompost'): array
    {
        return (new ArchiveHtmlCleaner)->clean(
            file_get_contents(base_path('tests/Fixtures/kiwix/article.html')),
            $path,
            fn (string $target) => '/quelle/garten/'.$target,
        );
    }

    public function test_it_extracts_title_content_and_table_of_contents(): void
    {
        $result = $this->cleaned();

        $this->assertSame('Kompost', $result['title']);
        $this->assertSame([['id' => 'z-Aufbau', 'title' => 'Aufbau'], ['id' => 'z-Pflege', 'title' => 'Pflege']], $result['toc']);
        $this->assertStringContainsString('<b>Kompost</b> verwandelt', (string) $result['html']);
        $this->assertStringContainsString('<div class="source-note">Dieser Artikel wurde von', (string) $result['html']);
        $this->assertStringContainsString('Lizenz CC BY-SA', (string) $result['html']);
    }

    public function test_active_and_foreign_content_is_removed(): void
    {
        $html = (string) $this->cleaned()['html'];

        foreach (['<script', '<style', '<link', '<iframe', '<form', '<input', '<button', '<svg', '<math', '<h1',
            'onclick', 'onerror', 'style=', 'class="intro"', 'class="wikitable"', 'bgcolor', 'srcset', 'alert(',
            'javascript:', 'tracker.example', 'evil.example', 'cdn.example', 'data:image', 'Bearbeiten', 'versteckt'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $html, "Found [$forbidden]");
        }

        // The text of a neutralised link stays readable.
        $this->assertStringContainsString('Skriptlink', $html);
        $this->assertStringContainsString('protokollrelativ', $html);
    }

    public function test_internal_links_stay_in_ark_and_anchors_keep_working(): void
    {
        $html = (string) $this->cleaned()['html'];

        $this->assertStringContainsString('href="/quelle/garten/Gemüsebeet/Anlage#z-Boden"', $html);
        $this->assertStringContainsString('href="#z-cite_note-1"', $html);
        $this->assertStringContainsString('<li id="z-cite_note-1">', $html);
        $this->assertStringContainsString('<p id="z-mwAA">', $html);
    }

    public function test_links_cannot_leave_the_archive(): void
    {
        $html = (string) $this->cleaned()['html'];

        // "../Start" from a top-level entry would point above the archive: the link is dropped, the text stays.
        $this->assertStringNotContainsString('href="/quelle/garten/Start"', $html);
        $this->assertStringContainsString('Start', $html);

        $nested = (string) $this->cleaned('Garten/Kompost')['html'];
        $this->assertStringContainsString('href="/quelle/garten/Start"', $nested);
        $this->assertStringContainsString('src="/quelle/garten/Garten/_assets_/abc/Haufen.jpg"', $nested);
    }

    public function test_external_links_are_labelled_and_never_loaded(): void
    {
        $html = (string) $this->cleaned()['html'];

        $this->assertStringContainsString('<a href="https://example.org/kompost" class="external-link" rel="external noopener noreferrer">', $html);
        $this->assertStringContainsString('externer Link', $html);
    }

    public function test_images_come_only_from_the_archive(): void
    {
        $html = (string) $this->cleaned()['html'];

        $this->assertSame(1, substr_count($html, '<img'));
        $this->assertStringContainsString('src="/quelle/garten/_assets_/abc/Haufen.jpg"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('Ein Komposthaufen', $html);
        // A figure whose picture was a placeholder disappears together with its caption.
        $this->assertStringNotContainsString('Platzhalter ohne Bild', $html);
    }

    public function test_tables_are_wrapped_for_horizontal_scrolling(): void
    {
        $html = (string) $this->cleaned()['html'];

        $this->assertStringContainsString('<div class="table-scroll" tabindex="0"><table>', $html);
        $this->assertSame(1, substr_count($html, 'table-scroll'));
        $this->assertStringContainsString('<th scope="col">Material</th>', $html);
        $this->assertStringContainsString('<td colspan="1">Laub</td>', $html);
    }

    public function test_broken_html_does_not_break_the_page(): void
    {
        $result = (new ArchiveHtmlCleaner)->clean('<p>offen <b>fett <script>x</p><<<', 'A', fn ($t) => '/'.$t);

        $this->assertStringNotContainsString('<script', (string) $result['html']);
        $this->assertStringContainsString('offen', (string) $result['html']);

        $this->assertSame('', (string) (new ArchiveHtmlCleaner)->clean('', 'A', fn ($t) => '/'.$t)['html']);
    }

    public function test_the_infobox_is_lifted_out_of_the_text_and_decorative_tables_are_dropped(): void
    {
        $result = $this->cleaned();
        $html = (string) $result['html'];
        $box = (string) $result['infobox'];

        $this->assertStringNotContainsString('Steckbrief', $html);
        $this->assertStringNotContainsString('Reifezeit', $html);

        // The heading above the removed decorative table would stand alone, so it goes as well.
        $this->assertStringNotContainsString('Steckbrief', $box);
        $this->assertStringContainsString('<th colspan="2">Eckdaten</th>', $box);
        $this->assertStringContainsString('Reifezeit', $box);
        $this->assertStringContainsString('href="/quelle/garten/Humus"', $box);
        // A real nested table survives, without a scroll wrapper of its own.
        $this->assertStringContainsString('<th>Schicht</th>', $box);
        $this->assertStringNotContainsString('table-scroll', $box);
        // The table of empty coloured cells, its caption and absolutely positioned overlays are gone.
        $this->assertStringNotContainsString('Element', $box);
        $this->assertStringNotContainsString('Ziertabelle', $box);
        $this->assertStringNotContainsString('Überlagert', $box);
        $this->assertStringNotContainsString('style=', $box);
    }

    public function test_category_lists_are_removed_and_references_keep_a_styling_hook(): void
    {
        $html = (string) $this->cleaned()['html'];

        $this->assertStringNotContainsString('Kategorien', $html);
        $this->assertStringContainsString('<ol class="references">', $html);
    }

    public function test_an_article_without_infobox_reports_none(): void
    {
        $this->assertNull((new ArchiveHtmlCleaner)->clean('<p>Nur Text</p>', 'A', fn ($t) => '/'.$t)['infobox']);
    }
}
