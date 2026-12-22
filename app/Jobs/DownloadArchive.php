<?php

namespace App\Jobs;

use App\Kiwix\ArchiveDownloader;
use App\Models\ArchiveDownload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DownloadArchive implements ShouldQueue
{
    use Queueable;

    /** Large archives take hours on a slow line. The queue's retry_after has to stay above this. */
    public int $timeout = 86400;

    public int $tries = 1;

    public function __construct(public int $downloadId) {}

    public function handle(ArchiveDownloader $downloader): void
    {
        $download = ArchiveDownload::find($this->downloadId);

        if ($download === null || $download->status !== ArchiveDownload::QUEUED) {
            return;
        }

        $downloader->run($download);

        if ($download->status === ArchiveDownload::DONE) {
            // Kiwix needs a moment to notice the new file.
            SyncArchiveCatalog::dispatch()->delay(now()->addSeconds(45));
        }
    }
}
