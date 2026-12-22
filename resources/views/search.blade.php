<x-layouts.app :title="$query !== '' ? __('ark.search.title_for', ['query' => $query]) : __('ark.search.title')">
    <div class="mx-auto max-w-4xl">
        <h1 class="sr-only">{{ __('ark.search.title') }}</h1>

        <x-search-form :query="$query">
            @if ($sources->count() > 1 || $languages->count() > 1)
                <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                    @if ($sources->count() > 1)
                        <div class="sm:flex-1">
                            <label for="quelle" class="eyebrow block">{{ __('ark.search.filter_source') }}</label>
                            <select id="quelle" name="quelle" class="field mt-1.5">
                                <option value="">{{ __('ark.search.all_sources') }}</option>
                                @foreach ($sources as $source)
                                    <option value="{{ $source->id }}" @selected($sourceId === $source->id)>{{ $source->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if ($languages->count() > 1)
                        <div class="sm:flex-1">
                            <label for="sprache" class="eyebrow block">{{ __('ark.search.filter_language') }}</label>
                            <select id="sprache" name="sprache" class="field mt-1.5">
                                <option value="">{{ __('ark.search.all_languages') }}</option>
                                @foreach ($languages as $code)
                                    <option value="{{ $code }}" @selected($language === $code)>{{ Lang::has('ark.languages.'.$code) ? __('ark.languages.'.$code) : strtoupper($code) }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <button type="submit" class="button button-quiet">{{ __('ark.search.apply_filters') }}</button>
                </div>
            @endif
        </x-search-form>

        @if ($sources->isEmpty())
            {{-- No source at all is a different situation from a search without hits. --}}
            <x-empty-state />
        @elseif ($groups === null)
            <p class="mt-10 text-center text-lg text-muted">{{ __('ark.search.prompt') }}</p>
        @else
            {{-- A source that does not answer is named. The others are still searched. --}}
            @foreach ($unavailable as $missing)
                <p class="notice mt-6" role="status">
                    {{ __($groups->count() > 1 ? 'ark.archive.unavailable_search' : 'ark.archive.unavailable', ['source' => $missing->title]) }}
                </p>
            @endforeach

            @if ($total === 0 && $unavailable->count() < $groups->count())
                <div class="card mt-8 px-6 py-8 text-center" role="status">
                    @if ($sourceId || $language)
                        <p>{{ __('ark.search.no_results_filtered') }}</p>
                        <p class="mt-2"><a href="{{ route('search', ['q' => $query]) }}">{{ __('ark.search.reset_filters') }}</a></p>
                    @else
                        <p>{{ __('ark.search.no_results') }}</p>
                    @endif
                </div>
            @elseif ($paginator)
                <section class="mt-8" aria-labelledby="treffer">
                    <h2 id="treffer" class="eyebrow" role="status">
                        {{ trans_choice('ark.search.results_count', $total, ['count' => $total]) }}
                    </h2>
                    <x-result-list :items="$paginator->items()" />
                    {{ $paginator->links('partials.pagination') }}
                </section>
            @elseif ($total > 0)
                <p class="eyebrow mt-8" role="status">
                    {{ trans_choice('ark.search.results_count', $total, ['count' => $total]) }}
                </p>
                @foreach ($groups->where('total', '>', 0) as $group)
                    <section class="mt-9" aria-labelledby="treffer-{{ $group->source->id }}">
                        <div class="flex items-center gap-3"><x-monogram small :text="$group->source->title" /><h2 id="treffer-{{ $group->source->id }}" class="title text-xl">{{ $group->source->title }}</h2><span class="badge">{{ number_format($group->total, 0, ',', '.') }}</span></div>
                        <x-result-list :items="$group->items" />
                        @if ($group->total > count($group->items))
                            <p class="mt-3">
                                <a class="inline-flex min-h-11 items-center font-semibold no-underline" href="{{ route('search', array_filter(['q' => $query, 'quelle' => $group->source->id, 'sprache' => $language])) }}">
                                    {{ __('ark.search.all_in_source', ['count' => $group->total, 'source' => $group->source->title]) }} →
                                </a>
                            </p>
                        @endif
                    </section>
                @endforeach
            @endif
        @endif
    </div>
</x-layouts.app>
