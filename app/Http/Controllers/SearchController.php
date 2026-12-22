<?php

namespace App\Http\Controllers;

use App\Models\Source;
use App\Search\SearchService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request, SearchService $search): View
    {
        $query = Str::limit(Str::squish((string) $request->query('q', '')), 200, '');
        $sourceId = ctype_digit((string) $request->query('quelle')) ? (int) $request->query('quelle') : null;
        $language = preg_match('/^[a-z]{2,8}$/', (string) $request->query('sprache')) ? $request->query('sprache') : null;
        $page = max(1, min(500, (int) $request->query('seite', 1)));

        // Authorisation first: only sources a reader may see are ever searched.
        $sources = Source::query()->visibleToReaders()->orderBy('title')->get();
        $selected = $sourceId ? $sources->where('id', $sourceId)->values() : $sources;

        $groups = $query === '' ? null : $search->search($selected, $query, $language, $page);
        $paginator = null;

        if ($groups !== null && $groups->count() === 1) {
            $only = $groups->first();
            $paginator = (new LengthAwarePaginator($only->items, $only->total, SearchService::PER_PAGE, $page, [
                'path' => route('search'),
                'pageName' => 'seite',
            ]))->appends($request->only(['q', 'quelle', 'sprache']));
        }

        return view('search', [
            'query' => $query,
            'sourceId' => $sourceId,
            'language' => $language,
            'sources' => $sources,
            'languages' => $sources->pluck('language')->unique()->sort()->values(),
            'groups' => $groups,
            'paginator' => $paginator,
            'total' => $groups?->sum('total') ?? 0,
            'unavailable' => $groups?->where('unavailable', true)->map->source ?? collect(),
        ]);
    }
}
