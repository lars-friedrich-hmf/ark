<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'filename', 'url', 'language', 'version', 'size_bytes'])]
class ArchiveDownload extends Model
{
    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const CANCELLING = 'cancelling';

    public const CANCELLED = 'cancelled';

    public const FAILED = 'failed';

    public const DONE = 'done';

    /** A running download reports progress every few seconds. Longer silence means its worker is gone. */
    private const STALE_AFTER_SECONDS = 120;

    protected $attributes = ['status' => self::QUEUED, 'received_bytes' => 0];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'received_bytes' => 'integer', 'finished_at' => 'datetime'];
    }

    /**
     * The download for an entry of the public catalog. Not saved yet.
     *
     * @param  array{title: string, flavour: string, filename: string, url: string, language: string, version: ?string, size_bytes: ?int}  $entry
     */
    public static function forEntry(array $entry): self
    {
        return self::firstOrNew(['filename' => $entry['filename']])->fill([
            'title' => $entry['title'].($entry['flavour'] !== '' ? ' ('.$entry['flavour'].')' : ''),
            'url' => $entry['url'],
            'language' => $entry['language'],
            'version' => $entry['version'],
            'size_bytes' => $entry['size_bytes'],
        ]);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::QUEUED, self::RUNNING, self::CANCELLING], true) && ! $this->isStalled();
    }

    public function isStalled(): bool
    {
        return in_array($this->status, [self::RUNNING, self::CANCELLING], true)
            && $this->updated_at?->lt(now()->subSeconds(self::STALE_AFTER_SECONDS));
    }

    public function canRestart(): bool
    {
        return in_array($this->status, [self::FAILED, self::CANCELLED], true) || $this->isStalled();
    }

    public function percent(): ?int
    {
        return $this->size_bytes ? (int) min(100, floor($this->received_bytes / $this->size_bytes * 100)) : null;
    }
}
