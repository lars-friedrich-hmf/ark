<x-layouts.app :title="$content['title'] ?: $source->title">
    <x-reading :title="$content['title'] ?: $source->title" :source="$source" :toc="$content['toc']"
               :factsheet="$content['infobox']" :license-note="$source->license_note">
        {{ $content['html'] }}
    </x-reading>
</x-layouts.app>
