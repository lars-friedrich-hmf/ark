<?php

namespace App\Console\Commands;

use App\Documents\DocumentIndex;
use App\Documents\DocumentIndexer;
use App\Jobs\IndexDocuments as IndexDocumentsJob;
use App\Models\Source;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ark:index-documents {--all : Alle Archive neu einlesen, auch bereits eingelesene} {--now : Sofort in diesem Prozess statt über den Worker}')]
#[Description('Liest den Text von PDF-Dokumenten in Archiven für die Suche ein')]
class IndexDocuments extends Command
{
    public function handle(DocumentIndexer $indexer, DocumentIndex $index): int
    {
        $rebuilt = ! $index->isCurrent();

        if ($rebuilt) {
            // The layout of the index has changed. It only holds copies, so it is thrown away and read again.
            $this->info('Der Index hat ein älteres Format. Er wird verworfen, alle PDF-Dokumente werden neu eingelesen.');
            $index->reset();
            Source::query()->update(['pdf_status' => null, 'pdf_indexed_book' => null, 'pdf_documents' => 0, 'pdf_pages' => 0, 'pdf_text_pages' => 0]);
        }

        // An archive is due when it has never been read, when Kiwix serves a newer version of it, or when the
        // index has lost its documents, for instance because the file was deleted by hand.
        $indexed = $index->db()->table('documents')->distinct()->pluck('source_id')->flip();
        $lost = fn (Source $source) => $source->pdf_documents > 0 && ! $indexed->has($source->id);

        $sources = Source::query()->where('type', Source::TYPE_ZIM)->whereNotNull('book')->get()
            ->filter(fn (Source $source) => $this->option('all') || (($source->pdf_indexed_book !== $source->book || $lost($source))
                && ! in_array($source->pdf_status, [DocumentIndexer::QUEUED, DocumentIndexer::RUNNING], true)));

        if ($rebuilt) {
            // Documents at own articles are otherwise only read when an article changes.
            $sources = $sources->concat(Source::query()->where('type', Source::TYPE_LOCAL)->get());
        }

        foreach ($sources as $source) {
            if ($this->option('now')) {
                $indexer->run($source);
                $source->refresh();
                $this->line(sprintf('%s: %d PDF, %d Seiten, davon %d mit Text', $source->title, $source->pdf_documents, $source->pdf_pages, $source->pdf_text_pages));
            } else {
                IndexDocumentsJob::request($source);
            }
        }

        $this->info($sources->count().' Quelle(n) '.($this->option('now') ? 'eingelesen.' : 'zum Einlesen vorgemerkt.'));

        return self::SUCCESS;
    }
}
