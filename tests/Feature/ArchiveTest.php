<?php

namespace Tests\Feature;

use App\Filament\Resources\Sources\Pages\ListSources;
use App\Kiwix\KiwixClient;
use App\Kiwix\SyncCatalog;
use App\Models\Article;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    private const BOOK = 'beispielwiki_de_garten_mini_2026-10';

    private function fixture(string $name): string
    {
        return file_get_contents(base_path('tests/Fixtures/kiwix/'.$name));
    }

    private function fakeKiwix(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'kiwix.test/catalog/v2/entries*' => Http::response($this->fixture('catalog.xml'), 200, ['Content-Type' => 'application/atom+xml']),
            'kiwix.test/search*' => Http::response($this->fixture('search.xml'), 200, ['Content-Type' => 'application/rss+xml; charset=utf-8']),
            'kiwix.test/content/'.self::BOOK.'/Kompost' => Http::response($this->fixture('article.html'), 200, ['Content-Type' => 'text/html']),
            'kiwix.test/content/'.self::BOOK.'/Humus' => Http::response('', 302, ['Location' => 'http://kiwix.test/content/'.self::BOOK.'/Kompost']),
            'kiwix.test/content/'.self::BOOK => Http::response('', 302, ['Location' => 'http://kiwix.test/content/'.self::BOOK.'/Kompost']),
            'kiwix.test/content/'.self::BOOK.'/' => Http::response('', 302, ['Location' => 'http://kiwix.test/content/'.self::BOOK.'/Kompost']),
            'kiwix.test/content/'.self::BOOK.'/_assets_/abc/Haufen.jpg' => Http::response('JPEGDATA', 200, ['Content-Type' => 'image/jpeg']),
            'kiwix.test/content/'.self::BOOK.'/bild.svg' => Http::response('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 200, ['Content-Type' => 'image/svg+xml']),
            'kiwix.test/content/'.self::BOOK.'/_mw_/startup.js' => Http::response('alert(1)', 200, ['Content-Type' => 'application/javascript']),
            'kiwix.test/*' => Http::response('', 404),
        ]);
    }

    private function archive(bool $published = true): Source
    {
        return Source::factory()->archive(self::BOOK)->create([
            'slug' => 'garten', 'title' => 'Beispielwiki Garten', 'version' => '2026-10', 'is_published' => $published,
        ]);
    }

    public function test_sync_registers_archives_unpublished_and_is_repeatable(): void
    {
        $this->fakeKiwix();

        $this->assertSame(['created' => 1, 'updated' => 0], app(SyncCatalog::class)());
        $this->assertSame(['created' => 0, 'updated' => 0], app(SyncCatalog::class)());

        $source = Source::sole();
        $this->assertSame('zim', $source->type);
        $this->assertSame('Beispielwiki Garten', $source->title);
        $this->assertSame(self::BOOK, $source->book);
        $this->assertSame('de', $source->language);
        $this->assertSame('2026-10', $source->version);
        $this->assertSame(3, $source->article_count);
        $this->assertFalse($source->is_published);

        // Not released yet: invisible everywhere.
        $this->get('/')->assertSee('Noch keine Inhalte freigegeben.')->assertDontSee('Beispielwiki');
        $this->get('/quelle/'.$source->slug.'/Kompost')->assertNotFound();
        $this->get('/suche?q=kompost')->assertDontSee('Beispielwiki');
    }

    public function test_a_new_version_updates_the_existing_source_and_keeps_its_release(): void
    {
        $this->fakeKiwix();
        app(SyncCatalog::class)();
        Source::sole()->update(['is_published' => true, 'title' => 'Mein Gartenwiki']);

        Http::swap(new Factory);
        Http::fake(['kiwix.test/catalog/v2/entries*' => Http::response(
            str_replace(['2026-10-16', '_2026-10'], ['2026-12-01', '_2026-12'], $this->fixture('catalog.xml'))
        )]);

        $this->assertSame(['created' => 0, 'updated' => 1], app(SyncCatalog::class)());

        $source = Source::sole();
        $this->assertSame('beispielwiki_de_garten_mini_2026-12', $source->book);
        $this->assertSame('2026-12', $source->version);
        $this->assertSame('Mein Gartenwiki', $source->title);
        $this->assertTrue($source->is_published);
    }

    public function test_admin_can_find_and_release_an_archive(): void
    {
        $this->fakeKiwix();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListSources::class)->callAction('syncArchives')->assertNotified();
        $source = Source::sole();

        Livewire::test(ListSources::class)->callTableAction('publish', $source);
        auth()->logout();

        $this->get('/')->assertOk()->assertSee('Beispielwiki Garten')->assertDontSee('Noch keine Inhalte freigegeben.');
        $this->get('/bibliothek')->assertSee('Eigenes Testarchiv zum Thema Garten');
    }

    public function test_sync_reports_an_unreachable_kiwix_without_failing(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListSources::class)->callAction('syncArchives')->assertNotified('Kiwix ist nicht erreichbar.');
        $this->assertSame(0, Source::count());
    }

    public function test_reader_searches_an_archive_and_opens_the_article(): void
    {
        $this->fakeKiwix();
        $source = $this->archive();

        $this->get('/suche?q=Kompost')
            ->assertOk()
            ->assertSee('7 Treffer')
            ->assertSee('<mark>Kompost</mark> verwandelt', false)
            ->assertDontSee('<b>fett</b>', false)
            ->assertSee('href="'.url('/quelle/garten/Kompost').'"', false)
            ->assertSee('href="'.url('/quelle/garten/Gem%C3%BCsebeet/Anlage').'"', false)
            ->assertSee('Beispielwiki Garten · Stand 2026-10');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/search')
            && $request['books.name'] === self::BOOK && $request['pattern'] === 'kompost' && $request['format'] === 'xml');

        $this->get('/quelle/garten/Kompost')
            ->assertOk()
            ->assertSee('<h1', false)->assertSee('Kompost')
            ->assertSee('Beispielwiki Garten')
            ->assertSee('href="#z-Aufbau"', false)
            ->assertSee('src="/quelle/garten/_assets_/abc/Haufen.jpg"', false)
            ->assertSee('href="/quelle/garten/Gem%C3%BCsebeet/Anlage#z-Boden"', false)
            ->assertSee('Lizenz CC BY-SA')
            ->assertDontSee('window.evil', false)
            ->assertDontSee('tracker.example', false);
    }

    public function test_results_are_grouped_per_source_with_a_link_to_all_hits(): void
    {
        $this->fakeKiwix();
        $archive = $this->archive();
        $local = Source::factory()->create(['title' => 'Eigene Notizen']);
        Article::factory()->for($local)->create(['slug' => 'kompost-anlegen', 'title' => 'Kompost anlegen']);

        $this->get('/suche?q=kompost')
            ->assertSee('8 Treffer')
            ->assertSeeInOrder(['Beispielwiki Garten</h2>', 'Eigene Notizen</h2>'], false)
            ->assertSee('/artikel/kompost-anlegen')
            ->assertSee('Alle 7 Treffer in „Beispielwiki Garten“ anzeigen')
            ->assertSee('quelle='.$archive->id, false);

        $this->get('/suche?q=kompost&quelle='.$archive->id.'&seite=2')->assertOk()->assertSee('7 Treffer');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/search') && (int) $request['start'] === 20 && (int) $request['pageLength'] === 20);

        // The language filter leaves out an archive in another language without asking Kiwix.
        $this->get('/suche?q=kompost&sprache=en')->assertSee('Mit diesen Filtern gibt es keine Treffer.');
    }

    public function test_unreachable_archive_is_named_while_other_sources_are_still_searched(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->archive();
        $local = Source::factory()->create(['title' => 'Eigene Notizen']);
        Article::factory()->for($local)->create(['slug' => 'kompost-anlegen', 'title' => 'Kompost anlegen']);

        $this->get('/suche?q=kompost')
            ->assertOk()
            ->assertSee('Beispielwiki Garten ist gerade nicht erreichbar. Die anderen Quellen werden weiterhin durchsucht.')
            ->assertSee('/artikel/kompost-anlegen')
            ->assertDontSee('Zu deiner Suche gibt es keine Treffer');

        $this->get('/quelle/garten/Kompost')
            ->assertStatus(503)
            ->assertSee('Beispielwiki Garten ist gerade nicht erreichbar.')
            ->assertSee('Wissen durchsuchen');

        // Pages that do not need Kiwix keep working.
        $this->get('/')->assertOk()->assertSee('Beispielwiki Garten');
        $this->get('/artikel/kompost-anlegen')->assertOk();
    }

    public function test_redirects_missing_entries_and_the_archive_start_page(): void
    {
        $this->fakeKiwix();
        $this->archive();

        $this->get('/quelle/garten/Humus')->assertRedirect('/quelle/garten/Kompost');
        $this->get('/quelle/garten')->assertRedirect('/quelle/garten/Kompost');
        $this->get('/quelle/garten/Gibt_es_nicht')->assertNotFound()->assertSee('Seite nicht gefunden');
        $this->get('/quelle/unbekannt/Kompost')->assertNotFound();
    }

    public function test_images_are_passed_through_sandboxed_and_other_files_are_handed_to_the_original_view(): void
    {
        $this->fakeKiwix();
        $this->archive();

        $this->get('/quelle/garten/_assets_/abc/Haufen.jpg')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('JPEGDATA');

        $svg = $this->get('/quelle/garten/bild.svg')->assertOk();
        $this->assertStringContainsString('sandbox', $svg->headers->get('Content-Security-Policy'));

        // Never executed as part of an ARK page: the original view serves it with its own sandbox.
        $this->get('/quelle/garten/_mw_/startup.js')->assertRedirect('/original/garten/_mw_/startup.js');
    }

    public function test_paths_cannot_escape_the_archive(): void
    {
        $this->fakeKiwix();
        $this->archive();

        foreach (['/quelle/garten/../andere/Seite', '/quelle/garten/a/../../x', '/quelle/garten/a/%2e%2e/x', '/quelle/garten/a%5Cb'] as $url) {
            $this->get($url)->assertNotFound();
        }

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'andere') || str_contains($request->url(), '..'));
    }

    public function test_without_kiwix_configuration_archives_are_reported_unavailable(): void
    {
        config(['ark.kiwix.url' => '']);
        Http::preventStrayRequests();
        $this->archive();

        $this->get('/suche?q=kompost')->assertOk()->assertSee('Beispielwiki Garten ist gerade nicht erreichbar.');
        $this->get('/quelle/garten/Kompost')->assertStatus(503);
    }

    public function test_the_sync_command_registers_archives_and_reports_failures(): void
    {
        $this->fakeKiwix();
        $this->artisan('ark:sync-archives')->expectsOutputToContain('1 neu erkannt')->assertSuccessful();
        $this->assertFalse(Source::where('type', Source::TYPE_ZIM)->sole()->is_published);

        Http::swap(new Factory);
        Http::fake(fn () => throw new ConnectionException('down'));
        $this->artisan('ark:sync-archives')->expectsOutputToContain('Kiwix ist nicht erreichbar.')->assertFailed();

        config(['ark.kiwix.url' => '']);
        $this->artisan('ark:sync-archives')->expectsOutputToContain('Kiwix ist nicht eingerichtet.')->assertFailed();
    }

    public function test_the_whole_catalog_is_requested_not_just_the_first_page(): void
    {
        $this->fakeKiwix();

        app(KiwixClient::class)->catalog();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/catalog/v2/entries') && ($request->data()['count'] ?? null) == -1);
    }
}
