<?php

namespace App\Documents;

use App\Kiwix\KiwixClient;
use App\Kiwix\ZimDirectory;
use App\Models\Source;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Reads the text of all PDF documents of one source into the index: the PDF entries of an archive,
 * or the documents attached to a source's own articles.
 */
class DocumentIndexer
{
    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const DONE = 'done';

    public const FAILED = 'failed';

    public function __construct(private DocumentIndex $index, private PdfText $text, private KiwixClient $kiwix) {}

    public function run(Source $source): void
    {
        $book = $source->book;
        $source->forceFill(['pdf_status' => self::RUNNING])->save();

        try {
            // The worker lives for an hour. Meanwhile the hourly command may have replaced an index of an earlier layout.
            $this->index->reconnect();

            if (! $this->index->isCurrent()) {
                throw new RuntimeException('The document index has an earlier layout and has not been replaced yet.');
            }

            $this->index->forgetSource($source->id);
            $counts = $source->isArchive() ? $this->archive($source) : $this->attachments($source);
        } catch (Throwable $e) {
            report($e);
            $source->forceFill(['pdf_status' => self::FAILED])->save();

            return;
        }

        $source->forceFill([
            'pdf_status' => self::DONE,
            'pdf_indexed_book' => $book,
            'pdf_documents' => $counts[0],
            'pdf_pages' => $counts[1],
            'pdf_text_pages' => $counts[2],
        ])->save();
    }

    /**
     * @return array{int, int, int} documents, pages, pages with text
     */
    private function archive(Source $source): array
    {
        $file = config('ark.zim_path').'/'.$source->book.'.zim';
        $counts = [0, 0, 0];

        // Most archives hold no PDF at all. Their list of file types says so without reading a single entry.
        if (! is_file($file) || ! in_array('application/pdf', ZimDirectory::types($file), true)) {
            return $counts;
        }

        foreach (ZimDirectory::entries($file) as $entry) {
            if ($entry['type'] !== 'application/pdf') {
                continue;
            }

            $temporary = tempnam(sys_get_temp_dir(), 'ark-pdf-');

            try {
                $stream = $this->kiwix->stream((string) $source->book, $entry['path']);
                if ($stream['status'] !== 'ok') {
                    continue;
                }

                $target = fopen($temporary, 'wb');
                while (! $stream['body']->eof()) {
                    fwrite($target, $stream['body']->read(1 << 20));
                }
                fclose($target);

                $pages = $this->text->pages($temporary);
            } catch (PdfTextMissing $e) {
                throw $e;
            } catch (Throwable $e) {
                // One unreadable file must not cost the rest of the archive.
                report($e);

                continue;
            } finally {
                @unlink($temporary);
            }

            $counts[0]++;
            $counts[1] += count($pages);
            $counts[2] += $this->index->add($source->id, null, $entry['path'], $this->title($entry['title'], $entry['path']), $pages);
        }

        return $counts;
    }

    /**
     * @return array{int, int, int}
     */
    private function attachments(Source $source): array
    {
        $counts = [0, 0, 0];
        $disk = Storage::disk('attachments');

        // Unpublished articles are read as well. Whether a reader may find them is decided at search time.
        foreach ($source->articles()->whereNotNull('attachments')->get() as $article) {
            foreach ($article->documents() as $number => $document) {
                if (! $disk->exists($document['path'])) {
                    continue;
                }

                try {
                    $pages = $this->text->pages($disk->path($document['path']));
                } catch (PdfTextMissing $e) {
                    throw $e;
                } catch (Throwable $e) {
                    report($e);

                    continue;
                }

                $counts[0]++;
                $counts[1] += count($pages);
                // The path is the number of the document within its article, as in its public address.
                $counts[2] += $this->index->add($source->id, $article->id, (string) ($number + 1), $document['name'], $pages);
            }
        }

        return $counts;
    }

    private function title(string $title, string $path): string
    {
        $name = $title !== '' && $title !== $path ? $title : basename($path);

        return preg_replace('/\.pdf$/i', '', $name) ?: $name;
    }
}
