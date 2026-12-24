<?php

namespace App\Kiwix;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\StreamInterface;
use SimpleXMLElement;
use Throwable;

/**
 * The only place that talks to kiwix-serve. Endpoints verified against kiwix-tools 3.8.2:
 *
 *   GET /catalog/v2/entries                                  OPDS feed of all served archives
 *   GET /search?books.name=B&pattern=P&format=xml&start=&pageLength=   RSS, 400 for an unknown book
 *   GET /content/B/path                                      article or media, 302 for redirects, 404 if missing
 */
class KiwixClient
{
    public function isConfigured(): bool
    {
        return config('ark.kiwix.url') !== '';
    }

    /**
     * @return list<array{book: string, name: string, category: string, flavour: string, title: string, description: string, language: string, issued: ?string, article_count: ?int}>
     */
    public function catalog(): array
    {
        // Without a count Kiwix answers with the first ten entries only. A negative count means all.
        $xml = $this->xml($this->get('/catalog/v2/entries', ['count' => -1]));
        $entries = [];

        foreach ($xml->entry as $entry) {
            $book = null;
            foreach ($entry->link as $link) {
                if ((string) $link['type'] === 'text/html' && str_starts_with((string) $link['href'], '/content/')) {
                    $book = substr((string) $link['href'], strlen('/content/'));
                }
            }

            if ($book === null || $book === '') {
                continue;
            }

            $issued = (string) ($entry->children('http://purl.org/dc/terms/')->issued ?? '');

            $entries[] = [
                'book' => $book,
                'name' => (string) $entry->name ?: $book,
                'category' => (string) $entry->category,
                'flavour' => (string) $entry->flavour,
                'title' => (string) $entry->title ?: $book,
                'description' => (string) $entry->summary,
                'language' => (string) $entry->language,
                'issued' => $issued !== '' ? substr($issued, 0, 10) : null,
                'article_count' => is_numeric((string) $entry->articleCount) ? (int) $entry->articleCount : null,
            ];
        }

        return $entries;
    }

    /**
     * @return array{total: int, items: list<array{title: string, path: string, excerpt: string}>}
     */
    public function search(string $book, string $pattern, int $start, int $length): array
    {
        $response = $this->get('/search', [
            'books.name' => $book,
            'pattern' => $pattern,
            'format' => 'xml',
            'start' => $start,
            'pageLength' => $length,
        ], allowed: [200, 400, 404]);

        return $this->found($response, $book);
    }

