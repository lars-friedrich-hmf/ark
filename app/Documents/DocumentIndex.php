<?php

namespace App\Documents;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * Full-text index over the pages of PDF documents, in a database file of its own.
 * It only ever holds copies: deleting the file loses nothing but the time to read the documents again.
 *
 * Every page carries the source it belongs to as a search word of its own ("s12"). The index can
 * then narrow a search to one source by itself. Without that, a frequent word made every query walk
 * through the hits of all sources, which took minutes with millions of pages.
 */
class DocumentIndex
{
    /** Pages shorter than this carry no prose, only a page number or a stamp. */
    public const MIN_TEXT = 40;

    /**
     * Hits are counted up to this number per source, and only up to it they are sorted by relevance.
     * Counting and sorting more would again cost time in proportion to the size of the collection.
     */
    public const COUNT_LIMIT = 5000;

    /**
     * Words are reduced to their English stem ("filters" and "filtering" both match "filter"). Matching by the
     * beginning of a word instead was measured ten times slower: it has to gather every word with that beginning.
     */
    private const SCHEMA = '2';

    private const TABLE = "fts5(body, source, document_id unindexed, page unindexed, tokenize = 'porter unicode61 remove_diacritics 2')";

    private bool $ready = false;

    public function db(): ConnectionInterface
    {
        if (! $this->ready) {
            $path = (string) config('database.connections.documents.database');

            if ($path !== ':memory:' && ! is_file($path)) {
                touch($path);
            }

            $db = DB::connection('documents');
            $db->statement('create table if not exists documents (
                id integer primary key, source_id integer not null, article_id integer, path text not null,
                title text not null, pages integer not null default 0, text_pages integer not null default 0)');
            $db->statement('create index if not exists documents_source on documents (source_id)');
            $db->statement('create table if not exists meta (key text primary key, value text)');

            // A file without pages is new and starts in the current layout. An older one waits for reset().
            if ($db->table('sqlite_master')->where('name', 'page_text')->doesntExist()) {
                $db->statement('create virtual table page_text using '.self::TABLE);
                $this->remember($db, 'schema', self::SCHEMA);
            }

            $this->ready = true;
        }

        return DB::connection('documents');
    }

    /** False for an index of an earlier layout. It is not searched; the hourly command replaces it. */
    public function isCurrent(): bool
    {
        return $this->db()->table('meta')->where('key', 'schema')->value('value') === self::SCHEMA;
    }

    /** Lets go of the file, so that a long-running process finds a replaced one. */
    public function reconnect(): void
    {
        // An index in memory, as the tests use it, would be lost with its connection, and it has no file to let go of.
        if (config('database.connections.documents.database') !== ':memory:') {
            $this->forget();
        }
    }

    /** Throws the whole index away. It only holds copies; the documents have to be read again afterwards. */
    public function reset(): void
    {
        $path = (string) config('database.connections.documents.database');
        $this->forget();

        foreach (['', '-wal', '-shm'] as $suffix) {
            if ($path !== ':memory:' && is_file($path.$suffix)) {
                unlink($path.$suffix);
            }
        }
    }

    public function forgetSource(int $sourceId): void
    {
        $this->db()->statement('delete from page_text where rowid in (select rowid from page_text where page_text match ?)', ['source : s'.$sourceId]);
        $this->db()->table('documents')->where('source_id', $sourceId)->delete();
    }

    /**
     * @param  list<string>  $pages  text of every page, in order
     * @return int number of pages that carry text
     */
    public function add(int $sourceId, ?int $articleId, string $path, string $title, array $pages): int
    {
        $withText = array_filter($pages, fn (string $page) => mb_strlen($page) >= self::MIN_TEXT);

        $this->db()->transaction(function () use ($sourceId, $articleId, $path, $title, $pages, $withText): void {
            $id = $this->db()->table('documents')->insertGetId([
                'source_id' => $sourceId, 'article_id' => $articleId, 'path' => $path, 'title' => $title,
                'pages' => count($pages), 'text_pages' => count($withText),
            ]);

            foreach ($withText as $index => $body) {
                $this->db()->table('page_text')->insert(['body' => $body, 'source' => 's'.$sourceId, 'document_id' => $id, 'page' => $index + 1]);
            }
        });

        return count($withText);
    }

    /**
     * Pages of one source that contain every search word, in any of its English word forms.
     * Up to COUNT_LIMIT hits the best come first. Beyond that the order is that of the documents.
     *
     * @param  list<string>  $terms
     * @param  list<int>|null  $articleIds  for own sources: the articles a reader may see
     * @return array{total: int, items: list<object{id: int, page: int, path: string, title: string, article_id: ?int, excerpt: string}>}
     */
    public function search(int $sourceId, array $terms, int $offset, int $limit, ?array $articleIds = null): array
    {
        $terms = array_values(array_filter(array_map(fn (string $term) => str_replace('"', '', $term), $terms), fn (string $term) => $term !== ''));

        if ($terms === [] || ! $this->isCurrent()) {
            return ['total' => 0, 'items' => []];
        }

        $match = 'body : ('.implode(' AND ', array_map(fn (string $term) => '"'.$term.'"', $terms)).') AND source : s'.$sourceId;
        $select = "select rowid as id, document_id, page, snippet(page_text, 0, '', '', ' … ', 40) as excerpt from page_text where page_text match ?";

        if ($articleIds !== null) {
            // Own sources are small: take their hits, then keep those of released articles.
            $allowed = $articleIds === [] ? [] : $this->db()->table('documents')
                ->where('source_id', $sourceId)->whereIn('article_id', $articleIds)->pluck('id')->flip()->all();
            $hits = array_values(array_filter(
                $this->db()->select($select.' order by rank limit 500', [$match]),
                fn (object $hit) => isset($allowed[$hit->document_id]),
            ));
            $total = count($hits);
            $hits = array_slice($hits, $offset, $limit);
        } else {
            $total = (int) $this->db()->scalar('select count(*) from (select rowid from page_text where page_text match ? limit '.(self::COUNT_LIMIT + 1).')', [$match]);
            $hits = $total === 0 || $limit === 0 ? [] : $this->db()->select(
                $select.($total <= self::COUNT_LIMIT ? ' order by rank' : '').' limit ? offset ?',
                [$match, $limit, $offset],
            );
            $total = min($total, self::COUNT_LIMIT);
        }

        $documents = $this->db()->table('documents')->whereIn('id', array_column($hits, 'document_id'))->get()->keyBy('id');

        foreach ($hits as $hit) {
            $document = $documents[$hit->document_id] ?? null;
            $hit->path = (string) $document?->path;
            $hit->title = (string) $document?->title;
            $hit->article_id = $document?->article_id;
        }

        return ['total' => $total, 'items' => $hits];
    }

    /** The whole text of one hit, by the id search() gave it. */
    public function page(int $id): string
    {
        return (string) $this->db()->scalar('select body from page_text where rowid = ?', [$id]);
    }

    private function forget(): void
    {
        DB::purge('documents');
        $this->ready = false;
    }

    private function remember(ConnectionInterface $db, string $key, string $value): void
    {
        $db->statement('insert into meta (key, value) values (?, ?) on conflict (key) do update set value = excluded.value', [$key, $value]);
    }
}
