<x-layouts.app :title="__('ark.library.title')">
    <div class="mx-auto max-w-5xl">
        <h1 class="display text-4xl sm:text-5xl">{{ __('ark.library.title') }}</h1>
        <p class="mt-3 text-lg text-muted">{{ __('ark.library.intro') }}</p>

        @if ($topics->isNotEmpty())
            <nav aria-label="{{ __('ark.library.topic_filter') }}" class="mt-6">
                <ul class="flex flex-wrap gap-2">
                    <li><a class="chip" href="{{ route('library') }}" @if (! $topic) aria-current="true" @endif>{{ __('ark.library.all_topics') }}</a></li>
                    @foreach ($topics as $name)
                        <li><a class="chip" href="{{ route('library', ['thema' => $name]) }}" @if ($topic === $name) aria-current="true" @endif>{{ $name }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($archives->isNotEmpty())
            <section class="mt-10" aria-labelledby="archive">
                <h2 id="archive" class="eyebrow">{{ __('ark.home.archives') }}</h2>
                <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
            <section class="mt-12" aria-labelledby="quelle-{{ $source->id }}">
                <h2 id="quelle-{{ $source->id }}" class="display text-2xl">{{ $source->title }}</h2>
                <p class="eyebrow mt-1">
                    {{ trans_choice('ark.home.articles_count', $source->articles->count(), ['count' => $source->articles->count()]) }}@if ($source->version) · {{ __('ark.article.version') }} {{ $source->version }}@endif
                </p>
                <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($source->articles as $article)
                        <li class="card"><x-article-card :article="$article" /></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-layouts.app>
