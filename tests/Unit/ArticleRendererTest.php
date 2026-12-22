<?php

namespace Tests\Unit;

use App\Support\ArticleRenderer;
use Tests\TestCase;

class ArticleRendererTest extends TestCase
{
    public function test_raw_html_and_scripts_are_removed(): void
    {
        $html = (string) (new ArticleRenderer)->render("Text <script>alert(1)</script> <b onclick=\"x()\">fett</b>\n\n[klick](javascript:alert(1))")['html'];

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_headings_get_unique_ids_and_a_table_of_contents(): void
    {
        $result = (new ArticleRenderer)->render("## Übersicht\n\nA\n\n## Übersicht\n\nB");

        $this->assertSame(['uebersicht', 'uebersicht-2'], array_column($result['toc'], 'id'));
        $this->assertStringContainsString('<h2 id="uebersicht-2">', (string) $result['html']);
    }

    public function test_external_links_are_labelled_and_external_images_dropped(): void
    {
        $html = (string) (new ArticleRenderer)->render('[Seite](https://example.org/a) ![x](https://example.org/b.png) ![y](//example.org/c.png) ![z](/samples/z.svg)')['html'];

        $this->assertStringContainsString('class="external-link"', $html);
        $this->assertStringContainsString('externer Link', $html);
        $this->assertStringNotContainsString('b.png', $html);
        $this->assertStringNotContainsString('c.png', $html);
        $this->assertStringContainsString('src="/samples/z.svg"', $html);
    }

    public function test_tables_are_wrapped_for_horizontal_scrolling(): void
    {
        $html = (string) (new ArticleRenderer)->render("| A | B |\n|---|---|\n| 1 | 2 |")['html'];

        $this->assertStringContainsString('<div class="table-scroll" tabindex="0"><table>', $html);
    }
}
