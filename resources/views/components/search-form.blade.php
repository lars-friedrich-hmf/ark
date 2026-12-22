@props(['query' => '', 'hero' => false])

<form action="{{ route('search') }}" method="get" role="search" {{ $attributes }}>
    <label for="q" class="{{ $hero ? 'display block text-4xl sm:text-5xl' : 'sr-only' }}">{{ __('ark.search.label') }}</label>
    @if ($hero)
        <p class="mt-3 text-lg text-muted">{{ __('ark.home.tagline') }}</p>
    @endif
    <div class="search-bar {{ $hero ? 'mt-7' : '' }}">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="shrink-0 text-muted" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input id="q" name="q" type="search" value="{{ $query }}" maxlength="200" autocomplete="off" enterkeyhint="search"
               placeholder="{{ $hero ? __('ark.search.placeholder') : __('ark.search.label') }}">
        <button type="submit" class="button">{{ __('ark.search.submit') }}</button>
    </div>
    {{ $slot }}
</form>
