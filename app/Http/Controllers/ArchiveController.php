<?php

namespace App\Http\Controllers;

use App\Kiwix\ArchiveHtmlCleaner;
use App\Kiwix\KiwixClient;
use App\Kiwix\KiwixUnavailable;
use App\Models\Source;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ArchiveController extends Controller
{
    /** Media that may be passed through unchanged. Everything else in an archive is ignored. */
    private const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/svg+xml', 'image/avif'];

    public function show(Request $request, string $source, KiwixClient $kiwix, ArchiveHtmlCleaner $cleaner, string $path = ''): Response
    {
        // Unknown, unpublished and non-archive sources are indistinguishable: all are a 404.
        $source = Source::query()->visibleToReaders()
            ->where('type', Source::TYPE_ZIM)->where('slug', $source)->firstOrFail();

        abort_if(preg_match('#(^|/)\.\.?(/|$)|\\\\|\x00#', $path) === 1, 404);

        if ($source->display === Source::DISPLAY_ORIGINAL) {
            // The router drops a trailing slash, but inside an archive "folder/" and "folder" differ.
            $slash = $path !== '' && str_ends_with($request->getPathInfo(), '/') ? '/' : '';

            return response()->view('archive.original', ['source' => $source, 'path' => $path.$slash]);
        }

        try {
            $entry = $kiwix->entry((string) $source->book, $path);
        } catch (KiwixUnavailable) {
            return response()->view('archive.unavailable', ['source' => $source], 503);
        }

        if ($entry['status'] === 'redirect') {
            return redirect()->route('archive.show', ['source' => $source->slug, 'path' => $entry['path']]);
        }

        abort_if($entry['status'] === 'missing', 404);

        if (in_array($entry['content_type'], self::IMAGE_TYPES, true)) {
            // The sandbox keeps an SVG from running scripts if someone opens it directly.
            return response($entry['body'], 200, [
                'Content-Type' => $entry['content_type'],
                'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        // Documents and media linked from a cleaned page are handed over unchanged.
        if ($entry['content_type'] !== 'text/html') {
            return redirect()->away(ArchiveOriginalController::url($source, $path));
        }

        $content = $cleaner->clean(
            $entry['body'],
            $path,
            fn (string $target) => route('archive.show', ['source' => $source->slug, 'path' => $target], absolute: false),
        );

        return response()->view('archive.show', ['source' => $source, 'content' => $content]);
    }
}
