@props(['source', 'description' => false])

<a class="card-link" href="{{ route('archive.show', ['source' => $source->slug]) }}">
    <span class="eyebrow block">
        @if ($source->article_count){{ trans_choice('ark.home.articles_count', $source->article_count, ['count' => number_format($source->article_count, 0, ',', '.')]) }}@endif
        @if ($source->article_count && $source->version) · @endif
        @if ($source->version){{ __('ark.article.version') }} {{ $source->version }}@endif
    </span>
    <span class="card-title mt-1 block">{{ $source->title }}</span>
    @if ($description && $source->description)
        <span class="mt-2 block text-muted">{{ $source->description }}</span>
    @endif
</a>
