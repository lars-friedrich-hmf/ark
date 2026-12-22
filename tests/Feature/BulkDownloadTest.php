<?php

namespace Tests\Feature;

use App\Filament\Resources\Sources\Pages\ListSources;
use App\Jobs\DownloadArchive;
use App\Models\ArchiveDownload;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class BulkDownloadTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/ark-zim-test-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->directory);
        config(['ark.zim_path' => $this->directory]);
        Http::preventStrayRequests();
        Queue::fake();

        // The catalog knows a wiki in two flavours and a small handbook without flavour.
        $known = [
            'beispielwiki_de_garten' => [['maxi', '2026-10', 900], ['maxi', '2026-12', 950], ['nopic', '2026-12', 300]],
            'beispiel-handbuch_de' => [['', '2026-08', 40]],
        ];

        Http::fake(function (Request $request) use ($known) {
            $xml = '';
            foreach ($known[$request['name']] ?? [] as [$flavour, $version, $size]) {
                $file = $request['name'].($flavour !== '' ? '_'.$flavour : '').'_'.$version;
                $xml .= '<entry><title>'.$request['name'].'</title><language>deu</language><name>'.$request['name'].'</name><flavour>'.$flavour.'</flavour>'
                    .'<dc:issued>'.$version.'-16T00:00:00Z</dc:issued>'
                    .'<link type="application/x-zim" href="https://lb.download.kiwix.org/zim/test/'.$file.'.zim.meta4" length="'.$size.'" /></entry>';
            }

            return Http::response('<?xml version="1.0"?><feed xmlns="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/terms/">'.$xml.'</feed>');
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_a_list_is_queued_in_one_go_smallest_first(): void
    {
        File::put($this->directory.'/liste.txt', "# Meine Auswahl\nbeispielwiki_de_garten:maxi   # mit Bildern\n\nbeispiel-handbuch_de\n");

        $this->artisan('ark:download-archives', ['--file' => $this->directory.'/liste.txt', '--yes' => true])
            ->expectsOutputToContain('2 Archiv(e) neu zu laden')
            ->expectsOutputToContain('2 Download(s) eingereiht')
            ->assertSuccessful();

        $this->assertSame(
            ['beispiel-handbuch_de_2026-08.zim', 'beispielwiki_de_garten_maxi_2026-12.zim'],
            ArchiveDownload::orderBy('id')->pluck('filename')->all(),
        );
        $this->assertSame(ArchiveDownload::QUEUED, ArchiveDownload::first()->status);
        Queue::assertPushed(DownloadArchive::class, 2);
    }

    public function test_a_dry_run_shows_the_plan_and_starts_nothing(): void
    {
        $this->artisan('ark:download-archives', ['archives' => ['beispiel-handbuch_de'], '--dry-run' => true])
            ->expectsOutputToContain('beispiel-handbuch_de_2026-08.zim')
            ->assertSuccessful();

        $this->assertSame(0, ArchiveDownload::count());
        Queue::assertNothingPushed();
    }

    public function test_the_administrator_is_asked_before_anything_is_queued(): void
    {
        $this->artisan('ark:download-archives', ['archives' => ['beispiel-handbuch_de']])
            ->expectsConfirmation('Diese Archive jetzt zum Download einreihen?', 'no')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_unknown_names_and_missing_flavours_are_named_while_the_rest_is_queued(): void
    {
        $this->artisan('ark:download-archives', ['archives' => ['gibt-es-nicht', 'beispielwiki_de_garten', 'beispielwiki_de_garten:mini', 'beispiel-handbuch_de'], '--yes' => true])
            ->expectsOutputToContain('gibt-es-nicht steht nicht im Katalog.')
            ->expectsOutputToContain('beispielwiki_de_garten gibt es in mehreren Varianten. Wähle eine: beispielwiki_de_garten:maxi, beispielwiki_de_garten:nopic')
            ->expectsOutputToContain('beispielwiki_de_garten:mini gibt es nicht.')
            ->expectsOutputToContain('1 Download(s) eingereiht')
            ->assertFailed();

        $this->assertSame(['beispiel-handbuch_de_2026-08.zim'], ArchiveDownload::pluck('filename')->all());
    }

    public function test_archives_that_are_present_or_loading_are_not_queued_again(): void
    {
        File::put($this->directory.'/beispiel-handbuch_de_2026-08.zim', 'vorhanden');
        ArchiveDownload::create(['title' => 'x', 'filename' => 'beispielwiki_de_garten_nopic_2026-12.zim', 'url' => 'https://lb.download.kiwix.org/zim/test/beispielwiki_de_garten_nopic_2026-12.zim']);

        $this->artisan('ark:download-archives', ['archives' => ['beispiel-handbuch_de', 'beispielwiki_de_garten:nopic'], '--yes' => true])
            ->expectsOutputToContain('0 Archiv(e) neu zu laden')
            ->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_without_internet_nothing_is_queued(): void
    {
        Http::fake(fn () => throw new ConnectionException('offline'));
        config(['ark.catalog.url' => 'https://offline.test']);

        $this->artisan('ark:download-archives', ['archives' => ['beispiel-handbuch_de'], '--yes' => true])->assertFailed();

        Queue::assertNothingPushed();
    }

    public function test_admin_releases_several_archives_at_once(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sources = collect(['beispielwiki_de_a_2026-10', 'beispielwiki_de_b_2026-10'])
            ->map(fn (string $book) => Source::factory()->archive($book)->unpublished()->create());

        Livewire::test(ListSources::class)->callTableBulkAction('publishSelected', $sources);
        $this->assertSame(2, Source::where('is_published', true)->count());

        Livewire::test(ListSources::class)->callTableBulkAction('unpublishSelected', $sources);
        $this->assertSame(0, Source::where('is_published', true)->count());
    }

    public function test_admin_switches_automatic_updates_for_several_archives_at_once(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sources = collect(['beispielwiki_de_a_2026-10', 'beispielwiki_de_b_2026-10'])
            ->map(fn (string $book) => Source::factory()->archive($book)->create())
            ->push($own = Source::factory()->create());

        Livewire::test(ListSources::class)->callTableBulkAction('enableAutoUpdate', $sources);
        $this->assertSame(2, Source::where('auto_update', true)->count());
        $this->assertFalse((bool) $own->refresh()->auto_update);

        Livewire::test(ListSources::class)->callTableBulkAction('disableAutoUpdate', $sources);
        $this->assertSame(0, Source::where('auto_update', true)->count());
    }
}
