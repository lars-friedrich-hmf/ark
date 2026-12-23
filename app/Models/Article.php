<?php

namespace App\Models;

use App\Jobs\IndexDocuments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['source_id', 'slug', 'title', 'topic', 'language', 'excerpt', 'body', 'is_featured', 'is_published', 'published_at', 'attachments', 'attachment_names'])]
class Article extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'attachments' => 'array',
            'attachment_names' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Files that are no longer attached, or whose article is gone, do not stay behind.
        static::updated(function (Article $article): void {
            Storage::disk('attachments')->delete(array_diff((array) $article->getOriginal('attachments'), (array) $article->attachments));
        });
        static::deleted(fn (Article $article) => Storage::disk('attachments')->delete((array) $article->attachments));

        // The text of attached documents is searchable. Read it again whenever the attachments change.
        static::saved(function (Article $article): void {
            if ($article->wasChanged('attachments') || ($article->wasRecentlyCreated && $article->attachments) || $article->wasChanged('source_id')) {
                Source::whereIn('id', array_filter([$article->source_id, $article->getOriginal('source_id')]))->get()->each(IndexDocuments::request(...));
            }
        });
        static::deleted(function (Article $article): void {
            if ($article->attachments && $article->source) {
                IndexDocuments::request($article->source);
            }
        });

        static::saving(function (Article $article): void {
            $article->search_text = self::normalize(
                $article->title.' '.$article->excerpt.' '.self::plainText((string) $article->body)
                    .' '.implode(' ', array_column($article->documents(), 'name'))
            );

            if ($article->is_published && $article->published_at === null) {
                $article->published_at = now();
            }
        });
    }

    /**
     * The attached documents in their order, each with the name the administrator uploaded it under.
     *
     * @return list<array{path: string, name: string}>
     */
    public function documents(): array
    {
        $names = (array) $this->attachment_names;

        return array_values(array_map(
            fn (string $path) => ['path' => $path, 'name' => (string) ($names[$path] ?? basename($path))],
            (array) $this->attachments,
        ));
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