    /**
     * Several searches at once. A slow disk answers one archive after the other in about the time
     * the slowest ones take together, so a few run side by side. More would only crowd out readers.
     *
     * @param  array<int|string, array{book: string, pattern: string}>  $searches
     * @return array<int|string, array{total: int, items: list<array{title: string, path: string, excerpt: string}>}|null> null: no usable answer
     */
    public function searchMany(array $searches, int $start, int $length): array
    {
        if ($searches === []) {
            return [];
        }

        if (! $this->isConfigured()) {
            return array_map(fn () => null, $searches);
        }

        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn (array $search, int|string $key) => $pool->as((string) $key)
                ->timeout(config('ark.kiwix.timeout'))->connectTimeout(2)->withoutRedirecting()
                ->get(config('ark.kiwix.url').'/search', [
                    'books.name' => $search['book'], 'pattern' => $search['pattern'], 'format' => 'xml', 'start' => $start, 'pageLength' => $length,
                ]),
            $searches, array_keys($searches),
        ), max(1, (int) config('ark.kiwix.concurrency')));

        $found = [];

        foreach ($searches as $key => $search) {
            $response = $responses[(string) $key] ?? null;

            try {
                $found[$key] = $response instanceof Response && in_array($response->status(), [200, 400, 404], true)
                    ? $this->found($response, $search['book'])
                    : null;
            } catch (KiwixUnavailable) {
                $found[$key] = null;
            }
        }

        return $found;
    }

    /**
     * @return array{total: int, items: list<array{title: string, path: string, excerpt: string}>}
     */
    private function found(Response $response, string $book): array
    {
        // Archives without a full-text index cannot be searched. That is not an outage.
        if ($response->status() !== 200) {
            return ['total' => 0, 'items' => []];
        }

        $xml = $this->xml($response);

        $prefix = '/content/'.$book.'/';
        $items = [];

        foreach ($xml->channel->item ?? [] as $item) {
            $link = (string) $item->link;
            if (! str_starts_with($link, $prefix)) {
                continue;
            }

            $items[] = [
                'title' => (string) $item->title,
                'path' => rawurldecode(substr($link, strlen($prefix))),
                'excerpt' => trim((string) $item->description),
            ];
        }

        $total = (int) ($xml->channel->children('http://a9.com/-/spec/opensearch/1.1/')->totalResults ?? 0);

        return ['total' => max($total, count($items)), 'items' => $items];
    }

    /**
     * Fetches one entry of an archive.
     *
     * @return array{status: 'ok', content_type: string, body: string}|array{status: 'redirect', path: string}|array{status: 'missing'}
     */
    public function entry(string $book, string $path): array
    {
        $response = $this->get('/content/'.rawurlencode($book).'/'.$this->encodePath($path), allowed: [200, 302, 404]);

        if ($response->status() === 404) {
            return ['status' => 'missing'];
        }

        if ($response->status() === 302) {
            $target = parse_url((string) $response->header('Location'), PHP_URL_PATH) ?: '';
            $prefix = '/content/'.rawurlencode($book).'/';

            return str_starts_with($target, $prefix)
                ? ['status' => 'redirect', 'path' => rawurldecode(substr($target, strlen($prefix)))]
                : ['status' => 'missing'];
        }

        return [
            'status' => 'ok',
            'content_type' => strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0])),
            'body' => $response->body(),
        ];
    }

    /**
     * Opens one entry of an archive without reading it into memory, for large files and partial requests.
     *
     * @param  array<string, string>  $headers
     * @return array{status: 'ok', code: int, headers: array<string, string>, body: StreamInterface}|array{status: 'redirect', path: string}|array{status: 'missing'}
     */
    public function stream(string $book, string $path, array $headers = []): array
    {
        if (! $this->isConfigured()) {
            throw new KiwixUnavailable('Kiwix is not configured.');
        }

        try {
            $response = Http::connectTimeout(2)->timeout(0)->withoutRedirecting()
                ->withOptions(['stream' => true, 'read_timeout' => 30])
                ->withHeaders($headers)
                ->get(config('ark.kiwix.url').'/content/'.rawurlencode($book).'/'.$this->encodePath($path));
        } catch (ConnectionException $e) {
            throw new KiwixUnavailable('Kiwix is not reachable.', previous: $e);
        }

        if ($response->status() === 404) {
            return ['status' => 'missing'];
        }

        if ($response->status() === 302) {
            $target = parse_url((string) $response->header('Location'), PHP_URL_PATH) ?: '';
            $prefix = '/content/'.rawurlencode($book).'/';

            return str_starts_with($target, $prefix)
                ? ['status' => 'redirect', 'path' => rawurldecode(substr($target, strlen($prefix)))]
                : ['status' => 'missing'];
        }

        if (! in_array($response->status(), [200, 206, 304, 416], true)) {
            throw new KiwixUnavailable('Kiwix answered with status '.$response->status().'.');
        }

        return [
            'status' => 'ok',
            'code' => $response->status(),
            'headers' => collect($response->headers())->map(fn (array $values) => implode(', ', $values))->all(),
            'body' => $response->toPsrResponse()->getBody(),
        ];
    }

    private function encodePath(string $path): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /**
     * @param  array<string, scalar>  $query
     * @param  list<int>  $allowed
     */
    private function get(string $path, array $query = [], array $allowed = [200]): Response
    {
        if (! $this->isConfigured()) {
            throw new KiwixUnavailable('Kiwix is not configured.');
        }

        try {
            $response = $this->http()->get(config('ark.kiwix.url').$path, $query);
        } catch (ConnectionException $e) {
            throw new KiwixUnavailable('Kiwix is not reachable.', previous: $e);
        }

        if (! in_array($response->status(), $allowed, true)) {
            throw new KiwixUnavailable('Kiwix answered with status '.$response->status().'.');
        }

        return $response;
    }

    private function http(): PendingRequest
    {
        return Http::timeout(config('ark.kiwix.timeout'))
            ->connectTimeout(2)
            ->withoutRedirecting();
    }

    private function xml(Response $response): SimpleXMLElement
    {
        try {
            return new SimpleXMLElement($response->body(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } catch (Throwable $e) {
            throw new KiwixUnavailable('Kiwix sent an unreadable answer.', previous: $e);
        }
    }
}
