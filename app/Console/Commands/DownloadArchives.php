<?php

namespace App\Console\Commands;

use App\Filament\Resources\ArchiveDownloads\ArchiveDownloadResource;
use App\Kiwix\CatalogUnavailable;
use App\Kiwix\RemoteCatalog;
use App\Models\ArchiveDownload;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ark:download-archives
    {archives?* : Namen aus dem Katalog, optional mit Variante, z. B. wikipedia_de_all:nopic}
    {--file= : Textdatei mit einem Namen je Zeile, Zeilen mit # sind Kommentare}
    {--dry-run : Nur anzeigen, was geladen würde}
    {--yes : Ohne Rückfrage einreihen}')]
#[Description('Reiht viele Wissensarchive aus dem Katalog auf einmal zum Download ein.')]
class DownloadArchives extends Command
{
    /** Same reserve the downloader keeps free. */
    private const RESERVE_BYTES = 200 * 1024 * 1024;

    public function handle(RemoteCatalog $catalog): int
    {
        $wanted = $this->wanted();

        if ($wanted === null) {
            return self::FAILURE;
        }

        if ($wanted === []) {
            $this->error(__('ark.bulk.nothing_given'));

            return self::FAILURE;
        }

        $entries = [];
        $problems = [];
        $rows = [];

        foreach ($wanted as $item) {
            [$name, $flavour] = array_pad(explode(':', $item, 2), 2, null);

            try {
                $versions = collect($catalog->search('', name: $name, count: 50))->where('name', $name);
            } catch (CatalogUnavailable) {
                $this->error(__('ark.downloads.catalog_failed').' '.__('ark.downloads.catalog_failed_hint'));

                return self::FAILURE;
            }

            $flavours = $versions->pluck('flavour')->unique()->values();

            if ($versions->isEmpty()) {
                $problems[] = __('ark.bulk.unknown', ['name' => $name]);

                continue;
            }

            if ($flavour === null && $flavours->count() > 1) {
                $problems[] = __('ark.bulk.choose_flavour', ['name' => $name, 'flavours' => $flavours->map(fn ($f) => $name.':'.$f)->implode(', ')]);

                continue;
            }

            $entry = $versions->where('flavour', $flavour ?? $flavours->first())->sortByDesc('version')->first();

            if ($entry === null) {
                $problems[] = __('ark.bulk.unknown_flavour', ['name' => $item, 'flavours' => $flavours->map(fn ($f) => $name.':'.$f)->implode(', ')]);

                continue;
            }

            $state = $this->stateOf($entry);
            $rows[] = [$entry['filename'], ArchiveDownloadResource::size($entry['size_bytes']), __('ark.bulk.state.'.$state)];

            if ($state === 'new') {
                $entries[$entry['filename']] = $entry;
            }
        }

        $this->table([__('ark.downloads.archive'), __('ark.downloads.size'), __('ark.downloads.status')], $rows);
        foreach ($problems as $problem) {
            $this->warn($problem);
        }

        $total = (int) collect($entries)->sum('size_bytes');
        $free = @disk_free_space(is_dir(config('ark.zim_path')) ? config('ark.zim_path') : dirname(config('ark.zim_path')));
        $this->line(__('ark.bulk.summary', [
            'count' => count($entries),
            'size' => ArchiveDownloadResource::size($total),
            'free' => $free === false ? '–' : ArchiveDownloadResource::size((int) $free),
        ]));

        if ($free !== false && $total + self::RESERVE_BYTES > $free) {
            $this->warn(__('ark.bulk.too_large'));
        }

        if ($entries === [] || $this->option('dry-run')) {
            return $problems === [] ? self::SUCCESS : self::FAILURE;
        }

        if (! $this->option('yes') && ! $this->confirm(__('ark.bulk.confirm'))) {
            return self::SUCCESS;
        }

        // Smallest first: the quick ones are readable while the large ones are still loading.
        foreach (collect($entries)->sortBy('size_bytes') as $entry) {
            ArchiveDownloadResource::start(ArchiveDownload::forEntry($entry));
        }

        $this->info(__('ark.bulk.queued', ['count' => count($entries)]));

        return $problems === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return list<string>|null
     */
    private function wanted(): ?array
    {
        $items = (array) $this->argument('archives');

        if ($file = $this->option('file')) {
            if (! is_file($file) || ! is_readable($file)) {
                $this->error(__('ark.bulk.file_missing', ['file' => $file]));

                return null;
            }

            $items = array_merge($items, file($file, FILE_IGNORE_NEW_LINES));
        }

        return collect($items)
            ->map(fn (string $line) => trim(explode('#', $line, 2)[0]))
            ->filter()->unique()->values()->all();
    }

    /**
     * @param  array{filename: string}  $entry
     */
    private function stateOf(array $entry): string
    {
        if (is_file(config('ark.zim_path').'/'.$entry['filename'])) {
            return 'present';
        }

        $download = ArchiveDownload::where('filename', $entry['filename'])->first();

        return $download?->isActive() ? 'running' : 'new';
    }
}
