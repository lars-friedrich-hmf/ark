<?php

namespace Tests\Feature;

use App\Filament\Resources\ArchiveDownloads\ArchiveDownloadResource;
use App\Filament\Resources\ArchiveDownloads\Pages\ListArchiveDownloads;
use App\Jobs\DownloadArchive;
use App\Jobs\SyncArchiveCatalog;
use App\Kiwix\ArchiveDownloader;
use App\Kiwix\CatalogUnavailable;
use App\Kiwix\RemoteCatalog;
use App\Models\ArchiveDownload;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class ArchiveDownloadTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://lb.download.kiwix.org/zim/test/beispielwiki_de_garten_mini_2026-10.zim';

    private const FILE = 'beispielwiki_de_garten_mini_2026-10.zim';

    private const CONTENT = 'ZIM-TESTDATEN-0123456789-ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/ark-zim-test-'.bin2hex(random_bytes(6));
        config(['ark.zim_path' => $this->directory]);
        Http::preventStrayRequests();
        Queue::fake();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    private function download(array $attributes = []): ArchiveDownload
    {
        return ArchiveDownload::create($attributes + [
            'title' => 'Beispielwiki Garten', 'filename' => self::FILE, 'url' => self::URL,
            'language' => 'deu', 'version' => '2026-10', 'size_bytes' => strlen(self::CONTENT),
        ]);
    }

    /** Fakes the download server. $file answers the request for the archive itself. */
    private function fakeServer(callable $file, ?string $hash = null): void
    {
        $hash ??= hash('sha256', self::CONTENT);

        Http::fake(fn (Request $request) => match ($request->url()) {
            self::URL.'.sha256' => Http::response($hash.'  '.self::FILE."\n"),
            self::URL => $file($request),
            default => Http::response('', 404),
        });
    }

    private function work(ArchiveDownload $download): ArchiveDownload
    {
        (new DownloadArchive($download->id))->handle(app(ArchiveDownloader::class));

        return $download->refresh();
    }

    public function test_a_verified_download_becomes_an_archive_file(): void
    {
        $this->fakeServer(fn () => Http::response(self::CONTENT));

        $download = $this->work($this->download());

        $this->assertSame(ArchiveDownload::DONE, $download->status);
        $this->assertSame(100, $download->percent());
        $this->assertSame(self::CONTENT, file_get_contents($this->directory.'/'.self::FILE));
        $this->assertFileDoesNotExist($this->directory.'/'.self::FILE.'.part');
        Queue::assertPushed(SyncArchiveCatalog::class);
    }

    public function test_the_rounded_size_from_the_catalog_does_not_decide_about_completeness(): void
    {
        $this->fakeServer(fn () => Http::response(self::CONTENT, 200, ['Content-Length' => strlen(self::CONTENT)]));

        $download = $this->work($this->download(['size_bytes' => strlen(self::CONTENT) + 689]));

        $this->assertSame(ArchiveDownload::DONE, $download->status);
        $this->assertSame(strlen(self::CONTENT), $download->size_bytes);
    }

    public function test_each_download_first_registers_the_archives_its_predecessors_left(): void
    {
        Http::fake(fn (Request $request) => match (strtok($request->url(), '?')) {
            'http://kiwix.test/catalog/v2/entries' => Http::response(file_get_contents(base_path('tests/Fixtures/kiwix/catalog.xml'))),
            self::URL.'.sha256' => Http::response(hash('sha256', self::CONTENT).'  '.self::FILE."\n"),
            self::URL => Http::response(self::CONTENT),
            default => Http::response('', 404),
        });

        $this->assertSame(0, Source::where('type', Source::TYPE_ZIM)->count());

        $this->work($this->download());

        $this->assertGreaterThan(0, Source::where('type', Source::TYPE_ZIM)->count());
    }

    public function test_a_wrong_checksum_discards_the_file(): void
    {
        $this->fakeServer(fn () => Http::response(self::CONTENT), hash: hash('sha256', 'etwas anderes'));

        $download = $this->work($this->download());

        $this->assertSame(ArchiveDownload::FAILED, $download->status);
        $this->assertSame('checksum', $download->error);
        $this->assertSame([], File::files($this->directory));
        Queue::assertNotPushed(SyncArchiveCatalog::class);
    }

    public function test_without_a_published_checksum_nothing_is_downloaded(): void
    {
        Http::fake(fn (Request $request) => Http::response('', 404));

        $download = $this->work($this->download());

        $this->assertSame('no_checksum', $download->error);
        Http::assertNotSent(fn (Request $request) => $request->url() === self::URL);
    }

    public function test_an_interrupted_download_keeps_its_part_and_resumes(): void
    {
        $half = substr(self::CONTENT, 0, 20);
        $this->fakeServer(fn () => Http::response($half, 200, ['Content-Length' => strlen(self::CONTENT)]));

        $download = $this->work($this->download());

        $this->assertSame(ArchiveDownload::FAILED, $download->status);
        $this->assertSame('interrupted', $download->error);
        $this->assertSame($half, file_get_contents($this->directory.'/'.self::FILE.'.part'));
        $this->assertFileDoesNotExist($this->directory.'/'.self::FILE);
        $this->assertTrue($download->canRestart());

        Http::swap(new Factory);
        Http::preventStrayRequests();
        $this->fakeServer(fn (Request $request) => $request->header('Range') === ['bytes=20-']
            ? Http::response(substr(self::CONTENT, 20), 206)
            : Http::response('', 500));

        ArchiveDownloadResource::start($download);
        $download = $this->work($download);

        $this->assertSame(ArchiveDownload::DONE, $download->status);
        $this->assertNull($download->error);
        $this->assertSame(self::CONTENT, file_get_contents($this->directory.'/'.self::FILE));
    }

    public function test_a_lost_connection_is_reported(): void
    {
        $this->fakeServer(fn () => throw new ConnectionException('reset'));

        $download = $this->work($this->download());

        $this->assertSame(ArchiveDownload::FAILED, $download->status);
        $this->assertSame('interrupted', $download->error);
    }

    public function test_a_download_larger_than_the_free_space_does_not_start(): void
    {
        $this->fakeServer(fn () => Http::response(self::CONTENT));

        $download = $this->work($this->download(['size_bytes' => 9_000_000_000_000_000]));

        $this->assertSame(ArchiveDownload::FAILED, $download->status);
        $this->assertSame('disk_full', $download->error);
        Http::assertNotSent(fn (Request $request) => str_starts_with($request->url(), self::URL));
    }

    public function test_a_running_download_can_be_cancelled(): void
    {
        $download = $this->download();
        $this->fakeServer(function () use ($download) {
            ArchiveDownloadResource::cancel($download->fresh());

            return Http::response(self::CONTENT);
        });

        $download = $this->work($download);

        $this->assertSame(ArchiveDownload::CANCELLED, $download->status);
        $this->assertSame([], File::files($this->directory));
        Queue::assertNotPushed(SyncArchiveCatalog::class);
    }

    public function test_a_waiting_download_is_cancelled_at_once_and_never_starts(): void
    {
        $download = $this->download();
        ArchiveDownloadResource::cancel($download);
        $this->assertSame(ArchiveDownload::CANCELLED, $download->status);

        $this->work($download);

        Http::assertNothingSent();
    }

    public function test_only_https_addresses_of_the_kiwix_project_are_accepted(): void
    {
        $this->assertTrue(ArchiveDownloader::isAcceptable(self::URL, self::FILE));
        $this->assertFalse(ArchiveDownloader::isAcceptable('http://lb.download.kiwix.org/zim/test/'.self::FILE, self::FILE));
        $this->assertFalse(ArchiveDownloader::isAcceptable('https://download.kiwix.org.example.com/'.self::FILE, self::FILE));
        $this->assertFalse(ArchiveDownloader::isAcceptable('https://download.kiwix.org/x/..%2Fboese.zim', '../boese.zim'));
        $this->assertFalse(ArchiveDownloader::isAcceptable('https://download.kiwix.org/x/skript.php', 'skript.php'));
        $this->assertFalse(ArchiveDownloader::isAcceptable(self::URL, 'anders.zim'));

        $download = $this->work($this->download(['url' => 'https://example.com/'.self::FILE]));

        $this->assertSame('not_allowed', $download->error);
        Http::assertNothingSent();
    }

    public function test_a_stalled_download_can_be_restarted(): void
    {
        $download = $this->download();
        $download->forceFill(['status' => ArchiveDownload::RUNNING])->save();
        $this->assertTrue($download->isActive());
        $this->assertFalse($download->canRestart());

        $this->travel(5)->minutes();

        $this->assertTrue($download->isStalled());
        $this->assertTrue($download->canRestart());
    }

    public function test_the_catalog_lists_downloadable_archives_only(): void
    {
        Http::fake(['catalog.test/catalog/v2/entries*' => Http::response($this->catalogFeed(), 200, ['Content-Type' => 'application/atom+xml'])]);

        $entries = app(RemoteCatalog::class)->search('garten', 'deu');

        $this->assertCount(1, $entries);
        $this->assertSame([
            'name' => 'beispielwiki_de_garten', 'title' => 'Beispielwiki Garten', 'flavour' => 'mini', 'language' => 'deu', 'version' => '2026-10',
            'article_count' => 3, 'size_bytes' => 51, 'url' => self::URL, 'filename' => self::FILE,
        ], collect($entries[0])->except(['id', 'description'])->all());
        Http::assertSent(fn (Request $request) => $request['q'] === 'garten' && $request['lang'] === 'deu');
    }

    public function test_an_unreachable_catalog_is_reported(): void
    {
        Http::fake(fn () => throw new ConnectionException('offline'));

        $this->expectException(CatalogUnavailable::class);
        app(RemoteCatalog::class)->search('garten');
    }

    public function test_guests_cannot_reach_the_downloads(): void
    {
        $this->get('/admin/archive-downloads')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/archive-downloads')->assertForbidden();
    }

    public function test_admin_starts_a_download_from_the_catalog(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Http::fake(['catalog.test/catalog/v2/entries*' => Http::response($this->catalogFeed())]);
        $entry = app(RemoteCatalog::class)->search('garten')[0];
        Cache::put('ark.catalog.'.$entry['id'], $entry, 60);

        $this->get('/admin/archive-downloads')->assertOk()->assertSee('Noch keine Downloads');

        Livewire::test(ListArchiveDownloads::class)
            ->callAction('download', ['language' => 'deu', 'entry' => $entry['id']])
            ->assertHasNoActionErrors();

        $download = ArchiveDownload::sole();
        $this->assertSame('Beispielwiki Garten (mini)', $download->title);
        $this->assertSame(self::URL, $download->url);
        $this->assertSame(ArchiveDownload::QUEUED, $download->status);
        Queue::assertPushed(DownloadArchive::class, fn (DownloadArchive $job) => $job->downloadId === $download->id);

        // A second request for the same archive does not start a second download.
        Livewire::test(ListArchiveDownloads::class)->callAction('download', ['language' => 'deu', 'entry' => $entry['id']]);
        $this->assertSame(1, ArchiveDownload::count());
        Queue::assertPushed(DownloadArchive::class, 1);

        $this->get('/admin/archive-downloads')->assertOk()->assertSee('Beispielwiki Garten (mini)')->assertSee('Wartet');
    }

    public function test_an_unknown_or_expired_selection_starts_nothing(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListArchiveDownloads::class)->callAction('download', ['language' => 'deu', 'entry' => 'unbekannt']);

        $this->assertSame(0, ArchiveDownload::count());
        Queue::assertNothingPushed();
    }

    private function catalogFeed(): string
    {
        return <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <feed xmlns="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/terms/">
              <entry>
                <title>Beispielwiki Garten</title>
                <summary>Eigene Testdaten</summary>
                <language>deu</language>
                <name>beispielwiki_de_garten</name>
                <flavour>mini</flavour>
                <articleCount>3</articleCount>
                <dc:issued>2026-10-16T00:00:00Z</dc:issued>
                <link type="text/html" href="https://browse.example/content/x" />
                <link rel="http://opds-spec.org/acquisition/open-access" type="application/x-zim" href="https://lb.download.kiwix.org/zim/test/beispielwiki_de_garten_mini_2026-10.zim.meta4" length="51" />
              </entry>
              <entry>
                <title>Fremder Server</title>
                <language>deu</language>
                <link rel="http://opds-spec.org/acquisition/open-access" type="application/x-zim" href="https://example.com/fremd.zim.meta4" length="10" />
              </entry>
            </feed>
            XML;
    }
}
