@props([
    'variant' => 'full',
    'height' => null,
    'alt' => null,
])

@php
    $config = match ($variant) {
        'white' => [
            'src' => asset('images/brand/logo-white.png'),
            'width' => 847,
            'height' => 240,
            'defaultHeight' => 'h-12',
            'defaultAlt' => 'Sawit Maju Makmur',
        ],
        'mark' => [
            'src' => asset('images/brand/logo-mark.png'),
            'width' => 256,
            'height' => 218,
            'defaultHeight' => 'h-9',
            'defaultAlt' => '',
        ],
        default => [
            'src' => asset('images/brand/logo.png'),
            'width' => 847,
            'height' => 240,
            'defaultHeight' => 'h-12',
            'defaultAlt' => 'Sawit Maju Makmur',
        ],
    };

    $resolvedAlt = $alt ?? $config['defaultAlt'];
    $hasCustomHeight = preg_match('/\bh-[^\s]+/', (string) $attributes->get('class', '')) === 1;
    $heightClass = $height ?? ($hasCustomHeight ? '' : $config['defaultHeight']);
@endphp

<img
    src="{{ $config['src'] }}"
    alt="{{ $resolvedAlt }}"
    width="{{ $config['width'] }}"
    height="{{ $config['height'] }}"
    @if ($resolvedAlt === '') aria-hidden="true" @endif
    {{ $attributes->merge(['class' => trim("{$heightClass} w-auto object-contain shrink-0")]) }}
/>
