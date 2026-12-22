<x-layouts.app :title="$article->title">
    <x-reading :title="$article->title" :source="$article->source" :toc="$content['toc']"
               :excerpt="$article->excerpt" :license-note="$article->source->license_note">
        {{ $content['html'] }}

        @if ($article->documents())
            <x-slot:after>
                <section aria-labelledby="dokumente" class="mt-12">
                    <h2 id="dokumente" class="section-title">{{ __('ark.article.documents') }}</h2>
                    <ul class="card rows mt-5">
                        @foreach ($article->documents() as $document)
                            <li>
                                <a href="{{ route('articles.document', ['slug' => $article->slug, 'number' => $loop->iteration]) }}" class="row-link items-center">
                                    <span class="monogram" style="--hue: 25" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" stroke-linecap="round"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 13h6M9 17h4"/></svg>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block break-words font-semibold leading-snug">{{ $document['name'] }}</span>
                                        <span class="meta mt-0.5 block">PDF</span>
                                    </span>
                                    <span class="go" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </x-slot:after>
        @endif
    </x-reading>
</x-layouts.app>
