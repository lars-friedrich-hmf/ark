<?php

namespace App\Http\Controllers;

use App\Kiwix\KiwixClient;
use App\Kiwix\KiwixUnavailable;
use App\Models\Source;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passes entries of an archive through unchanged, for the original view.
 *
 * Archive pages are foreign code and must never run with the rights of ARK's own pages.
 * There are two levels of separation:
 *
 * - Through the second address (config ark.archive_url) the browser treats the archive as a
 *   different origin. Scripts work fully there and still cannot read or change anything of ARK.
 * - On ARK's own address every answer carries a sandbox without "allow-same-origin". Scripts
 *   run without an origin. That is safe, but archives that need storage or their own
 *   navigation do not start.
 *
 * In both cases nothing may be loaded from other hosts.
 */
class ArchiveOriginalController extends Controller
{
    private const SANDBOX = 'allow-scripts allow-forms allow-modals allow-popups allow-downloads';

    /** Shown by the browser itself. Its viewer does not start inside a sandbox. */
    private const VIEWER_TYPES = ['application/pdf'];

    private const TYPES_BY_EXTENSION = [
        'css' => 'text/css', 'js' => 'text/javascript', 'mjs' => 'text/javascript', 'json' => 'application/json',
        'html' => 'text/html', 'htm' => 'text/html', 'txt' => 'text/plain', 'xml' => 'application/xml',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif', 'webp' => 'image/webp', 'ico' => 'image/x-icon',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg', 'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg',
        'pdf' => 'application/pdf', 'wasm' => 'application/wasm', 'vtt' => 'text/vtt',
    ];

    private const PASSED_HEADERS = ['Content-Type', 'Content-Length', 'Content-Range', 'Accept-Ranges', 'ETag', 'Last-Modified'];

    public static function url(Source $source, string $path = ''): string
    {
        $relative = route('archive.original', ['source' => $source->slug, 'path' => $path], absolute: false);

        // The URL helper drops a trailing slash that matters inside an archive.
        $relative .= str_ends_with($path, '/') ? '/' : '';

        return config('ark.archive_url') !== '' ? config('ark.archive_url').$relative : $relative;
    }

    /** Sandbox for the frame and for answers, depending on where the content is served from. */
    public static function sandbox(bool $separateOrigin): string
    {
        // On the second address a window opened by an archive page is a page of that address like any other:
        // HTML gets its own sandbox again with its answer, and a PDF opened that way reaches the browser's viewer,
        // which refuses to start inside a sandbox it inherited.
        return self::SANDBOX.($separateOrigin ? ' allow-same-origin allow-popups-to-escape-sandbox' : '');
    }

    public function __invoke(Request $request, string $source, KiwixClient $kiwix, string $path = ''): Response
    {
        // Unknown, unpublished and non-archive sources are indistinguishable. The answer is plain
        // text, because it may end up inside the frame of an archive.
        $source = Source::query()->visibleToReaders()
            ->where('type', Source::TYPE_ZIM)->where('slug', $source)->first();

        // The router drops a trailing slash, but inside an archive "folder/" and "folder" differ.
        $prefix = '/original/'.($source?->slug).'/';
        $path = str_starts_with($request->getPathInfo(), $prefix) ? rawurldecode(substr($request->getPathInfo(), strlen($prefix))) : $path;

        if ($source === null || preg_match('#(^|/)\.\.?(/|$)|\\\\|\x00#', $path) === 1) {
            return $this->notFound();
        }

        try {
            $entry = $kiwix->stream((string) $source->book, $path, array_filter([
                'Range' => $request->header('Range'),
                'If-None-Match' => $request->header('If-None-Match'),
            ]));
        } catch (KiwixUnavailable) {
            return response()->view('archive.unavailable', ['source' => $source], 503);
        }

        if ($entry['status'] === 'redirect') {
            // Built by hand: the URL helpers would drop a trailing slash.
            return new RedirectResponse(route('archive.original', ['source' => $source->slug], absolute: false).'/'.implode('/', array_map('rawurlencode', explode('/', $entry['path']))));
        }

        if ($entry['status'] === 'missing') {
            return $this->notFound();
        }

        $headers = collect(self::PASSED_HEADERS)
            ->mapWithKeys(fn (string $name) => [$name => $entry['headers'][$name] ?? null])
            ->filter()->all();

        $separateOrigin = (int) $request->server('SERVER_PORT') === config('ark.archive_internal_port');
        $type = strtolower(trim(explode(';', (string) ($headers['Content-Type'] ?? ''))[0]));

        // Some archives store their files without a type. Browsers refuse such a style sheet or
        // script because of "nosniff", so the type is taken from the file name instead.
        if (in_array($type, ['', 'application/octet-stream'], true)) {
            $known = self::TYPES_BY_EXTENSION[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

            if ($known !== null) {
                $headers['Content-Type'] = $type = $known;
            }
        }
        // Through the second address the content is public reading matter without any session, and
        // the frame page may be reached under another name (reverse proxy, HTTPS). Framing is only
        // restricted on ARK's own address.
        $ancestors = $separateOrigin ? 'frame-ancestors *' : "frame-ancestors 'self'";

        if (in_array($type, self::VIEWER_TYPES, true)) {
            // A sandboxed frame cannot display a PDF, so without the second address it is offered as a download there.
            $headers['Content-Disposition'] = ! $separateOrigin && $request->header('Sec-Fetch-Dest') === 'iframe' ? 'attachment' : 'inline';
            $policy = $ancestors;
        } else {
            $policy = "default-src 'self' data: blob: 'unsafe-inline' 'unsafe-eval'; form-action 'self'; base-uri 'self'; "
                .$ancestors.'; sandbox '.self::sandbox($separateOrigin);
        }

        $stream = $entry['body'];

        return response()->stream(function () use ($stream): void {
            while (! $stream->eof()) {
                echo $stream->read(64 * 1024);
                flush();
            }
        }, $entry['code'], $headers + [
            'Content-Security-Policy' => $policy,
            'X-Content-Type-Options' => 'nosniff',
            // Scripts without an origin count as foreign even for the archive's own files.
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function notFound(): Response
    {
        return response(__('ark.archive.entry_missing'), 404, ['Content-Type' => 'text/plain; charset=utf-8', 'Access-Control-Allow-Origin' => '*']);
    }
}
