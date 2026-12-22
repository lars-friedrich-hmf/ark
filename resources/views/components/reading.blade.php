@props(['title', 'source', 'toc' => [], 'excerpt' => null, 'licenseNote' => null, 'factsheet' => null])

@php($hasToc = count($toc) > 1)
@php($hasAside = $hasToc || $factsheet)

{{--
    Shared reading view for ARK's own articles and for archive content.
    With a table of contents or a fact sheet the text gets a companion column.
    Without them the text column is centred on the page.
--}}
<article class="{{ $hasAside ? 'mx-auto max-w-6xl lg:grid lg:grid-cols-[minmax(0,1fr)_23rem] lg:grid-rows-[auto_1fr] lg:gap-x-14' : 'mx-auto max-w-[46rem]' }}">
    <header class="lg:col-start-1">
        <p class="eyebrow">
            {{ $source->title }}@if ($source->version) · {{ __('ark.article.version') }} {{ $source->version }}@endif
        </p>
        <h1 class="display mt-2 text-4xl [overflow-wrap:anywhere] hyphens-auto sm:text-5xl">{{ $title }}</h1>
        @if ($excerpt)
            <p class="mt-5 font-serif text-xl leading-relaxed text-muted">{{ $excerpt }}</p>
        @endif
    </header>

    @if ($hasAside)
        <aside class="mt-7 grid gap-4 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:mt-2 lg:content-start">
            @if ($hasToc)
                <nav aria-label="{{ __('ark.article.toc') }}" class="hidden lg:block {{ $factsheet ? '' : 'sticky top-6' }}">
                    <p class="eyebrow">{{ __('ark.article.toc') }}</p>
                    <ol class="mt-2 grid border-l-2 border-line text-[0.95rem]">
                        @foreach ($toc as $entry)
                            <li><a class="-ml-0.5 block border-l-2 border-transparent py-1.5 pl-4 no-underline hover:border-accent" href="#{{ $entry['id'] }}">{{ $entry['title'] }}</a></li>
                        @endforeach
                    </ol>
                </nav>
                <details class="card lg:hidden">
                    <summary class="flex min-h-12 cursor-pointer items-center px-5 font-semibold">{{ __('ark.article.toc') }}</summary>
                    <ol class="border-t border-line px-5 py-2">
                        @foreach ($toc as $entry)
                            <li><a class="flex min-h-11 items-center" href="#{{ $entry['id'] }}">{{ $entry['title'] }}</a></li>
                        @endforeach
                    </ol>
                </details>
            @endif

            @if ($factsheet)
                {{-- Open beside the text on large screens, folded away above it on small ones. --}}
                <details class="card group" x-data x-init="$el.open = window.matchMedia('(min-width: 64rem)').matches">
                    <summary class="flex min-h-12 cursor-pointer items-center justify-between px-5 font-semibold lg:cursor-default lg:[&::-webkit-details-marker]:hidden lg:list-none">
                        {{ __('ark.article.factsheet') }}
                    </summary>
                    <div class="factsheet border-t border-line px-5 py-4">{{ $factsheet }}</div>
                </details>
            @endif
        </aside>
    @endif

    <div class="mt-8 lg:col-start-1">
        <div class="article-body">{{ $slot }}</div>

        <footer class="mt-12 border-t border-line pt-5 text-sm text-muted">
            @if ($licenseNote)
                <p><span class="font-semibold">{{ __('ark.article.license') }}:</span> {{ $licenseNote }}</p>
            @endif
            <p class="mt-1"><a class="inline-flex min-h-11 items-center" href="{{ route('library') }}">← {{ __('ark.article.back_to_library') }}</a></p>
        </footer>
    </div>
</article>
