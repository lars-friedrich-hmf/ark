<?php

namespace App\Kiwix;

use App\Models\Source;
use Illuminate\Support\Str;

/**
 * Registers the archives Kiwix serves as sources. New archives start unpublished:
 * putting a file into a folder never releases it to readers.
 */
class SyncCatalog
{
    private const LANGUAGES = [
        'deu' => 'de', 'eng' => 'en', 'fra' => 'fr', 'spa' => 'es', 'ita' => 'it',
        'nld' => 'nl', 'pol' => 'pl', 'por' => 'pt', 'rus' => 'ru', 'tur' => 'tr',
    ];

    /** Archives built from MediaWiki read well in ARK's own layout. Everything else keeps its own pages. */
    private const READER_CATEGORIES = ['wikipedia', 'wikibooks', 'wikiversity', 'wiktionary', 'wikivoyage', 'wikinews', 'wikiquote', 'wikisource'];

    public function __construct(private KiwixClient $kiwix) {}

    /**
     * @return array{created: int, updated: int}
     *
     * @throws KiwixUnavailable
     */
    public function __invoke(): array
    {
        // Several versions of one archive may be served at once. The newest wins.
        $latest = collect($this->kiwix->catalog())
            ->sortBy('issued')
            ->keyBy(fn (array $entry) => $entry['name'].':'.$entry['flavour']);

        $created = 0;
        $updated = 0;

        foreach ($latest as $externalId => $entry) {
            $source = Source::firstOrNew(['type' => Source::TYPE_ZIM, 'external_id' => $externalId]);

            if (! $source->exists) {
                $source->slug = $this->uniqueSlug($externalId);
                $source->title = $entry['title'];
                $source->is_published = false;
                $source->display = in_array($entry['category'] ?? '', self::READER_CATEGORIES, true) ? Source::DISPLAY_READER : Source::DISPLAY_ORIGINAL;
                $created++;
            } elseif ($source->book !== $entry['book']) {
                $updated++;
            }

            $code = strtolower(trim(explode(',', $entry['language'])[0]));

            $source->fill([
                'book' => $entry['book'],
                'description' => $entry['description'] ?: null,
                'language' => self::LANGUAGES[$code] ?? (preg_match('/^[a-z]{2,8}$/', $code) ? $code : 'de'),
                'version' => $entry['issued'] ? substr($entry['issued'], 0, 7) : null,
                'article_count' => $entry['article_count'],
                'last_verified_at' => now(),
            ])->save();
        }

        return ['created' => $created, 'updated' => $updated];
    }

    private function uniqueSlug(string $externalId): string
    {
        $base = Str::slug(str_replace(['_', ':'], '-', $externalId)) ?: 'archiv';
        $slug = $base;

        for ($i = 2; Source::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
