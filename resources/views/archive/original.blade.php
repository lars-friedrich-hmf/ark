<x-layouts.app :title="$source->title" :frame="true">
    <div class="flex items-center justify-between gap-4 border-y border-line bg-soft px-4 py-2 text-sm sm:px-8">
        <p class="min-w-0 truncate">
            <span class="eyebrow">{{ __('ark.archive.source') }}</span>
            <span class="ml-2 font-semibold">{{ $source->title }}</span>
            @if ($source->version)
                <span class="ml-2 text-muted">{{ $source->version }}</span>
            @endif
        </p>
        <a href="{{ \App\Http\Controllers\ArchiveOriginalController::url($source, $path) }}" class="shrink-0 underline">{{ __('ark.archive.open_directly') }}</a>
    </div>
    {{-- The archive's own pages may run scripts. Through the second address they are a different
         origin and need no further restriction here: every page they send carries its own sandbox,
         and the browser's PDF viewer keeps working. Without it the frame itself is the sandbox. --}}
    <iframe src="{{ \App\Http\Controllers\ArchiveOriginalController::url($source, $path) }}"
            title="{{ __('ark.archive.original_frame', ['title' => $source->title]) }}"
            @if (config('ark.archive_url') === '') sandbox="{{ \App\Http\Controllers\ArchiveOriginalController::sandbox(false) }}" @endif
            referrerpolicy="no-referrer"
            class="min-h-0 w-full flex-1 border-0 bg-white"></iframe>
</x-layouts.app>
