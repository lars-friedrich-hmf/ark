<?php

namespace App\Console\Commands;

use App\Kiwix\ArchiveUpdater;
use App\Kiwix\CatalogUnavailable;
use App\Kiwix\KiwixClient;
use App\Kiwix\KiwixUnavailable;
use App\Kiwix\SyncCatalog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ark:update-archives')]
#[Description('Lädt neuere Fassungen der dafür markierten Wissensarchive und entfernt abgelöste Dateien.')]
class UpdateArchives extends Command
{
    public function handle(ArchiveUpdater $updater, SyncCatalog $sync, KiwixClient $kiwix): int
    {
        // Without a marked archive nothing is asked from the internet.
        if (! $updater->hasWork()) {
            $this->info(__('ark.updates.none_marked'));

            return self::SUCCESS;
        }

        if ($kiwix->isConfigured()) {
            try {
                $sync();
            } catch (KiwixUnavailable) {
                // Old files are only removed for what Kiwix is known to serve. Nothing is lost by waiting.
            }
        }

        $removed = $updater->removeReplacedFiles();

        try {
            $started = $updater->queueNewVersions();
        } catch (CatalogUnavailable) {
            $this->error(__('ark.updates.catalog_failed', ['removed' => $removed]));

            return self::FAILURE;
        }

        $this->info(__('ark.updates.done', ['started' => $started, 'removed' => $removed]));

        return self::SUCCESS;
    }
}
