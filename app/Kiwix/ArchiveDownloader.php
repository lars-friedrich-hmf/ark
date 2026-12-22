<?php

namespace App\Kiwix;

use App\Models\ArchiveDownload;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Downloads one archive into the folder Kiwix reads.
 *
 * The file is written as "<name>.zim.part" and only renamed to "<name>.zim" after its SHA-256
 * matches the one published by the Kiwix project. Kiwix ignores ".part" files, so readers never
 * see a half-finished or tampered archive, and an existing older version stays in place.
 * An interrupted download keeps its partial file and continues from there on the next attempt.
 */
class ArchiveDownloader
{
    private const CHUNK_BYTES = 1024 * 1024;

    /** Space that has to remain free on the volume after the download. */
    private const RESERVE_BYTES = 200 * 1024 * 1024;

    public static function isAcceptable(string $url, string $filename): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && collect(config('ark.catalog.download_hosts'))->contains(fn (string $allowed) => $host === $allowed || str_ends_with($host, '.'.$allowed))
            && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,180}\.zim$/', $filename) === 1
            && $filename === basename((string) parse_url($url, PHP_URL_PATH));
    }

    public function run(ArchiveDownload $download): void
    {
        $directory = config('ark.zim_path');
        $target = $directory.'/'.$download->filename;
        $part = $target.'.part';

        try {
            if (! self::isAcceptable($download->url, $download->filename)) {
                throw new DownloadFailed('not_allowed');
            }

            File::ensureDirectoryExists($directory);
            if (! is_writable($directory)) {
                throw new DownloadFailed('not_writable');
            }

            $download->forceFill(['status' => ArchiveDownload::RUNNING, 'error' => null, 'finished_at' => null])->save();

            $this->requireFreeSpace($download, $directory, $part);
            $expectedHash = $this->publishedHash($download->url);
            $this->fetch($download, $part);

            if ($download->status === ArchiveDownload::CANCELLING) {
                File::delete($part);
                $this->finish($download, ArchiveDownload::CANCELLED);

                return;
            }

            if (! hash_equals($expectedHash, hash_file('sha256', $part))) {
                throw new DownloadFailed('checksum');
            }

            if (! rename($part, $target)) {
                throw new DownloadFailed('not_writable');
            }

            $download->received_bytes = filesize($target);
            $download->size_bytes = $download->received_bytes;
            $this->finish($download, ArchiveDownload::DONE);
        } catch (DownloadFailed $e) {
            if (! $e->keepPartialFile) {
                File::delete($part);
            }
            $this->finish($download, ArchiveDownload::FAILED, $e->reason);
        } catch (Throwable $e) {
            report($e);
            $this->finish($download, ArchiveDownload::FAILED, 'interrupted');
        }
    }

    private function requireFreeSpace(ArchiveDownload $download, string $directory, string $part): void
    {
        $free = @disk_free_space($directory);
        $missing = ($download->size_bytes ?? 0) - (is_file($part) ? filesize($part) : 0);

        if ($free !== false && $missing + self::RESERVE_BYTES > $free) {
            throw new DownloadFailed('disk_full', keepPartialFile: true);
        }
    }

    private function publishedHash(string $url): string
    {
        try {
            $response = Http::timeout(20)->connectTimeout(5)->get($url.'.sha256');
        } catch (Throwable) {
            throw new DownloadFailed('interrupted', keepPartialFile: true);
        }

        if (! $response->successful() || preg_match('/^([a-f0-9]{64})\b/i', trim($response->body()), $match) !== 1) {
            throw new DownloadFailed('no_checksum', keepPartialFile: true);
        }

        return strtolower($match[1]);
    }

    private function fetch(ArchiveDownload $download, string $part): void
    {
        $offset = is_file($part) ? filesize($part) : 0;

        try {
            $response = Http::timeout(0)->connectTimeout(10)
                ->withOptions(['stream' => true, 'read_timeout' => 60])
                ->withHeaders($offset > 0 ? ['Range' => 'bytes='.$offset.'-'] : [])
                ->get($download->url);
        } catch (Throwable) {
            throw new DownloadFailed('interrupted', keepPartialFile: true);
        }

        if ($response->status() === 416 && $offset > 0) {
            return; // the partial file is already complete, the checksum decides
        }

        if (! in_array($response->status(), [200, 206], true)) {
            throw new DownloadFailed('interrupted', keepPartialFile: true);
        }

        // A server that ignores the range sends the whole file again.
        $resume = $offset > 0 && $response->status() === 206;
        $received = $resume ? $offset : 0;

        // The size in the catalog is rounded. What the server announces for this transfer is exact.
        $announced = $response->header('Content-Length');
        $expected = is_numeric($announced) ? $received + (int) $announced : null;
        if ($expected !== null) {
            $download->forceFill(['size_bytes' => $expected])->save();
        }
        $file = fopen($part, $resume ? 'ab' : 'wb');
        $body = $response->toPsrResponse()->getBody();
        $lastReport = 0.0;

        try {
            while (! $body->eof()) {
                $chunk = $body->read(self::CHUNK_BYTES);

                if ($chunk !== '' && fwrite($file, $chunk) !== strlen($chunk)) {
                    throw new DownloadFailed('disk_full', keepPartialFile: true);
                }

                $received += strlen($chunk);

                if (microtime(true) - $lastReport >= 2 || $body->eof()) {
                    $lastReport = microtime(true);
                    $download->refresh();
                    $download->forceFill(['received_bytes' => $received, 'size_bytes' => $expected ?? $download->size_bytes])->save();
                    $download->touch();

                    if ($download->status === ArchiveDownload::CANCELLING) {
                        return;
                    }
                }
            }
        } catch (DownloadFailed $e) {
            throw $e;
        } catch (Throwable) {
            throw new DownloadFailed('interrupted', keepPartialFile: true);
        } finally {
            fclose($file);
        }

        if ($expected !== null && $received < $expected) {
            throw new DownloadFailed('interrupted', keepPartialFile: true);
        }
    }

    private function finish(ArchiveDownload $download, string $status, ?string $error = null): void
    {
        $download->forceFill(['status' => $status, 'error' => $error, 'finished_at' => now()])->save();
    }
}
