@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'icon' => null,
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'sips-btn-secondary',
        'ghost' => 'sips-btn-ghost',
        'danger' => 'sips-btn-danger',
        default => 'sips-btn-primary',
    };
    $sizeClass = $size === 'sm' ? 'sips-btn-sm' : '';
    $classes = trim("sips-btn {$variantClass} {$sizeClass}");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $icon }}</span>
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $icon }}</span>
        @endif
        {{ $slot }}
    </button>
@endif
