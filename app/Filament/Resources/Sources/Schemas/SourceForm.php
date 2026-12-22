<?php

namespace App\Filament\Resources\Sources\Schemas;

use App\Models\Source;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SourceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('ark.admin.title'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label(__('ark.admin.slug'))
                    ->required()
                    ->maxLength(255)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true),
                TextInput::make('language')
                    ->label(__('ark.admin.language'))
                    ->required()
                    ->regex('/^[a-z]{2,8}$/')
                    ->default('de'),
                TextInput::make('version')
                    ->label(__('ark.admin.version'))
                    ->helperText(__('ark.admin.version_help'))
                    ->maxLength(50),
                TextInput::make('book')
                    ->label(__('ark.admin.book'))
                    ->disabled()
                    ->visible(fn (?Source $record): bool => (bool) $record?->isArchive()),
                Textarea::make('license_note')
                    ->label(__('ark.admin.license_note'))
                    ->rows(2)
                    ->maxLength(1000)
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->label(__('ark.admin.published'))
                    ->helperText(__('ark.admin.source_published_help')),
                Toggle::make('auto_update')
                    ->label(__('ark.admin.auto_update'))
                    ->helperText(__('ark.admin.auto_update_help'))
                    ->visible(fn (?Source $record): bool => (bool) $record?->isArchive()),
            ]);
    }
}
