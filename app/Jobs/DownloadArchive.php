<?php

namespace App\Jobs;

use App\Kiwix\ArchiveDownloader;
use App\Models\ArchiveDownload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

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

        // With several downloads in the queue, the job that registers a finished archive waits
        // behind all of them. So each download first registers what its predecessors left.
        try {
            app()->call([new SyncArchiveCatalog, 'handle']);
        } catch (Throwable $exception) {
            // Registering is a courtesy here and must never stop a download.
            report($exception);
        }

        $downloader->run($download);

        if ($download->status === ArchiveDownload::DONE) {
            // Kiwix needs a moment to notice the new file.
            SyncArchiveCatalog::dispatch()->delay(now()->addSeconds(45));
        }
    }
}
