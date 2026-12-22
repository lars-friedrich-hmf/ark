<?php

namespace App\Jobs;

use App\Kiwix\ArchiveUpdater;
use App\Kiwix\KiwixClient;
use App\Kiwix\KiwixUnavailable;
use App\Kiwix\SyncCatalog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Registers freshly downloaded archives as unpublished sources. The button in the administration does the same. */
class SyncArchiveCatalog implements ShouldQueue
{
    use Queueable;

    public function handle(SyncCatalog $sync, KiwixClient $kiwix, ArchiveUpdater $updater): void
    {
        if (! $kiwix->isConfigured()) {
            return;
        }

        try {
            $sync();
            // If this was an update, Kiwix now serves the new version and the old file can go.
            $updater->removeReplacedFiles();
        } catch (KiwixUnavailable) {
            // Not fatal. "Archive suchen" can be used once Kiwix is back.
        }
    }
}
