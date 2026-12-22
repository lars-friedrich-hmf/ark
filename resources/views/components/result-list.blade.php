@props(['items'])

<ol class="mt-4 grid gap-3">
    @foreach ($items as $result)
        <li class="card">
            <a class="card-link" href="{{ $result->url }}">
                <span class="card-title block">{{ $result->title }}</span>
                <span class="mt-1.5 block">{{ $result->excerpt }}</span>
                <span class="mt-2.5 block text-sm text-muted">
                    {{ $result->sourceTitle }}@if ($result->version) · {{ __('ark.article.version') }} {{ $result->version }}@endif
                </span>
            </a>
        </li>
    @endforeach
</ol>
