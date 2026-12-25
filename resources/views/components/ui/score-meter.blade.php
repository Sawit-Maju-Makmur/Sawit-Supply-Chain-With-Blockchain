@props([
    'value' => 0,
    'max' => 100,
    'label' => null,
    'variant' => 'bar',
    'tone' => 'primary',
])

@php
    $safeMax = max(1, (float) $max);
    $pct = max(0, min(100, round(((float) $value / $safeMax) * 100, 1)));
    $barColor = match ($tone) {
        'warning' => '#A8670A',
        'danger' => '#B83232',
        default => '#1F7A4F',
    };
    $radius = 40;
    $circumference = 2 * pi() * $radius;
    $dash = ($pct / 100) * $circumference;
@endphp

@if ($variant === 'circle')
    <div {{ $attributes->merge(['class' => 'inline-flex flex-col items-center gap-2']) }}>
        <div class="relative w-28 h-28 flex items-center justify-center">
            <svg class="w-full h-full -rotate-90" viewBox="0 0 100 100" aria-hidden="true">
                <circle cx="50" cy="50" r="{{ $radius }}" fill="none" stroke="#DFE7E2" stroke-width="10" />
                <circle cx="50" cy="50" r="{{ $radius }}" fill="none" stroke="{{ $barColor }}" stroke-width="10"
                        stroke-linecap="round"
                        stroke-dasharray="{{ number_format($dash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}" />
            </svg>
            <span class="absolute text-headline-md text-deep tabular-nums">{{ rtrim(rtrim(number_format($pct, 1, ',', '.'), '0'), ',') }}%</span>
        </div>
        @if ($label)
            <span class="text-body-sm text-ink-muted text-center">{{ $label }}</span>
        @endif
    </div>
@else
    <div {{ $attributes->merge(['class' => 'w-full']) }}>
        @if ($label)
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="text-body-sm text-ink">{{ $label }}</span>
                <span class="text-label-md text-deep tabular-nums">{{ rtrim(rtrim(number_format($pct, 1, ',', '.'), '0'), ',') }}%</span>
            </div>
        @endif
        <div class="w-full h-2.5 rounded-full bg-border overflow-hidden" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
            <div class="h-full rounded-full transition-all" style="width: {{ $pct }}%; background-color: {{ $barColor }};"></div>
        </div>
    </div>
@endif
