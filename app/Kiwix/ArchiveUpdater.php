<?php

namespace App\Kiwix;

use App\Jobs\DownloadArchive;
use App\Models\ArchiveDownload;
use App\Models\Source;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\File;

/**
 * Keeps the archives an administrator marked for it up to date.
 *
 * A newer version is downloaded next to the current one. The old file is only removed once
 * Kiwix serves the new one, so the last readable version always stays in place.
 */
class ArchiveUpdater
{
    public function __construct(private RemoteCatalog $catalog) {}

    public function hasWork(): bool
    {
        return $this->sources()->isNotEmpty();
    }

    /**
     * Asks the public catalog and queues a download for every newer version.
     *
     * @return int number of downloads started
     *
     * @throws CatalogUnavailable
     */
    public function queueNewVersions(): int
    {
        $started = 0;

        foreach ($this->sources() as $source) {
            [$name, $flavour] = array_pad(explode(':', (string) $source->external_id, 2), 2, '');

            $entry = collect($this->catalog->search('', name: $name))
                ->filter(fn (array $entry) => $entry['name'] === $name && $entry['flavour'] === $flavour)
                ->sortByDesc('version')
                ->first();

            if ($entry === null || $source->version === null || strcmp((string) $entry['version'], $source->version) <= 0) {
                continue;
            }

            if (is_file(config('ark.zim_path').'/'.$entry['filename'])) {
                continue; // already here, Kiwix only has to pick it up
            }

            $download = ArchiveDownload::forEntry($entry);

            // A cancelled download was stopped by an administrator on purpose.
            if ($download->exists && ($download->isActive() || $download->status === ArchiveDownload::CANCELLED)) {
                continue;
            }

            $download->forceFill(['status' => ArchiveDownload::QUEUED, 'error' => null, 'finished_at' => null])->save();
            DownloadArchive::dispatch($download->id);
            $started++;
        }

        return $started;
    }

    /**
     * Deletes older files of an archive once the version Kiwix serves is a newer one.
     *
     * @return int number of files removed
     */
    public function removeReplacedFiles(): int
    {
        $directory = config('ark.zim_path');
        $files = is_dir($directory) ? scandir($directory) : [];
        $removed = 0;

        foreach ($this->sources() as $source) {
            // File names end with the month of the version, e.g. "wikipedia_de_climate-change_mini_2026-10.zim".
            if (preg_match('/^(.+)_(\d{4}-\d{2})$/', (string) $source->book, $current) !== 1
                || ! is_file($directory.'/'.$source->book.'.zim')) {
                continue;
            }

            $pattern = '/^'.preg_quote($current[1], '/').'_(\d{4}-\d{2})\.zim$/';

            foreach ($files as $file) {
                if (preg_match($pattern, $file, $other) === 1 && $other[1] < $current[2] && File::delete($directory.'/'.$file)) {
                    $removed++;
                }
            }
        }

        return $removed;
    }

    /**
     * @return Collection<int, Source>
     */
    private function sources(): Collection
    {
        return Source::where('type', Source::TYPE_ZIM)->where('auto_update', true)->whereNotNull('external_id')->get();
    }
}
