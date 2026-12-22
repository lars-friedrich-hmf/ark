<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Support\ArticleRenderer;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ArticleController extends Controller
{
    public function show(string $slug, ArticleRenderer $renderer): View
    {
        // Unpublished and unknown articles are indistinguishable: both are a 404.
        $article = Article::query()->visibleToReaders()->with('source')->where('slug', $slug)->firstOrFail();

        return view('articles.show', [
            'article' => $article,
            'content' => $renderer->render($article->body),
        ]);
    }

    public function document(string $slug, int $number): Response
    {
        // The same rule as for the article itself: without release there is no document either.
        $article = Article::query()->visibleToReaders()->where('slug', $slug)->firstOrFail();
        $document = $article->documents()[$number - 1] ?? null;

        abort_if($document === null || ! Storage::disk('attachments')->exists($document['path']), 404);

        return Storage::disk('attachments')->response($document['path'], $document['name'], [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
    }
}
