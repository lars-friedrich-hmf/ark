<?php

namespace App\Console\Commands;

use App\Kiwix\KiwixClient;
use App\Kiwix\KiwixUnavailable;
use App\Kiwix\SyncCatalog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ark:sync-archives')]
#[Description('Sucht nach Wissensarchiven bei Kiwix. Neue Archive bleiben bis zur Freigabe unsichtbar.')]
class SyncArchives extends Command
{
    public function handle(SyncCatalog $sync, KiwixClient $kiwix): int
    {
        if (! $kiwix->isConfigured()) {
            $this->error(__('ark.admin.sync_disabled'));

            return self::FAILURE;
        }

        try {
            $result = $sync();
        } catch (KiwixUnavailable) {
            $this->error(__('ark.admin.sync_failed'));

            return self::FAILURE;
        }

        $this->info(__('ark.admin.sync_done', $result));

        return self::SUCCESS;
    }
}
