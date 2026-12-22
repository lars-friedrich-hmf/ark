@php
    $version = config('ark.version');
    $date = config('ark.build_date');
    $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? \Illuminate\Support\Carbon::parse($date)->format('d.m.Y') : null;
    $newer = \App\Updates\LatestRelease::knownNewer();
@endphp
{{-- Inline styles: the stylesheet of the administration does not contain arbitrary utility classes. --}}
<footer style="padding: 0.75rem 1rem; text-align: center; font-size: 0.75rem;">
    <span style="opacity: 0.65;">
        @if ($version === '')
            {{ __('ark.version.development') }}
        @elseif ($day)
            {{ __('ark.version.built_on', ['version' => $version, 'date' => $day]) }}
        @else
            {{ __('ark.version.built', ['version' => $version]) }}
        @endif
    </span>
    @if ($newer)
        <strong style="margin-inline-start: 0.5rem;">{{ __('ark.version.newer', ['version' => $newer['version']]) }}</strong>
    @endif
</footer>
