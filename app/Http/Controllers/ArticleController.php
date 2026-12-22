<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Support\ArticleRenderer;
use Illuminate\View\View;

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
}
