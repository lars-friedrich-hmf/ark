<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'type', 'title', 'language', 'version', 'license_note', 'is_published', 'last_verified_at', 'external_id', 'book', 'description', 'article_count', 'auto_update', 'display'])]
class Source extends Model
{
    use HasFactory;

    public const TYPE_LOCAL = 'local';

    public const TYPE_ZIM = 'zim';

    public const DISPLAY_READER = 'reader';

    public const DISPLAY_ORIGINAL = 'original';

    protected $attributes = ['display' => self::DISPLAY_READER];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'auto_update' => 'boolean',
            'last_verified_at' => 'datetime',
        ];
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Sources a reader can actually use: released, and either an archive or holding released articles.
     */
    public function scopeVisibleToReaders(Builder $query): void
    {
        $query->where('is_published', true)->where(function (Builder $q): void {
            $q->where('type', self::TYPE_ZIM)
                ->orWhereHas('articles', fn (Builder $articles) => $articles->where('is_published', true));
        });
    }

    public function isArchive(): bool
    {
        return $this->type === self::TYPE_ZIM;
    }
}
