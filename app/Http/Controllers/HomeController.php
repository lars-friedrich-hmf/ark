<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Source;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $visible = Article::query()->visibleToReaders();

        return view('home', [
            'topics' => (clone $visible)->whereNotNull('topic')
                ->selectRaw('topic, count(*) as article_count')
                ->groupBy('topic')->orderBy('topic')->limit(6)->get(),
            'featured' => (clone $visible)->where('is_featured', true)
                ->orderBy('title')->limit(6)->get(),
            'archives' => $archives = Source::query()->visibleToReaders()
                ->where('type', Source::TYPE_ZIM)->orderBy('title')->limit(6)->get(),
            'hasContent' => $archives->isNotEmpty() || (clone $visible)->exists(),
        ]);
    }
}
