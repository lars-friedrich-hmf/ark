@props(['text', 'small' => false])

@php
    // Two letters and a hue, both derived from the name. The same source looks the same everywhere.
    $words = preg_split('/[^\p{L}\p{N}]+/u', (string) $text, -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $letters = count($words) > 1
        ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
        : mb_substr($words[0], 0, 2);
    $hue = crc32(mb_strtolower((string) $text)) % 360;
@endphp

<span aria-hidden="true" {{ $attributes->class(['monogram', 'monogram-sm' => $small]) }} style="--hue: {{ $hue }}">{{ mb_strtoupper(mb_substr($letters, 0, 1)).mb_substr($letters, 1) }}</span>
