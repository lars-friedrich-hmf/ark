<?php

namespace App\Jobs;

use App\Documents\DocumentIndexer;
use App\Models\Source;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Reads the PDF documents of one source into the search index. Large collections take a while. */
class IndexDocuments implements ShouldQueue
{
    use Queueable;

    public int $timeout = 86400;

    public int $tries = 1;

    public function __construct(public int $sourceId) {}

    public static function request(Source $source): void
    {
        $source->forceFill(['pdf_status' => DocumentIndexer::QUEUED])->save();
        self::dispatch($source->id);
    }

    public function handle(DocumentIndexer $indexer): void
    {
        $source = Source::find($this->sourceId);

        if ($source !== null) {
            $indexer->run($source);
        }
    }
}
