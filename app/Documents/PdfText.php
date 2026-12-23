<?php

namespace App\Documents;

use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Reads the text of a PDF file page by page with "pdftotext". Pages that are only a picture
 * of a page (scans without recognised text) come back empty.
 */
class PdfText
{
    /** Longer pages are cut. No page of prose is that long, but a broken file may claim to be. */
    private const PAGE_LIMIT = 20000;

    private const SECONDS_PER_FILE = 300;

    /**
     * @return list<string> one entry per page, in order
     *
     * @throws RuntimeException when the program is missing or cannot read the file
     */
    public function pages(string $file): array
    {
        $process = new Process([config('ark.pdftotext'), '-enc', 'UTF-8', '-q', $file, '-']);
        $process->setTimeout(self::SECONDS_PER_FILE);

        try {
            $process->run();
        } catch (Throwable $e) {
            throw new RuntimeException('pdftotext did not finish: '.$e->getMessage(), previous: $e);
        }

        if ($process->getExitCode() === 127) {
            throw new PdfTextMissing('pdftotext is not installed.');
        }

        if (! $process->isSuccessful()) {
            throw new RuntimeException('pdftotext failed with code '.$process->getExitCode().'.');
        }

        // Every page ends with a form feed.
        $pages = explode("\f", $process->getOutput());
        array_pop($pages);

        return array_map(
            fn (string $page) => Str::limit(Str::squish(mb_scrub($page, 'UTF-8')), self::PAGE_LIMIT, ''),
            $pages,
        );
    }
}
