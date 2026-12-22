@props(['article'])

<a class="card-link" href="{{ route('articles.show', $article->slug) }}">
    @if ($article->topic)
        <span class="eyebrow block text-warm">{{ $article->topic }}</span>
    @endif
    <span class="card-title mt-1.5 block">{{ $article->title }}</span>
    @if ($article->excerpt)
        <span class="card-text mt-2 block">{{ $article->excerpt }}</span>
    @endif
    <span class="mt-auto flex items-center justify-between gap-2 pt-4">
        <span class="flex gap-1.5">
            @if (count((array) $article->attachments) > 0)
                <span class="badge">PDF · {{ count((array) $article->attachments) }}</span>
            @endif
        </span>
        <span class="go" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
    </span>
</a>
