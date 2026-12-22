<x-layouts.app :title="__('ark.library.title')">
    <div class="mx-auto max-w-6xl">
        <header class="max-w-3xl">
            <p class="eyebrow">{{ trans_choice('ark.footer.sources', $footerSourceCount, ['count' => $footerSourceCount]) }}</p>
            <h1 class="display mt-3 text-5xl sm:text-6xl">{{ __('ark.library.title') }}</h1>
            <p class="mt-4 text-lg text-muted sm:text-xl">{{ __('ark.library.intro') }}</p>
        </header>

        @if ($topics->isNotEmpty())
            <nav aria-label="{{ __('ark.library.topic_filter') }}" class="mt-7">
                <ul class="chip-row">
                    <li><a class="chip" href="{{ route('library') }}" @if (! $topic) aria-current="true" @endif>{{ __('ark.library.all_topics') }}</a></li>
                    @foreach ($topics as $name)
                        <li><a class="chip" href="{{ route('library', ['thema' => $name]) }}" @if ($topic === $name) aria-current="true" @endif>{{ $name }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($archives->isNotEmpty())
            <section class="mt-12" aria-labelledby="archive">
                <h2 id="archive" class="section-title">{{ __('ark.home.archives') }} <span class="badge">{{ $archives->count() }}</span></h2>
                <ul class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($archives as $archive)
                        <li class="card"><x-archive-card :source="$archive" description /></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($sources->isEmpty() && $topic)
            <p class="card mt-8 px-5 py-6">{{ __('ark.library.no_topic_results') }}</p>
        @elseif ($sources->isEmpty() && $archives->isEmpty())
            <x-empty-state />
        @endif

        @foreach ($sources as $source)
            <section class="mt-14" aria-labelledby="quelle-{{ $source->id }}">
                <div class="flex items-center gap-3.5">
                    <x-monogram :text="$source->title" />
                    <div class="min-w-0">
                        <h2 id="quelle-{{ $source->id }}" class="title text-2xl">{{ $source->title }}</h2>
                        <p class="meta">
                            {{ trans_choice('ark.home.articles_count', $source->articles->count(), ['count' => $source->articles->count()]) }}@if ($source->version) · {{ __('ark.article.version') }} {{ $source->version }}@endif
                        </p>
                    </div>
                </div>
                <ul class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($source->articles as $article)
                        <li class="card"><x-article-card :article="$article" /></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-layouts.app>
