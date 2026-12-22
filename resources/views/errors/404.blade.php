<x-layouts.app :title="__('ark.errors.404_title')">
    <div class="hero -mx-4 -mt-6 px-4 pb-10 pt-14 text-center sm:-mx-8 sm:-mt-10 sm:px-8 sm:pt-24"><div class="mx-auto max-w-3xl">
        <div class="aurora" aria-hidden="true"></div>
        <p class="hero-title" aria-hidden="true"><em>404</em></p>
        <h1 class="title mt-6 text-3xl">{{ __('ark.errors.404_title') }}</h1>
        <p class="mt-3 text-lg text-muted">{{ __('ark.errors.404_text') }}</p>
        <x-search-form class="mt-9 text-left" />
        <p class="mt-6"><a class="button button-quiet" href="{{ route('home') }}">{{ __('ark.errors.home_link') }}</a></p>
    </div></div>
</x-layouts.app>
