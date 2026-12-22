<?php

namespace App\Filament\Resources\Articles\Tables;

use App\Models\Article;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')
                    ->label(__('ark.admin.title'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('source.title')
                    ->label(__('ark.admin.source'))
                    ->sortable(),
                TextColumn::make('topic')
                    ->label(__('ark.admin.topic'))
                    ->toggleable(),
                IconColumn::make('is_published')
                    ->label(__('ark.admin.published'))
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label(__('ark.admin.updated_at'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label(__('ark.admin.published')),
            ])
            ->recordActions([
                Action::make('publish')
                    ->label(__('ark.admin.publish'))
                    ->color('success')
                    ->visible(fn (Article $record): bool => ! $record->is_published)
                    ->action(fn (Article $record) => $record->publish()),
                Action::make('unpublish')
                    ->label(__('ark.admin.unpublish'))
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Article $record): bool => $record->is_published)
                    ->action(fn (Article $record) => $record->unpublish()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
