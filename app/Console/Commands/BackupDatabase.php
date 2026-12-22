<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Throwable;

#[Signature('ark:backup {--keep=7 : Anzahl der Sicherungen, die erhalten bleiben} {--before-update : Nur sichern, wenn eine Anpassung der Datenbank ansteht}')]
#[Description('Sichert Datenbank und Anwendungsschlüssel in einen eigenen Ordner, auch im laufenden Betrieb.')]
class BackupDatabase extends Command
{
    private const NAME = '/^ark-\d{8}-\d{6}$/';

    public function handle(): int
    {
        $connection = DB::connection();
        $database = (string) $connection->getConfig('database');

        if ($connection->getDriverName() !== 'sqlite' || ! is_file($database)) {
            $this->error(__('ark.backup.unsupported'));

            return self::FAILURE;
        }

        if ($this->option('before-update') && ! $this->hasPendingMigrations()) {
            return self::SUCCESS;
        }

        $root = config('ark.backup_path');
        $target = $root.'/ark-'.now()->format('Ymd-His');

        try {
            File::ensureDirectoryExists($target, 0700);

            // VACUUM INTO writes a consistent copy while readers and writers keep working.
            $connection->statement('VACUUM INTO '.$connection->getPdo()->quote($target.'/database.sqlite'));

            $check = new PDO('sqlite:'.$target.'/database.sqlite');
            if ($check->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
                throw new \RuntimeException('The copy did not pass the integrity check.');
            }
            $check = null;

            // In the Compose installation the key lives next to the database and belongs to it.
            $key = dirname($database).'/app.key';
            if (is_file($key)) {
                File::copy($key, $target.'/app.key');
                chmod($target.'/app.key', 0600);
            }
            chmod($target.'/database.sqlite', 0600);
        } catch (Throwable $e) {
            report($e);
            File::deleteDirectory($target);
            $this->error(__('ark.backup.failed', ['path' => $root]));

            return self::FAILURE;
        }

        $keep = max(1, (int) $this->option('keep'));
        $old = collect(File::directories($root))
            ->filter(fn (string $path) => preg_match(self::NAME, basename($path)) === 1)
            ->sort()->values()->slice(0, -$keep);
        $old->each(fn (string $path) => File::deleteDirectory($path));

        $this->info(__('ark.backup.done', ['path' => $target, 'removed' => $old->count()]));

        return self::SUCCESS;
    }

    /** A fresh installation has nothing worth keeping, and without pending changes the nightly copy is enough. */
    private function hasPendingMigrations(): bool
    {
        $migrator = app('migrator');

        if (! $migrator->repositoryExists()) {
            return false;
        }

        $files = $migrator->getMigrationFiles(array_merge($migrator->paths(), [database_path('migrations')]));

        return array_diff(array_keys($files), $migrator->getRepository()->getRan()) !== [];
    }
}
