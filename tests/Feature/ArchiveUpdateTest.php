<?php

namespace Tests\Feature;

use App\Filament\Resources\Sources\Pages\EditSource;
use App\Jobs\DownloadArchive;
use App\Jobs\SyncArchiveCatalog;
use App\Kiwix\ArchiveUpdater;
use App\Kiwix\KiwixClient;
use App\Kiwix\SyncCatalog;
use App\Models\ArchiveDownload;
use App\Models\Source;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class ArchiveUpdateTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'beispielwiki_de_garten_mini_2026-10';

    private const NEW = 'beispielwiki_de_garten_mini_2026-12';

    private string $directory;

    /** @var array{0: string, 1: list<string>} */
    private array $answers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/ark-zim-test-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->directory);
        config(['ark.zim_path' => $this->directory]);
        Http::preventStrayRequests();
        Queue::fake();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    private function archive(bool $autoUpdate = true, string $book = self::OLD): Source
    {
        File::put($this->directory.'/'.$book.'.zim', 'alt');

        return Source::factory()->archive($book)->create([
            'external_id' => 'beispielwiki_de_garten:mini', 'version' => substr($book, -7), 'auto_update' => $autoUpdate,
        ]);
    }

    /** Fakes the public catalog and a Kiwix that serves the given books. Calling it again changes the answers. */
    private function fakeServers(string $catalogVersion = '2026-12', array $served = [self::OLD]): void
    {
        $register = ! isset($this->answers);
        $this->answers = [$catalogVersion, $served];

        if (! $register) {
            return;
        }

        Http::fake(function (Request $request) {
            [$catalogVersion, $served] = $this->answers;

            return match (true) {
                str_starts_with($request->url(), 'https://catalog.test/catalog/v2/entries') => Http::response($this->feed([
                    ['beispielwiki_de_garten', 'mini', $catalogVersion],
                    ['beispielwiki_de_garten', 'maxi', '2027-01'],
                ], 'https://lb.download.kiwix.org/zim/test/%s.zim.meta4')),
                str_starts_with($request->url(), 'http://kiwix.test/catalog/v2/entries') => Http::response($this->feed(
                    array_map(fn (string $book) => ['beispielwiki_de_garten', 'mini', substr($book, -7), $book], $served),
                    '/content/%s',
                    'text/html',
                )),
                default => Http::response('', 404),
            };
        });
    }

    private function feed(array $entries, string $link, string $type = 'application/x-zim'): string
    {
        $xml = '';
        foreach ($entries as $entry) {
            [$name, $flavour, $version] = $entry;
            $book = $entry[3] ?? $name.'_'.$flavour.'_'.$version;
            $xml .= '<entry><title>Beispielwiki Garten</title><language>deu</language><name>'.$name.'</name><flavour>'.$flavour.'</flavour>'
                .'<articleCount>3</articleCount><dc:issued>'.$version.'-16T00:00:00Z</dc:issued>'
                .'<link type="'.$type.'" href="'.sprintf($link, $book).'" length="51" /></entry>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?><feed xmlns="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/terms/">'.$xml.'</feed>';
    }

    public function test_a_newer_version_of_a_marked_archive_is_queued_once(): void
    {
        $this->archive();
        $this->fakeServers();

        $this->artisan('ark:update-archives')->expectsOutputToContain('1 Download(s) gestartet, 0 abgelöste')->assertSuccessful();

        $download = ArchiveDownload::sole();
        $this->assertSame(self::NEW.'.zim', $download->filename);
        $this->assertSame('https://lb.download.kiwix.org/zim/test/'.self::NEW.'.zim', $download->url);
        $this->assertSame(ArchiveDownload::QUEUED, $download->status);
        Queue::assertPushed(DownloadArchive::class, fn (DownloadArchive $job) => $job->downloadId === $download->id);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'catalog.test') && $request['name'] === 'beispielwiki_de_garten');

        // The current version stays until the new one is served.
        $this->assertFileExists($this->directory.'/'.self::OLD.'.zim');

        // The next run does not start the same download again.
        $this->artisan('ark:update-archives')->expectsOutputToContain('0 Download(s) gestartet')->assertSuccessful();
        Queue::assertPushed(DownloadArchive::class, 1);
    }

    public function test_without_a_marked_archive_the_internet_is_not_asked(): void
    {
        $this->archive(autoUpdate: false);
        Http::fake();

        $this->artisan('ark:update-archives')->expectsOutputToContain('Kein Archiv ist für die automatische Aktualisierung markiert.')->assertSuccessful();

        Http::assertNothingSent();
        Queue::assertNothingPushed();
        $this->assertFileExists($this->directory.'/'.self::OLD.'.zim');
    }

    public function test_an_archive_that_is_up_to_date_is_left_alone(): void
    {
        $this->archive();
        $this->fakeServers(catalogVersion: '2026-10');

        $this->artisan('ark:update-archives')->expectsOutputToContain('0 Download(s) gestartet')->assertSuccessful();

        $this->assertSame(0, ArchiveDownload::count());
    }

    public function test_a_download_the_administrator_cancelled_is_not_started_again(): void
    {
        $this->archive();
        $this->fakeServers();
        ArchiveDownload::create(['title' => 'x', 'filename' => self::NEW.'.zim', 'url' => 'https://lb.download.kiwix.org/zim/test/'.self::NEW.'.zim'])
            ->forceFill(['status' => ArchiveDownload::CANCELLED])->save();

        $this->artisan('ark:update-archives')->expectsOutputToContain('0 Download(s) gestartet')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_a_failed_download_is_tried_again(): void
    {
        $this->archive();
        $this->fakeServers();
        ArchiveDownload::create(['title' => 'x', 'filename' => self::NEW.'.zim', 'url' => 'https://lb.download.kiwix.org/zim/test/'.self::NEW.'.zim'])
            ->forceFill(['status' => ArchiveDownload::FAILED, 'error' => 'interrupted'])->save();

        $this->artisan('ark:update-archives')->expectsOutputToContain('1 Download(s) gestartet')->assertSuccessful();

        $this->assertSame(ArchiveDownload::QUEUED, ArchiveDownload::sole()->status);
        $this->assertNull(ArchiveDownload::sole()->error);
    }

    public function test_the_old_file_goes_only_after_kiwix_serves_the_new_one(): void
    {
        $source = $this->archive();
        $source->update(['is_published' => true]);
        File::put($this->directory.'/'.self::NEW.'.zim', 'neu');
        File::put($this->directory.'/beispielwiki_de_garten_maxi_2026-01.zim', 'andere Ausgabe');
        File::put($this->directory.'/'.self::OLD.'.zim.part', 'unfertig');

        // Kiwix has not noticed the new file yet.
        $this->fakeServers(served: [self::OLD]);
        $this->artisan('ark:update-archives')->expectsOutputToContain('0 abgelöste')->assertSuccessful();
        $this->assertFileExists($this->directory.'/'.self::OLD.'.zim');

        // Now it serves both. The source moves to the new version and keeps its release.
        $this->fakeServers(served: [self::OLD, self::NEW]);
        (new SyncArchiveCatalog)->handle(app(SyncCatalog::class), app(KiwixClient::class), app(ArchiveUpdater::class));

        $source->refresh();
        $this->assertSame(self::NEW, $source->book);
        $this->assertSame('2026-12', $source->version);
        $this->assertTrue($source->is_published);
        $this->assertFileDoesNotExist($this->directory.'/'.self::OLD.'.zim');
        $this->assertFileExists($this->directory.'/'.self::NEW.'.zim');
        $this->assertFileExists($this->directory.'/beispielwiki_de_garten_maxi_2026-01.zim');
        $this->assertFileExists($this->directory.'/'.self::OLD.'.zim.part');
        $this->assertSame(1, Source::count());
    }

    public function test_files_of_unmarked_archives_are_never_removed(): void
    {
        $this->archive(autoUpdate: false, book: self::NEW);
        File::put($this->directory.'/'.self::OLD.'.zim', 'alt');

        $this->assertSame(0, app(ArchiveUpdater::class)->removeReplacedFiles());
        $this->assertFileExists($this->directory.'/'.self::OLD.'.zim');
    }

    public function test_nothing_is_removed_when_the_current_file_is_missing(): void
    {
        $this->archive(book: self::NEW);
        File::delete($this->directory.'/'.self::NEW.'.zim');
        File::put($this->directory.'/'.self::OLD.'.zim', 'alt');

        $this->assertSame(0, app(ArchiveUpdater::class)->removeReplacedFiles());
        $this->assertFileExists($this->directory.'/'.self::OLD.'.zim');
    }

    public function test_without_internet_the_run_reports_it_and_changes_nothing(): void
    {
        $this->archive();
        Http::fake(fn () => throw new ConnectionException('offline'));

        $this->artisan('ark:update-archives')->expectsOutputToContain('Der Katalog ist nicht erreichbar.')->assertFailed();

        $this->assertSame(0, ArchiveDownload::count());
        $this->assertFileExists($this->directory.'/'.self::OLD.'.zim');
    }

    public function test_the_run_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'ark:update-archives'));

        $this->assertNotNull($event);
        $this->assertSame('15 4 * * *', $event->expression);
    }

    public function test_admin_marks_an_archive_for_automatic_updates(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $source = $this->archive(autoUpdate: false);

        Livewire::test(EditSource::class, ['record' => $source->getRouteKey()])
            ->assertSee('Automatisch aktualisieren')
            ->fillForm(['auto_update' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($source->refresh()->auto_update);
        $this->get('/admin/sources')->assertOk()->assertSee('Aktualisiert sich');
    }
}
