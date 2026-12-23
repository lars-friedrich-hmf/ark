<?php

namespace Tests\Feature;

use App\Kiwix\SyncCatalog;
use App\Models\Source;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ArchiveOriginalTest extends TestCase
{
    use RefreshDatabase;

    private const BOOK = 'beispiel-handbuch_de_2026-08';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $base = 'http://kiwix.test/content/'.self::BOOK;

        Http::fake(fn (Request $request) => match (strtok($request->url(), '?')) {
            $base.'/' => Http::response('', 302, ['Location' => $base.'/ordner/']),
            $base.'/ordner/' => Http::response('<html><script>start()</script><a href="buch.pdf">Buch</a></html>', 200, ['Content-Type' => 'text/html; charset=utf-8']),
            $base.'/ordner/buch.pdf' => $request->hasHeader('Range')
                ? Http::response('PDF-', 206, ['Content-Type' => 'application/pdf', 'Content-Range' => 'bytes 0-3/12', 'Accept-Ranges' => 'bytes'])
                : Http::response('PDF-TESTDATEN', 200, ['Content-Type' => 'application/pdf', 'Accept-Ranges' => 'bytes']),
            $base.'/app.js' => Http::response('start = () => 1', 200, ['Content-Type' => 'application/javascript']),
            $base.'/stil.css' => Http::response('body{}', 200, ['Content-Type' => 'application/octet-stream']),
            $base.'/daten.bin' => Http::response('x', 200, ['Content-Type' => 'application/octet-stream']),
            'http://kiwix.test/catalog/v2/entries' => Http::response($this->catalog()),
            default => Http::response('', 404),
        });
    }

    private function archive(bool $published = true): Source
    {
        return Source::factory()->archive(self::BOOK)->create([
            'slug' => 'handbuch', 'title' => 'Beispielhandbuch', 'is_published' => $published, 'display' => Source::DISPLAY_ORIGINAL,
        ]);
    }

    private function catalog(): string
    {
        $entry = fn (string $name, string $category) => '<entry><title>'.$name.'</title><name>'.$name.'</name><category>'.$category.'</category><language>deu</language>'
            .'<dc:issued>2026-08-01T00:00:00Z</dc:issued><link type="text/html" href="/content/'.$name.'_2026-08" /></entry>';

        return '<?xml version="1.0"?><feed xmlns="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/terms/">'
            .$entry('beispielwiki_de_garten', 'wikipedia').$entry('beispiel-handbuch_de', 'other').'</feed>';
    }

    /** The web server received the request on the port of the second address. */
    private function throughArchiveAddress(): static
    {
        return $this->withServerVariables(['SERVER_PORT' => 8082]);
    }

    /** A request exactly as written. The test helpers would remove a trailing slash. */
    private function verbatim(string $uri, array $server = []): TestResponse
    {
        return TestResponse::fromBaseResponse($this->app->handle(HttpRequest::create($uri, 'GET', server: $server)));
    }

    public function test_an_archive_in_original_view_is_shown_in_a_frame_with_arks_navigation(): void
    {
        $this->archive();

        $this->verbatim('/quelle/handbuch/ordner/')
            ->assertOk()
            ->assertSee('Beispielhandbuch')
            ->assertSee('Bibliothek')
            ->assertSee('<iframe src="/original/handbuch/ordner/"', false)
            ->assertSee('sandbox="allow-scripts allow-forms allow-modals allow-popups allow-downloads"', false)
            ->assertDontSee('start()', false);
    }

    public function test_with_a_second_address_the_frame_points_there(): void
    {
        config(['ark.archive_url' => 'http://ark.test:8182']);
        $this->archive();

        $this->get('/quelle/handbuch/app.js')
            ->assertOk()
            ->assertSee('<iframe src="http://ark.test:8182/original/handbuch/app.js"', false)
            ->assertDontSee('sandbox=', false);
    }

    public function test_on_arks_own_address_archive_pages_run_without_an_origin(): void
    {
        $this->archive();

        $response = $this->verbatim('/original/handbuch/ordner/')->assertOk();

        $this->assertSame('<html><script>start()</script><a href="buch.pdf">Buch</a></html>', $response->streamedContent());
        $policy = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('sandbox allow-scripts', $policy);
        $this->assertStringNotContainsString('allow-same-origin', $policy);
        $this->assertStringNotContainsString('allow-top-navigation', $policy);
        $this->assertStringContainsString("default-src 'self' data: blob:", $policy);
        $this->assertStringNotContainsString('http://*', $policy);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_only_the_second_address_gives_archive_pages_an_origin_of_their_own(): void
    {
        $this->archive();

        $policy = $this->verbatim('/original/handbuch/ordner/', ['SERVER_PORT' => 8082])->assertOk()->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('allow-same-origin', $policy);
        $this->assertStringNotContainsString('allow-top-navigation', $policy);
        // A collection opens its PDF files in a new tab. The browser's viewer refuses to start in a tab that inherited the sandbox.
        $this->assertStringContainsString('allow-popups-to-escape-sandbox', $policy);

        // A forged host name or port in the request does not count, only where the web server received it.
        $forged = $this->verbatim('/original/handbuch/ordner/', ['HTTP_HOST' => 'localhost:8082', 'SERVER_PORT' => 80])->assertOk()->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('allow-same-origin', $forged);
        $this->assertStringNotContainsString('allow-popups-to-escape-sandbox', $forged);
    }

    public function test_the_start_page_and_folders_keep_their_trailing_slash(): void
    {
        $this->archive();

        $this->assertSame('/original/handbuch/ordner/', $this->verbatim('/original/handbuch/')->headers->get('Location'));
        $this->get('/original/handbuch/ordner')->assertNotFound();
    }

    public function test_a_pdf_is_shown_by_the_browser_and_supports_partial_requests(): void
    {
        $this->archive();

        $whole = $this->throughArchiveAddress()->get('/original/handbuch/ordner/buch.pdf')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline');
        $this->assertSame('PDF-TESTDATEN', $whole->streamedContent());
        $this->assertStringNotContainsString('sandbox', $whole->headers->get('Content-Security-Policy'));

        $part = $this->get('/original/handbuch/ordner/buch.pdf', ['Range' => 'bytes=0-3'])->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 0-3/12');
        $this->assertSame('PDF-', $part->streamedContent());

        // Inside the sandboxed frame of ARK's own address a PDF cannot be displayed.
        $this->get('/original/handbuch/ordner/buch.pdf', ['Sec-Fetch-Dest' => 'iframe'])->assertHeader('Content-Disposition', 'attachment');
    }

    public function test_a_document_linked_from_the_reader_view_is_handed_over(): void
    {
        $this->archive()->update(['display' => Source::DISPLAY_READER]);
        config(['ark.archive_url' => 'http://ark.test:8182']);

        $this->get('/quelle/handbuch/ordner/buch.pdf')->assertRedirect('http://ark.test:8182/original/handbuch/ordner/buch.pdf');
    }

    public function test_unpublished_and_unknown_archives_stay_invisible(): void
    {
        $this->archive(published: false);

        $this->verbatim('/original/handbuch/ordner/')->assertNotFound()->assertSee('nicht vorhanden oder nicht freigegeben');
        $this->throughArchiveAddress()->get('/original/handbuch/app.js')->assertNotFound();
        $this->get('/original/unbekannt/x')->assertNotFound();
        $this->get('/quelle/handbuch/app.js')->assertNotFound();
    }

    public function test_paths_cannot_leave_the_archive(): void
    {
        $this->archive();

        $this->get('/original/handbuch/..%2F..%2Fcatalog/v2/entries')->assertNotFound();
        $this->get('/original/handbuch/ordner/%2e%2e/x')->assertNotFound();
    }

    public function test_an_unreachable_kiwix_is_reported(): void
    {
        $this->archive();
        Http::fake(fn () => throw new ConnectionException('down'));

        $this->get('/quelle/handbuch/')->assertOk();
    }

    public function test_new_archives_get_the_view_that_fits_their_kind(): void
    {
        app(SyncCatalog::class)();

        $this->assertSame(Source::DISPLAY_READER, Source::where('external_id', 'beispielwiki_de_garten:')->value('display'));
        $this->assertSame(Source::DISPLAY_ORIGINAL, Source::where('external_id', 'beispiel-handbuch_de:')->value('display'));

        // A later sync keeps what the administrator chose.
        Source::query()->update(['display' => Source::DISPLAY_READER]);
        app(SyncCatalog::class)();
        $this->assertSame(0, Source::where('display', Source::DISPLAY_ORIGINAL)->count());
    }

    public function test_files_stored_without_a_type_get_one_from_their_name(): void
    {
        $this->archive();

        $this->get('/original/handbuch/stil.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
        $this->get('/original/handbuch/daten.bin')->assertOk()->assertHeader('Content-Type', 'application/octet-stream');
    }
}
