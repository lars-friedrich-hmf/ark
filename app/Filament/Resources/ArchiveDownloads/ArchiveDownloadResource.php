<?php

namespace App\Filament\Resources\ArchiveDownloads;

use App\Filament\Resources\ArchiveDownloads\Pages\ListArchiveDownloads;
use App\Jobs\DownloadArchive;
use App\Models\ArchiveDownload;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Number;

class ArchiveDownloadResource extends Resource
{
    protected static ?string $model = ArchiveDownload::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('ark.downloads.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ark.downloads.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll('3s')
            ->emptyStateHeading(__('ark.downloads.empty'))
            ->emptyStateDescription(__('ark.downloads.empty_hint'))
            ->columns([
                TextColumn::make('title')
                    ->label(__('ark.admin.title'))
                    ->description(fn (ArchiveDownload $record): string => $record->filename),
                TextColumn::make('version')
                    ->label(__('ark.admin.version'))
                    ->placeholder('–'),
                TextColumn::make('size_bytes')
                    ->label(__('ark.downloads.size'))
                    ->formatStateUsing(fn (?int $state): string => self::size($state))
                    ->placeholder('–'),
                TextColumn::make('received_bytes')
                    ->label(__('ark.downloads.progress'))
                    ->formatStateUsing(fn (ArchiveDownload $record): string => $record->percent() === null
                        ? self::size($record->received_bytes)
                        : $record->percent().' %'),
                TextColumn::make('status')
                    ->label(__('ark.downloads.status'))
                    ->badge()
                    ->formatStateUsing(fn (ArchiveDownload $record): string => __('ark.downloads.state.'.($record->isStalled() ? 'stalled' : $record->status)))
                    ->color(fn (ArchiveDownload $record): string => match (true) {
                        $record->status === ArchiveDownload::DONE => 'success',
                        $record->status === ArchiveDownload::FAILED, $record->isStalled() => 'danger',
                        $record->status === ArchiveDownload::CANCELLED => 'gray',
                        default => 'info',
                    })
                    ->description(fn (ArchiveDownload $record): ?string => match (true) {
                        $record->error !== null => __('ark.downloads.error.'.$record->error),
                        $record->status === ArchiveDownload::DONE => __('ark.downloads.done_hint'),
                        default => null,
                    })
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label(__('ark.downloads.cancel'))
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (ArchiveDownload $record): bool => $record->isActive() && $record->status !== ArchiveDownload::CANCELLING)
                    ->action(fn (ArchiveDownload $record) => self::cancel($record)),
                Action::make('restart')
                    ->label(__('ark.downloads.restart'))
                    ->visible(fn (ArchiveDownload $record): bool => $record->canRestart())
                    ->action(fn (ArchiveDownload $record) => self::start($record)),
                Action::make('remove')
                    ->label(__('ark.downloads.remove'))
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription(__('ark.downloads.remove_hint'))
                    ->visible(fn (ArchiveDownload $record): bool => ! $record->isActive())
                    ->action(function (ArchiveDownload $record): void {
                        File::delete(config('ark.zim_path').'/'.$record->filename.'.part');
                        $record->delete();
                    }),
            ]);
    }

    public static function start(ArchiveDownload $download): void
    {
        $download->forceFill(['status' => ArchiveDownload::QUEUED, 'error' => null, 'finished_at' => null])->save();
        DownloadArchive::dispatch($download->id);
    }

    public static function cancel(ArchiveDownload $download): void
    {
        // A waiting download stops at once. A running one notices the request within seconds.
        $download->forceFill(['status' => $download->status === ArchiveDownload::QUEUED
            ? ArchiveDownload::CANCELLED
            : ArchiveDownload::CANCELLING])->save();
    }

    public static function size(?int $bytes): string
    {
        return $bytes === null ? '–' : Number::fileSize($bytes, precision: $bytes >= 1024 ** 3 ? 1 : 0);
    }

    public static function getPages(): array
    {
        return ['index' => ListArchiveDownloads::route('/')];
    }
}
