<?php

namespace Tests\Feature;

use App\Models\Source;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Tests\TestCase;

/** Works on a database file, because a backup of the in-memory test database would prove nothing. */
class BackupTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/ark-backup-test-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->directory.'/data');
        touch($this->directory.'/data/database.sqlite');

        config([
            'database.connections.sqlite.database' => $this->directory.'/data/database.sqlite',
            'database.connections.sqlite.journal_mode' => 'wal',
            'ark.backup_path' => $this->directory.'/backups',
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate')->assertSuccessful();
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    private function backups(): array
    {
        return array_map('basename', File::directories($this->directory.'/backups'));
    }

    public function test_the_backup_is_a_complete_database_with_the_key(): void
    {
        Source::factory()->create(['title' => 'Vorratshaltung']);
        File::put($this->directory.'/data/app.key', 'base64:testschluessel');

        $this->artisan('ark:backup')->expectsOutputToContain('Sicherung geschrieben')->assertSuccessful();

        $this->assertCount(1, $this->backups());
        $backup = $this->directory.'/backups/'.$this->backups()[0];
        $this->assertSame('base64:testschluessel', File::get($backup.'/app.key'));
        $this->assertSame('0600', substr(sprintf('%o', fileperms($backup.'/database.sqlite')), -4));

        $copy = new PDO('sqlite:'.$backup.'/database.sqlite');
        $this->assertSame('ok', $copy->query('PRAGMA integrity_check')->fetchColumn());
        $this->assertSame('Vorratshaltung', $copy->query('SELECT title FROM sources')->fetchColumn());
    }

    public function test_copying_the_backup_back_restores_what_was_lost(): void
    {
        $source = Source::factory()->create(['title' => 'Vorratshaltung']);
        $this->artisan('ark:backup')->assertSuccessful();
        $source->delete();
        $this->assertSame(0, Source::count());

        // The documented way back: stop ARK, replace the file, remove the leftovers of the old one, start again.
        DB::purge('sqlite');
        $live = $this->directory.'/data/database.sqlite';
        File::delete([$live.'-wal', $live.'-shm']);
        File::copy($this->directory.'/backups/'.$this->backups()[0].'/database.sqlite', $live);

        $this->assertSame('Vorratshaltung', Source::sole()->title);
    }

    public function test_only_the_newest_backups_are_kept(): void
    {
        foreach (['ark-20261201-030000', 'ark-20261202-030000', 'ark-20261203-030000', 'eigener-ordner'] as $name) {
            File::ensureDirectoryExists($this->directory.'/backups/'.$name);
        }

        $this->artisan('ark:backup', ['--keep' => 2])->expectsOutputToContain('2 ältere Sicherung(en) entfernt')->assertSuccessful();

        $names = $this->backups();
        $this->assertCount(3, $names);
        $this->assertContains('ark-20261203-030000', $names);
        $this->assertContains('eigener-ordner', $names);
        $this->assertNotContains('ark-20261201-030000', $names);
        $this->assertNotContains('ark-20261202-030000', $names);
    }

    public function test_a_failed_backup_leaves_nothing_half_finished_and_keeps_older_ones(): void
    {
        File::ensureDirectoryExists($this->directory.'/backups/ark-20261201-030000');
        chmod($this->directory.'/backups', 0500);

        try {
            $this->artisan('ark:backup')->expectsOutputToContain('Die Sicherung ist fehlgeschlagen.')->assertFailed();
        } finally {
            chmod($this->directory.'/backups', 0700);
        }

        $this->assertSame(['ark-20261201-030000'], $this->backups());
    }

    public function test_before_an_update_a_backup_is_only_made_when_the_database_will_change(): void
    {
        $this->artisan('ark:backup', ['--before-update' => true])->assertSuccessful();
        $this->assertDirectoryDoesNotExist($this->directory.'/backups');

        // An update brings a migration that has not run here yet.
        DB::table('migrations')->where('migration', 'like', '%add_auto_update_to_sources_table')->delete();

        $this->artisan('ark:backup', ['--before-update' => true])->expectsOutputToContain('Sicherung geschrieben')->assertSuccessful();
        $this->assertCount(1, $this->backups());
    }

    public function test_a_fresh_installation_is_not_backed_up_before_its_first_start(): void
    {
        DB::statement('DROP TABLE migrations');

        $this->artisan('ark:backup', ['--before-update' => true])->assertSuccessful();
        $this->assertDirectoryDoesNotExist($this->directory.'/backups');
    }

    public function test_the_backup_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'ark:backup'));

        $this->assertNotNull($event);
        $this->assertSame('40 3 * * *', $event->expression);
    }
}
