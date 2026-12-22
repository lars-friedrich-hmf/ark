<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Models\User;
use App\Updates\LatestRelease;
use App\Updates\UpdateCheckFailed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class UpdateCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config(['ark.version' => 'aaaaaaa', 'ark.build_date' => '2026-12-20']);
    }

    /** Fakes a registry whose latest image was built from the given commit. */
    private function fakeRegistry(string $version = 'bbbbbbb1234567890', string $date = '2026-12-22'): void
    {
        $base = 'https://registry.test/v2/beispiel/ark-app';

        Http::fake(fn (Request $request) => match (true) {
            str_starts_with($request->url(), 'https://registry.test/token') => Http::response(['token' => 'anonym']),
            $request->url() === $base.'/manifests/latest' => Http::response(['manifests' => [
                ['digest' => 'sha256:nachweis', 'platform' => ['architecture' => 'unknown', 'os' => 'unknown']],
                ['digest' => 'sha256:plattform', 'platform' => ['architecture' => 'arm64', 'os' => 'linux']],
            ]]),
            $request->url() === $base.'/manifests/sha256:plattform' => Http::response(['config' => ['digest' => 'sha256:konfiguration']]),
            $request->url() === $base.'/blobs/sha256:konfiguration' => Http::response(['config' => ['Env' => [
                'PATH=/usr/bin', 'ARK_VERSION='.$version, 'ARK_BUILD_DATE='.$date,
            ]]]),
            default => Http::response('', 404),
        });
    }

    public function test_the_latest_published_version_is_read_from_the_registry(): void
    {
        $this->fakeRegistry();

        $this->assertSame(['version' => 'bbbbbbb', 'build_date' => '2026-12-22'], app(LatestRelease::class)->fetch());
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/token') && $request['scope'] === 'repository:beispiel/ark-app:pull');
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/blobs/') && $request->hasHeader('Authorization', 'Bearer anonym'));
    }

    public function test_admin_learns_about_a_newer_version_and_the_footer_keeps_it(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->fakeRegistry();

        $this->get('/admin')->assertOk()->assertDontSee('Neuere Version verfügbar');

        Livewire::test(Dashboard::class)->callAction('checkVersion')->assertNotified('Neuere Version verfügbar: bbbbbbb (22.12.2026)');

        $this->get('/admin')->assertOk()->assertSee('Neuere Version verfügbar: bbbbbbb');

        // After the update the hint is gone without asking again.
        config(['ark.version' => 'bbbbbbb', 'ark.build_date' => '2026-12-22']);
        $this->get('/admin')->assertOk()->assertDontSee('Neuere Version verfügbar');
    }

    public function test_the_running_version_can_be_the_newest(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->fakeRegistry(version: 'aaaaaaa0000', date: '2026-12-20');

        Livewire::test(Dashboard::class)->callAction('checkVersion')->assertNotified('Du nutzt die neueste Version.');

        $this->assertNull(LatestRelease::knownNewer());
    }

    public function test_without_internet_the_check_says_so(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Http::fake(fn () => throw new ConnectionException('offline'));

        Livewire::test(Dashboard::class)->callAction('checkVersion')->assertNotified('Die Version konnte nicht abgefragt werden.');
    }

    public function test_an_image_without_a_version_is_not_taken_for_an_update(): void
    {
        $this->fakeRegistry(version: '');

        $this->expectException(UpdateCheckFailed::class);
        app(LatestRelease::class)->fetch();
    }

    public function test_opening_the_administration_asks_nothing_from_the_internet(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Http::fake();

        $this->get('/admin')->assertOk()->assertSee('Nach neuer Version suchen');

        Http::assertNothingSent();
    }
}
