<?php

namespace App\Filament\Resources\Sources\Tables;

use App\Documents\DocumentIndexer;
use App\Jobs\IndexDocuments;
use App\Models\Source;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class SourcesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')
                    ->label(__('ark.admin.title'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('ark.admin.type'))
                    ->formatStateUsing(fn (string $state): string => __('ark.admin.type_'.$state)),
                TextColumn::make('language')
                    ->label(__('ark.admin.language')),
                TextColumn::make('version')
                    ->label(__('ark.admin.version')),
                TextColumn::make('articles_count')
                    ->label(__('ark.admin.article_count'))
                    ->counts('articles')
                    ->formatStateUsing(fn (int $state, Source $record): string => number_format($record->article_count ?? $state, 0, ',', '.')),
                TextColumn::make('last_verified_at')
                    ->label(__('ark.admin.last_verified_at'))
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('–'),
                TextColumn::make('pdf_status')
                    ->label(__('ark.admin.pdf_search'))
                    ->placeholder(__('ark.admin.pdf_none'))
                    ->formatStateUsing(fn (string $state, Source $record): string => $state === DocumentIndexer::DONE
                        ? ($record->pdf_documents === 0 ? __('ark.admin.pdf_none') : trans_choice('ark.admin.pdf_done', $record->pdf_documents, [
                            'count' => number_format($record->pdf_documents, 0, ',', '.'),
                            'text' => number_format($record->pdf_text_pages, 0, ',', '.'),
                            'pages' => number_format($record->pdf_pages, 0, ',', '.'),
                        ]))
                        : __('ark.admin.pdf_'.$state))
                    ->toggleable(),
                IconColumn::make('auto_update')
                    ->label(__('ark.admin.auto_update_short'))
                    ->boolean()
                    ->toggleable(),
                IconColumn::make('is_published')
                    ->label(__('ark.admin.published'))
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label(__('ark.admin.publish'))
                    ->color('success')
                    ->visible(fn (Source $record): bool => ! $record->is_published)
                    ->action(fn (Source $record) => $record->update(['is_published' => true])),
                Action::make('unpublish')
                    ->label(__('ark.admin.unpublish'))
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Source $record): bool => $record->is_published)
                    ->action(fn (Source $record) => $record->update(['is_published' => false])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('publishSelected')
                    ->label(__('ark.admin.publish_selected'))
                    ->color('success')
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records) => $records->each->update(['is_published' => true])),
                BulkAction::make('unpublishSelected')
                    ->label(__('ark.admin.unpublish_selected'))
                    ->color('warning')
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records) => $records->each->update(['is_published' => false])),
                BulkAction::make('indexDocuments')
                    ->label(__('ark.admin.pdf_index_selected'))
                    ->modalDescription(__('ark.admin.pdf_index_hint'))
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        $records->each(IndexDocuments::request(...));
                        Notification::make()->success()->title(__('ark.admin.pdf_index_started'))->send();
                    }),
                // Only archives can update themselves. Own sources in the selection stay untouched.
                BulkAction::make('enableAutoUpdate')
                    ->label(__('ark.admin.auto_update_selected'))
                    ->modalDescription(__('ark.admin.auto_update_help'))
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records) => $records->where('type', Source::TYPE_ZIM)->each->update(['auto_update' => true])),
                BulkAction::make('disableAutoUpdate')
                    ->label(__('ark.admin.auto_update_selected_off'))
                    ->color('gray')
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records) => $records->where('type', Source::TYPE_ZIM)->each->update(['auto_update' => false])),
            ]);
    }
}
