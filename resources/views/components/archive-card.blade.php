@props(['source', 'description' => false])

<a class="card-link" href="{{ route('archive.show', ['source' => $source->slug]) }}">
    <span class="flex items-start gap-3.5">
        <x-monogram :text="$source->title" />
        <span class="min-w-0 flex-1">
            <span class="card-title block">{{ $source->title }}</span>
            <span class="meta mt-1 block">
                @if ($source->article_count){{ trans_choice('ark.home.articles_count', $source->article_count, ['count' => number_format($source->article_count, 0, ',', '.')]) }}@endif
                @if ($source->article_count && $source->version) · @endif
                @if ($source->version){{ __('ark.article.version') }} {{ $source->version }}@endif
            </span>
        </span>
    </span>
    @if ($description && $source->description)
        <span class="card-text mt-3.5 block">{{ $source->description }}</span>
    @endif
    <span class="mt-auto flex items-center justify-between gap-2 pt-4">
        <span class="flex flex-wrap gap-1.5">
            @if ($source->language)
                <span class="badge">{{ Lang::has('ark.languages.'.$source->language) ? __('ark.languages.'.$source->language) : strtoupper($source->language) }}</span>
            @endif
            @if ($source->display === \App\Models\Source::DISPLAY_ORIGINAL)
                <span class="badge badge-live">{{ __('ark.archive.kind_original') }}</span>
            @endif
        </span>
        <span class="go" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
    </span>
</a>
