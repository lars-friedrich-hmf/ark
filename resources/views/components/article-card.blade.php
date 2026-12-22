@props(['article'])

<a class="card-link" href="{{ route('articles.show', $article->slug) }}">
    @if ($article->topic)
        <span class="eyebrow block">{{ $article->topic }}</span>
    @endif
    <span class="card-title mt-1 block">{{ $article->title }}</span>
    @if ($article->excerpt)
        <span class="mt-2 block text-muted">{{ $article->excerpt }}</span>
    @endif
</a>
