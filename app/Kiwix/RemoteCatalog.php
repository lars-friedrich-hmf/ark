<?php

namespace App\Kiwix;

use Illuminate\Support\Facades\Http;
use SimpleXMLElement;
use Throwable;

/**
 * The public catalog of the Kiwix project. This is the only place where ARK asks the internet
 * what could be downloaded, and only when an administrator searches for archives.
 *
 * Checked against https://opds.library.kiwix.org on 2026-12-22:
 *   GET /catalog/v2/entries?q=…&lang=deu&count=…   OPDS feed; each entry links a ".zim.meta4" file with its size
 *   GET /catalog/v2/entries?name=…                 all flavours of one archive, newest version only
 */
class RemoteCatalog
{
    /**
     * @return list<array{id: string, name: string, title: string, description: string, flavour: string, language: string, version: ?string, article_count: ?int, size_bytes: ?int, url: string, filename: string}>
     *
     * @throws CatalogUnavailable
     */
    public function search(string $query, ?string $language = null, int $count = 25, ?string $name = null): array
    {
        try {
            $response = Http::timeout(15)->connectTimeout(5)
                ->get(config('ark.catalog.url').'/catalog/v2/entries', array_filter([
                    'q' => trim($query),
                    'lang' => $language,
                    'name' => $name,
                    'count' => $count,
                ], fn ($value) => $value !== null && $value !== ''));

            if (! $response->successful()) {
                throw new CatalogUnavailable('The catalog answered with status '.$response->status().'.');
            }

            $xml = new SimpleXMLElement($response->body(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } catch (CatalogUnavailable $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new CatalogUnavailable('The catalog could not be reached.', previous: $e);
        }

        $entries = [];

        foreach ($xml->entry as $entry) {
            foreach ($entry->link as $link) {
                if ((string) $link['type'] !== 'application/x-zim') {
                    continue;
                }

                $url = preg_replace('/\.meta4$/', '', (string) $link['href']);
                $filename = basename((string) parse_url($url, PHP_URL_PATH));

                if (! ArchiveDownloader::isAcceptable($url, $filename)) {
                    continue;
                }

                $issued = (string) ($entry->children('http://purl.org/dc/terms/')->issued ?? '');

                $entries[] = [
                    'id' => sha1($url),
                    'name' => (string) $entry->name,
                    'title' => (string) $entry->title ?: $filename,
                    'description' => (string) $entry->summary,
                    'flavour' => (string) $entry->flavour,
                    'language' => (string) $entry->language,
                    'version' => $issued !== '' ? substr($issued, 0, 7) : null,
                    'article_count' => is_numeric((string) $entry->articleCount) ? (int) $entry->articleCount : null,
                    'size_bytes' => is_numeric((string) $link['length']) ? (int) $link['length'] : null,
                    'url' => $url,
                    'filename' => $filename,
                ];
            }
        }

        return $entries;
    }
}
