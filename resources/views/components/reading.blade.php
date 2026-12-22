@props(['title', 'source', 'toc' => [], 'excerpt' => null, 'licenseNote' => null, 'factsheet' => null])

@php($hasToc = count($toc) > 1)
@php($hasAside = $hasToc || $factsheet)

{{--
    Shared reading view for ARK's own articles and for archive content.
    With a table of contents or a fact sheet the text gets a companion column.
    Without them the text column is centred on the page.
--}}
<div class="progress" aria-hidden="true" data-reading-progress></div>

<article data-reading class="{{ $hasAside ? 'mx-auto max-w-6xl lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] lg:grid-rows-[auto_1fr] lg:gap-x-16' : 'mx-auto max-w-[44rem]' }}">
    <header class="lg:col-start-1">
        <p class="source-chip">
            <x-monogram small :text="$source->title" />
            <span class="min-w-0 truncate">{{ $source->title }}</span>
            @if ($source->version)
                <span class="meta shrink-0">{{ __('ark.article.version') }} {{ $source->version }}</span>
            @endif
        </p>
        <h1 class="display mt-5 text-[2.5rem] [overflow-wrap:anywhere] hyphens-auto sm:text-6xl">{{ $title }}</h1>
        @if ($excerpt)
            <p class="mt-6 text-xl leading-relaxed text-muted sm:text-[1.4rem]">{{ $excerpt }}</p>
        @endif
    </header>

    @if ($hasAside)
        <aside class="mt-8 grid gap-4 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:mt-1 lg:content-start">
            @if ($hasToc)
                <nav aria-label="{{ __('ark.article.toc') }}" data-toc class="toc hidden lg:block {{ $factsheet ? '' : 'sticky top-24 max-h-[calc(100dvh-8rem)] overflow-y-auto' }}">
                    <p class="eyebrow">{{ __('ark.article.toc') }}</p>
                    <ol class="mt-3 border-l border-line">
                        @foreach ($toc as $entry)
                            <li><a href="#{{ $entry['id'] }}">{{ $entry['title'] }}</a></li>
                        @endforeach
                    </ol>
                </nav>
                <details class="card lg:hidden">
                    <summary class="flex min-h-12 cursor-pointer items-center justify-between px-5 font-semibold">
                        {{ __('ark.article.toc') }}
                        <span class="badge">{{ count($toc) }}</span>
                    </summary>
                    <ol class="border-t border-line px-5 py-2">
                        @foreach ($toc as $entry)
                            <li><a class="flex min-h-11 items-center no-underline" href="#{{ $entry['id'] }}">{{ $entry['title'] }}</a></li>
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

    <div class="mt-10 lg:col-start-1">
        <div class="article-body">{{ $slot }}</div>

        @isset($after)
            {{ $after }}
        @endisset

        <footer class="mt-14 border-t border-line pt-6 text-sm text-muted">
            @if ($licenseNote)
                <p><span class="font-semibold text-ink">{{ __('ark.article.license') }}:</span> {{ $licenseNote }}</p>
            @endif
            <p class="mt-4 flex flex-wrap gap-2">
                <a class="button button-quiet" href="{{ route('library') }}">← {{ __('ark.article.back_to_library') }}</a>
                <a class="button button-quiet" href="#inhalt">↑ {{ __('ark.article.to_top') }}</a>
            </p>
        </footer>
    </div>
</article>
