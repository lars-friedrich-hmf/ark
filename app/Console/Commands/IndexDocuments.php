<?php

namespace App\Console\Commands;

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
    public function handle(DocumentIndexer $indexer): int
    {
        // An archive is due when it has never been read or when Kiwix serves a newer version of it.
        $sources = Source::query()->where('type', Source::TYPE_ZIM)->whereNotNull('book')->get()
            ->filter(fn (Source $source) => $this->option('all') || ($source->pdf_indexed_book !== $source->book
                && ! in_array($source->pdf_status, [DocumentIndexer::QUEUED, DocumentIndexer::RUNNING], true)));

        foreach ($sources as $source) {
            if ($this->option('now')) {
                $indexer->run($source);
                $source->refresh();
                $this->line(sprintf('%s: %d PDF, %d Seiten, davon %d mit Text', $source->title, $source->pdf_documents, $source->pdf_pages, $source->pdf_text_pages));
            } else {
                IndexDocumentsJob::request($source);
            }
        }

        $this->info($sources->count().' Archiv(e) '.($this->option('now') ? 'eingelesen.' : 'zum Einlesen vorgemerkt.'));

        return self::SUCCESS;
    }
}
