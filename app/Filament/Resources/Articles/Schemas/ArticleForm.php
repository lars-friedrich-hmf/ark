<?php

namespace App\Filament\Resources\Articles\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('ark.admin.title'))
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                        if ($operation === 'create') {
                            $set('slug', Str::slug((string) $state, language: 'de'));
                        }
                    }),
                TextInput::make('slug')
                    ->label(__('ark.admin.slug'))
                    ->helperText(__('ark.admin.slug_help'))
                    ->required()
                    ->maxLength(255)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true),
                Select::make('source_id')
                    ->label(__('ark.admin.source'))
                    ->relationship('source', 'title')
                    ->required(),
                TextInput::make('topic')
                    ->label(__('ark.admin.topic'))
                    ->helperText(__('ark.admin.topic_help'))
                    ->maxLength(100),
                TextInput::make('language')
                    ->label(__('ark.admin.language'))
                    ->required()
                    ->regex('/^[a-z]{2,8}$/')
                    ->default('de'),
                Textarea::make('excerpt')
                    ->label(__('ark.admin.excerpt'))
                    ->rows(2)
                    ->maxLength(500)
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->label(__('ark.admin.body'))
                    ->helperText(__('ark.admin.body_help'))
                    ->required()
                    ->rows(18)
                    ->columnSpanFull(),
                FileUpload::make('attachments')
                    ->label(__('ark.admin.attachments'))
                    ->helperText(__('ark.admin.attachments_help'))
                    ->disk('attachments')
                    ->visibility('private')
                    ->multiple()
                    ->reorderable()
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(60 * 1024)
                    ->maxFiles(20)
                    ->storeFileNamesIn('attachment_names')
                    ->downloadable()
                    ->columnSpanFull(),
                Toggle::make('is_featured')
                    ->label(__('ark.admin.featured'))
                    ->helperText(__('ark.admin.featured_help')),
                Toggle::make('is_published')
                    ->label(__('ark.admin.published'))
                    ->helperText(__('ark.admin.published_help')),
            ]);
    }
}
