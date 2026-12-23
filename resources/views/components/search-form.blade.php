@props(['query' => '', 'hero' => false])

<form action="{{ route('search') }}" method="get" role="search" {{ $attributes }}>
    @if ($hero)
        <h1 class="hero-title">{!! __('ark.home.headline') !!}</h1>
    @endif
    <label for="q" class="sr-only">{{ __('ark.search.label') }}</label>
    <div class="search-bar {{ $hero ? 'search-bar-hero mt-9' : '' }}">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="shrink-0 text-muted" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input id="q" name="q" type="search" value="{{ $query }}" maxlength="200" autocomplete="off" enterkeyhint="search"
               placeholder="{{ __('ark.search.label') }}{{ $hero ? ' – '.__('ark.search.placeholder') : '' }}">
        <button type="submit" class="button">{{ __('ark.search.submit') }}</button>
        @if ($aiEnabled ?? false)
            {{-- Rendered from the last known state, so no page waits for the model. A script asks again in the background. --}}
            <button type="submit" formaction="{{ route('ai.show') }}" class="button button-ai" data-ai-button
                    data-status="{{ route('ai.status') }}" data-unavailable="{{ __('ark.ai.unavailable_short') }}"
                    @unless ($aiAvailable) disabled title="{{ __('ark.ai.unavailable_short') }}" @endunless>
                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 2l1.9 5.6a3 3 0 0 0 1.9 1.9L21.4 11.4a.6.6 0 0 1 0 1.2l-5.6 1.9a3 3 0 0 0-1.9 1.9L12 22l-1.9-5.6a3 3 0 0 0-1.9-1.9l-5.6-1.9a.6.6 0 0 1 0-1.2l5.6-1.9a3 3 0 0 0 1.9-1.9z"/></svg>
                {{ __('ark.ai.ask') }}
            </button>
        @endif
    </div>
    {{ $slot }}
</form>
