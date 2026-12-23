<?php

namespace App\Documents;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * Full-text index over the pages of PDF documents, in a database file of its own.
 * It only ever holds copies: deleting the file loses nothing but the time to read the documents again.
 */
class DocumentIndex
{
    /** Pages shorter than this carry no prose, only a page number or a stamp. */
    public const MIN_TEXT = 40;

    private bool $ready = false;

    public function db(): ConnectionInterface
    {
        $path = (string) config('database.connections.documents.database');

        if (! $this->ready) {
            if ($path !== ':memory:' && ! is_file($path)) {
                touch($path);
            }

            $db = DB::connection('documents');
            $db->statement('create table if not exists documents (
                id integer primary key, source_id integer not null, article_id integer, path text not null,
                title text not null, pages integer not null default 0, text_pages integer not null default 0)');
            $db->statement('create index if not exists documents_source on documents (source_id)');
            $db->statement("create virtual table if not exists page_text using fts5(
                body, document_id unindexed, page unindexed, tokenize = 'unicode61 remove_diacritics 2')");
            $this->ready = true;
        }

        return DB::connection('documents');
    }

    public function forgetSource(int $sourceId): void
    {
        $ids = $this->db()->table('documents')->where('source_id', $sourceId)->pluck('id');

        foreach ($ids->chunk(500) as $chunk) {
            $this->db()->table('page_text')->whereIn('document_id', $chunk->all())->delete();
        }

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
                $this->db()->table('page_text')->insert(['body' => $body, 'document_id' => $id, 'page' => $index + 1]);
            }
        });

        return count($withText);
    }

    /**
     * Pages that contain every search word, best first. A word also matches longer words that start with it.
     *
     * @param  list<string>  $terms
     * @param  list<int>|null  $articleIds  for own sources: the articles a reader may see
     * @return array{total: int, items: list<object{document_id: int, page: int, path: string, title: string, article_id: ?int, excerpt: string}>}
     */
    public function search(int $sourceId, array $terms, int $offset, int $limit, ?array $articleIds = null): array
    {
        $match = implode(' ', array_map(fn (string $term) => '"'.str_replace('"', '', $term).'"*', $terms));

        if ($terms === [] || ($articleIds !== null && $articleIds === [])) {
            return ['total' => 0, 'items' => []];
        }

        $query = $this->db()->table('page_text')
            ->join('documents', 'documents.id', '=', 'page_text.document_id')
            ->whereRaw('page_text match ?', [$match])
            ->where('documents.source_id', $sourceId)
            ->when($articleIds !== null, fn ($q) => $q->whereIn('documents.article_id', $articleIds));

        return [
            'total' => (clone $query)->count(),
            'items' => $query
                ->selectRaw("page_text.document_id, page_text.page, documents.path, documents.title, documents.article_id, snippet(page_text, 0, '', '', ' … ', 40) as excerpt")
                ->orderByRaw('bm25(page_text)')
                ->offset($offset)->limit($limit)->get()->all(),
        ];
    }

    public function page(int $documentId, int $page): string
    {
        return (string) $this->db()->table('page_text')->where('document_id', $documentId)->where('page', $page)->value('body');
    }
}
