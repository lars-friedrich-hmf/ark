<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['source_id', 'slug', 'title', 'topic', 'language', 'excerpt', 'body', 'is_featured', 'is_published', 'published_at'])]
class Article extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Article $article): void {
            $article->search_text = self::normalize(
                $article->title.' '.$article->excerpt.' '.self::plainText((string) $article->body)
            );

            if ($article->is_published && $article->published_at === null) {
                $article->published_at = now();
            }
        });
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /**
     * The single rule for what a reader without an account may see.
     * Every public query has to go through this scope.
     */
    public function scopeVisibleToReaders(Builder $query): void
    {
        $query->where('articles.is_published', true)
            ->whereHas('source', fn (Builder $source) => $source->where('is_published', true));
    }

    public function isVisibleToReaders(): bool
    {
        return $this->is_published && (bool) $this->source?->is_published;
    }

    public function publish(): void
    {
        $this->update(['is_published' => true]);
    }

    public function unpublish(): void
    {
        $this->update(['is_published' => false]);
    }

    public static function normalize(string $text): string
    {
        return Str::squish(mb_strtolower($text));
    }

    public static function plainText(string $markdown): string
    {
        $text = preg_replace('/!\[([^\]]*)\]\([^)]*\)/', '$1', $markdown);
        $text = preg_replace('/\[([^\]]*)\]\([^)]*\)/', '$1', $text);
        $text = preg_replace('/^\s*\|?[\s:|-]+\|[\s:|-]*$/m', ' ', $text);
        $text = preg_replace('/[#*_`>|]+/', ' ', $text);

        return Str::squish(strip_tags($text));
    }
}
