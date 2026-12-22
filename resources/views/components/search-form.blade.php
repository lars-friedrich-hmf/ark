@props(['query' => '', 'hero' => false])

<form action="{{ route('search') }}" method="get" role="search" {{ $attributes }}>
    @if ($hero)
        <h1 class="hero-title">{!! __('ark.home.headline') !!}</h1>
        <p class="mx-auto mt-5 max-w-xl text-lg text-muted sm:text-xl">{{ __('ark.home.tagline') }}</p>
    @endif
    <label for="q" class="sr-only">{{ __('ark.search.label') }}</label>
    <div class="search-bar {{ $hero ? 'search-bar-hero mt-9' : '' }}">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="shrink-0 text-muted" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input id="q" name="q" type="search" value="{{ $query }}" maxlength="200" autocomplete="off" enterkeyhint="search" data-search-focus
               placeholder="{{ __('ark.search.label') }}{{ $hero ? ' – '.__('ark.search.placeholder') : '' }}">
        <kbd aria-hidden="true" class="mr-1 max-sm:hidden" title="{{ __('ark.search.shortcut') }}">/</kbd>
        <button type="submit" class="button">{{ __('ark.search.submit') }}</button>
    </div>
    {{ $slot }}
</form>
