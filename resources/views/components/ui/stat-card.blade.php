@props([
    'label',
    'value',
    'meta' => null,
    'icon' => null,
    'iconTone' => 'primary',
    'valueDusk' => null,
])

@php
    $iconToneClass = match ($iconTone) {
        'warning' => 'text-status-warning bg-status-warning-bg',
        'danger' => 'text-status-danger bg-status-danger-bg',
        'neutral' => 'text-ink-muted bg-canvas',
        default => 'text-primary bg-primary-soft',
    };
@endphp

<article {{ $attributes->merge(['class' => 'bg-surface border border-border rounded-card p-5 flex flex-col justify-between gap-3']) }}>
    <div class="flex items-center justify-between gap-2">
        @if ($icon)
            <span class="w-9 h-9 rounded-inner inline-flex items-center justify-center {{ $iconToneClass }}" aria-hidden="true">
                <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
            </span>
        @else
            <span class="text-label-md uppercase text-ink-muted">{{ $label }}</span>
        @endif

        @isset($badge)
            {{ $badge }}
        @endisset
    </div>

    <div>
        <p class="text-headline-lg text-deep tabular-nums m-0" @if($valueDusk) dusk="{{ $valueDusk }}" @endif>{{ $value }}</p>
        <p class="text-body-sm text-ink-muted mt-1 mb-0">{{ $label }}</p>
        @if ($meta)
            <p class="text-label-md text-ink-muted/90 font-normal mt-1 mb-0">{{ $meta }}</p>
        @endif
    </div>
</article>
