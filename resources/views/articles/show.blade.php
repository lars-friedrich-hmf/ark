<x-layouts.app :title="$article->title">
    <x-reading :title="$article->title" :source="$article->source" :toc="$content['toc']"
               :excerpt="$article->excerpt" :license-note="$article->source->license_note">
        {{ $content['html'] }}

        @if ($article->documents())
            <section aria-labelledby="dokumente" class="not-prose mt-10">
                <h2 id="dokumente">{{ __('ark.article.documents') }}</h2>
                <ul class="mt-4 grid gap-3 p-0" style="list-style: none;">
                    @foreach ($article->documents() as $document)
                        <li class="m-0 p-0">
                            <a href="{{ route('articles.document', ['slug' => $article->slug, 'number' => $loop->iteration]) }}"
                               class="card card-link flex min-h-14 items-center gap-3 px-4 py-3 no-underline">
                                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-accent"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 13h6M9 17h6"/></svg>
                                <span class="min-w-0 break-words font-semibold">{{ $document['name'] }}</span>
                                <span class="ml-auto shrink-0 text-sm text-muted">PDF</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </x-reading>
</x-layouts.app>
