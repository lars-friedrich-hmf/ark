<x-layouts.app :title="__('ark.errors.404_title')">
    <div class="mx-auto max-w-3xl">
        <h1 class="display text-4xl">{{ __('ark.errors.404_title') }}</h1>
        <p class="mt-3 text-muted">{{ __('ark.errors.404_text') }}</p>
        <p class="mt-5"><a href="{{ route('home') }}">{{ __('ark.errors.home_link') }}</a></p>
        <x-search-form class="mt-10" />
    </div>
</x-layouts.app>
