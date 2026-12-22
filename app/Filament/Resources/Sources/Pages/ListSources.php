<?php

namespace App\Filament\Resources\Sources\Pages;

use App\Filament\Resources\Sources\SourceResource;
use App\Kiwix\KiwixClient;
use App\Kiwix\KiwixUnavailable;
use App\Kiwix\SyncCatalog;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListSources extends ListRecords
{
    protected static string $resource = SourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncArchives')
                ->label(__('ark.admin.sync'))
                ->color('gray')
                ->action(function (SyncCatalog $sync, KiwixClient $kiwix): void {
                    if (! $kiwix->isConfigured()) {
                        Notification::make()->warning()
                            ->title(__('ark.admin.sync_disabled'))
                            ->body(__('ark.admin.sync_failed_hint'))->send();

                        return;
                    }

                    try {
                        $result = $sync();
                    } catch (KiwixUnavailable) {
                        Notification::make()->danger()
                            ->title(__('ark.admin.sync_failed'))
                            ->body(__('ark.admin.sync_failed_hint'))->send();

                        return;
                    }

                    Notification::make()->success()
                        ->title(__('ark.admin.sync_done', $result))
                        ->body($result['created'] > 0 ? __('ark.admin.sync_done_hint') : null)->send();
                }),
            CreateAction::make(),
        ];
    }
}
