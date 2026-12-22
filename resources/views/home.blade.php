<x-layouts.app>
    <section class="hero -mx-4 -mt-6 px-4 pb-14 pt-14 text-center sm:-mx-8 sm:-mt-10 sm:px-8 sm:pb-20 sm:pt-24">
        <div class="aurora" aria-hidden="true"></div>
        <div class="mx-auto max-w-3xl">
            <p class="status-pill"><span class="max-sm:hidden">{{ trans_choice('ark.footer.sources', $footerSourceCount, ['count' => $footerSourceCount]) }} ·</span> {{ __('ark.home.offline_ready') }}</p>
            <x-search-form hero class="mt-7 [&_.search-bar]:text-left" />
        </div>

        @if ($topics->isNotEmpty())
            <nav aria-labelledby="themen" class="mx-auto mt-8 max-w-3xl">
                <h2 id="themen" class="sr-only">{{ __('ark.home.topics') }}</h2>
                <ul class="flex flex-wrap justify-center gap-2">
                    @foreach ($topics as $topic)
                        <li>
                            <a class="chip" href="{{ route('library', ['thema' => $topic->topic]) }}">
                                {{ $topic->topic }}
                                <span class="meta" aria-label="{{ trans_choice('ark.home.articles_count', $topic->article_count, ['count' => $topic->article_count]) }}">{{ $topic->article_count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </section>

    <div class="mx-auto max-w-6xl">
        @unless ($hasContent)
            <div class="mx-auto max-w-3xl"><x-empty-state /></div>
        @endunless

        @if ($featured->isNotEmpty())
            <section aria-labelledby="schnellzugriffe">
                <h2 id="schnellzugriffe" class="section-title">{{ __('ark.home.featured') }}</h2>
                <ul class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featured as $article)
                        <li class="card"><x-article-card :article="$article" /></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($archives->isNotEmpty())
            <section class="mt-14" aria-labelledby="archive">
                <h2 id="archive" class="section-title">{{ __('ark.home.archives') }}</h2>
                <ul class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($archives as $archive)
                        <li class="card"><x-archive-card :source="$archive" description /></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>
