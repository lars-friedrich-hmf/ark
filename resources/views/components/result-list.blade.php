@props(['items'])

<ol class="card rows mt-4">
    @foreach ($items as $result)
        <li>
            <a class="row-link" href="{{ $result->url }}">
                <x-monogram small :text="$result->sourceTitle" class="mt-0.5" />
                <span class="min-w-0 flex-1">
                    <span class="card-title block">{{ $result->title }}</span>
                    <span class="mt-1.5 block leading-normal">{{ $result->excerpt }}</span>
                    <span class="meta mt-2 block">
                        {{ $result->sourceTitle }}@if ($result->version) · {{ __('ark.article.version') }} {{ $result->version }}@endif
                    </span>
                </span>
                <span class="go mt-0.5 max-sm:hidden" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
            </a>
        </li>
    @endforeach
</ol>
