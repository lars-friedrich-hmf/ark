<?php

namespace App\Filament\Resources\ArchiveDownloads\Pages;

use App\Filament\Resources\ArchiveDownloads\ArchiveDownloadResource;
use App\Kiwix\ArchiveDownloader;
use App\Kiwix\CatalogUnavailable;
use App\Kiwix\RemoteCatalog;
use App\Models\ArchiveDownload;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Cache;

class ListArchiveDownloads extends ListRecords
{
    protected static string $resource = ArchiveDownloadResource::class;

    private const LANGUAGES = ['deu' => 'Deutsch', 'eng' => 'English', 'fra' => 'Français', 'spa' => 'Español', 'ita' => 'Italiano'];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label(__('ark.downloads.find'))
                ->modalHeading(__('ark.downloads.find'))
                ->modalDescription(__('ark.downloads.find_hint'))
                ->modalSubmitActionLabel(__('ark.downloads.start'))
                ->schema([
                    Select::make('language')
                        ->label(__('ark.admin.language'))
                        ->options(self::LANGUAGES + ['' => __('ark.downloads.all_languages')])
                        ->default('deu')
                        ->selectablePlaceholder(false)
                        ->live(),
                    Select::make('entry')
                        ->label(__('ark.downloads.archive'))
                        ->required()
                        ->searchable()
                        ->searchPrompt(__('ark.downloads.search_prompt'))
                        ->noSearchResultsMessage(__('ark.downloads.no_results'))
                        ->getSearchResultsUsing(fn (string $search, Get $get): array => self::searchCatalog($search, $get('language')))
                        ->getOptionLabelUsing(fn (?string $value): ?string => self::label(Cache::get('ark.catalog.'.$value))),
                ])
                ->action(function (array $data): void {
                    $entry = Cache::get('ark.catalog.'.$data['entry']);

                    if (! is_array($entry) || ! ArchiveDownloader::isAcceptable($entry['url'], $entry['filename'])) {
                        Notification::make()->danger()->title(__('ark.downloads.expired'))->send();

                        return;
                    }

                    if (is_file(config('ark.zim_path').'/'.$entry['filename'])) {
                        Notification::make()->warning()->title(__('ark.downloads.exists'))->send();

                        return;
                    }

                    $download = ArchiveDownload::forEntry($entry);

                    if ($download->exists && $download->isActive()) {
                        Notification::make()->warning()->title(__('ark.downloads.already_running'))->send();

                        return;
                    }

                    ArchiveDownloadResource::start($download);

                    Notification::make()->success()
                        ->title(__('ark.downloads.started'))
                        ->body(__('ark.downloads.started_hint'))->send();
                }),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function searchCatalog(string $search, ?string $language): array
    {
        try {
            $entries = app(RemoteCatalog::class)->search($search, $language ?: null);
        } catch (CatalogUnavailable) {
            Notification::make()->danger()
                ->title(__('ark.downloads.catalog_failed'))
                ->body(__('ark.downloads.catalog_failed_hint'))->send();

            return [];
        }

        $options = [];
        foreach ($entries as $entry) {
            // The form only submits the id. The details are kept on the server until then.
            Cache::put('ark.catalog.'.$entry['id'], $entry, now()->addHour());
            $options[$entry['id']] = self::label($entry);
        }

        return $options;
    }

    private static function label(?array $entry): ?string
    {
        if ($entry === null) {
            return null;
        }

        return implode(' · ', array_filter([
            $entry['title'],
            $entry['flavour'],
            $entry['language'],
            $entry['version'],
            ArchiveDownloadResource::size($entry['size_bytes']),
        ]));
    }
}
