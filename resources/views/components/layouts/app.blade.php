<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    {{-- Applies an explicit theme choice before the first paint. --}}
    <script>try{var t=localStorage.getItem('ark-theme');if(t==='light'||t==='dark'){document.documentElement.dataset.theme=t}}catch(e){}</script>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ ($frame ?? false) ? 'h-dvh' : 'min-h-screen' }} flex flex-col bg-bg text-ink font-sans antialiased">
    <a href="#inhalt" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-10 button">{{ __('ark.skip_to_content') }}</a>

    <header>
        <nav aria-label="{{ __('ark.nav.main') }}" class="mx-auto flex w-full max-w-7xl items-center justify-between gap-2 px-4 py-3 sm:px-8">
            <a href="{{ route('home') }}" aria-label="{{ __('ark.nav.home') }}" class="nav-link -ml-3 gap-2.5">
                <svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true">
                    <path d="M8 3h16a2 2 0 0 1 2 2v24l-10-6-10 6V5a2 2 0 0 1 2-2z" fill="var(--ark-accent)"/>
                    <path d="M9.5 17l4.5-6 3 3.5 2.5-3 3 5.5" fill="none" stroke="var(--ark-bg)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="display text-2xl tracking-wide">ARK</span>
            </a>
            <div class="flex items-center gap-1">
                @unless (request()->routeIs('home', 'search'))
                    <a href="{{ route('search') }}" class="nav-link gap-2">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                        <span class="max-sm:sr-only">{{ __('ark.search.submit') }}</span>
                    </a>
                @endunless
                <a href="{{ route('library') }}" class="nav-link" @if (request()->routeIs('library')) aria-current="page" @endif>{{ __('ark.nav.library') }}</a>
                <button type="button" x-data="themeSwitch" x-cloak @click="cycle" class="nav-link cursor-pointer gap-2"
                        :aria-label="'{{ __('ark.theme.label') }}: ' + { auto: '{{ __('ark.theme.auto') }}', light: '{{ __('ark.theme.light') }}', dark: '{{ __('ark.theme.dark') }}' }[choice]"
                        :title="'{{ __('ark.theme.label') }}: ' + { auto: '{{ __('ark.theme.auto') }}', light: '{{ __('ark.theme.light') }}', dark: '{{ __('ark.theme.dark') }}' }[choice]">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <g x-show="choice === 'light'"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5"/></g>
                        <path x-show="choice === 'dark'" d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/>
                        <g x-show="choice === 'auto'"><circle cx="12" cy="12" r="8"/><path d="M12 4a8 8 0 0 1 0 16z" fill="currentColor"/></g>
                    </svg>
                    <span class="text-sm max-sm:sr-only" x-text="{ auto: '{{ __('ark.theme.auto') }}', light: '{{ __('ark.theme.light') }}', dark: '{{ __('ark.theme.dark') }}' }[choice]"></span>
                </button>
            </div>
        </nav>
    </header>

    @if ($frame ?? false)
        {{-- A page that hands the rest of the window to a frame: no padding, no footer. --}}
        <main id="inhalt" class="flex min-h-0 flex-1 flex-col">
            {{ $slot }}
        </main>
    @else
    <main id="inhalt" class="mx-auto w-full max-w-7xl flex-1 px-4 pb-16 pt-4 sm:px-8 sm:pt-8">
        {{ $slot }}
    </main>

    <footer class="border-t border-line">
        <div class="mx-auto flex w-full max-w-7xl flex-wrap gap-x-6 gap-y-1 px-4 py-6 text-sm text-muted sm:px-8">
            <p>{{ trans_choice('ark.footer.sources', $footerSourceCount, ['count' => $footerSourceCount]) }}</p>
            @if ($footerUpdatedAt)
                <p>{{ __('ark.footer.updated', ['date' => $footerUpdatedAt->format('d.m.Y')]) }}</p>
            @endif
            <p>{{ __('ark.footer.offline') }}</p>
        </div>
    </footer>
    @endif
</body>
</html>
