<x-layouts.app :title="$source->title" :frame="true">
    <div class="frame-bar sm:px-8">
        <a href="{{ route('library') }}" class="nav-link -ml-2 px-0" aria-label="{{ __('ark.article.back_to_library') }}" title="{{ __('ark.article.back_to_library') }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
        </a>
        <x-monogram small :text="$source->title" />
        <p class="min-w-0 flex-1 truncate">
            <span class="sr-only">{{ __('ark.archive.source') }}:</span>
            <span class="font-semibold">{{ $source->title }}</span>
            @if ($source->version)
                <span class="meta ml-2">{{ $source->version }}</span>
            @endif
        </p>
        <a href="{{ \App\Http\Controllers\ArchiveOriginalController::url($source, $path) }}" class="button button-quiet shrink-0 gap-2 max-sm:px-3">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 5h5v5M19 5l-8 8M11 7H6v11h11v-5"/></svg>
            <span class="max-sm:sr-only">{{ __('ark.archive.open_directly') }}</span>
        </a>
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
