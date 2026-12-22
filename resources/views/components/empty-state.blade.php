<section class="card mt-10 px-6 py-10 text-center sm:px-10">
    <span class="monogram mx-auto" style="--hue: 270" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
    </span>
    <h2 class="title mt-5 text-2xl">{{ __('ark.empty.title') }}</h2>
    <p class="mx-auto mt-3 max-w-xl text-muted">{{ __('ark.empty.explanation') }}</p>
    <p class="mt-6"><a class="button" href="{{ url('/admin') }}">{{ __('ark.empty.admin_link') }}</a></p>
</section>
