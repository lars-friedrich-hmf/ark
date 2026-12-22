<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Source;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $topic = Str::limit(Str::squish((string) $request->query('thema', '')), 100, '') ?: null;

        $visible = fn ($query) => $query->where('is_published', true)
            ->when($topic, fn ($q) => $q->where('topic', $topic))
            ->orderBy('title');

        return view('library.index', [
            'topic' => $topic,
            'topics' => Article::query()->visibleToReaders()->whereNotNull('topic')
                ->distinct()->orderBy('topic')->pluck('topic'),
            'archives' => $topic ? collect() : Source::query()->visibleToReaders()
                ->where('type', Source::TYPE_ZIM)->orderBy('title')->get(),
            'sources' => Source::query()->published()
                ->whereHas('articles', $visible)
                ->with(['articles' => $visible])
                ->orderBy('title')->get(),
        ]);
    }
}
