<x-layouts.app>
    <div class="relative -mx-4 overflow-hidden px-4 pb-12 pt-10 sm:-mx-8 sm:px-8 sm:pb-16 sm:pt-20">
        <x-contours />
        <div class="relative mx-auto max-w-3xl text-center">
            <x-search-form hero class="[&_.search-bar]:text-left" />
        </div>
    </div>

    <div class="mx-auto max-w-5xl">
        @unless ($hasContent)
            <div class="mx-auto max-w-3xl"><x-empty-state /></div>
        @endunless

        @if ($topics->isNotEmpty())
            <section aria-labelledby="themen" class="text-center">
                <h2 id="themen" class="eyebrow">{{ __('ark.home.topics') }}</h2>
                <ul class="mt-3 flex flex-wrap justify-center gap-2">
                    @foreach ($topics as $topic)
                        <li>
                            <a class="chip gap-2" href="{{ route('library', ['thema' => $topic->topic]) }}">
                                {{ $topic->topic }}
                                <span class="text-sm text-muted" aria-label="{{ trans_choice('ark.home.articles_count', $topic->article_count, ['count' => $topic->article_count]) }}">{{ $topic->article_count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($archives->isNotEmpty())
            <section class="mt-14" aria-labelledby="archive">
                <h2 id="archive" class="eyebrow">{{ __('ark.home.archives') }}</h2>
                <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($archives as $archive)
                        <li class="card"><x-archive-card :source="$archive" description /></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($featured->isNotEmpty())
            <section class="mt-14" aria-labelledby="schnellzugriffe">
                <h2 id="schnellzugriffe" class="eyebrow">{{ __('ark.home.featured') }}</h2>
                <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featured as $article)
                        <li class="card"><x-article-card :article="$article" /></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>
