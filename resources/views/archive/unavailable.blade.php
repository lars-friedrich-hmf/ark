<x-layouts.app :title="$source->title">
    <div class="mx-auto max-w-3xl">
        <h1 class="display text-4xl">{{ $source->title }}</h1>
        <p class="notice mt-6" role="status">{{ __('ark.archive.unavailable', ['source' => $source->title]) }}</p>
        <p class="mt-4 text-muted">{{ __('ark.archive.unavailable_hint') }}</p>
        <x-search-form class="mt-10" />
    </div>
</x-layouts.app>
