<x-layouts.app :title="$article->title">
    <x-reading :title="$article->title" :source="$article->source" :toc="$content['toc']"
               :excerpt="$article->excerpt" :license-note="$article->source->license_note">
        {{ $content['html'] }}
    </x-reading>
</x-layouts.app>
