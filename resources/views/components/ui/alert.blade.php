@props([
    'tone' => 'neutral',
    'title' => null,
    'icon' => null,
])

@php
    $config = match ($tone) {
        'success' => ['classes' => 'bg-status-success-bg text-status-success border-border', 'icon' => 'check_circle'],
        'warning' => ['classes' => 'bg-status-warning-bg text-status-warning border-border', 'icon' => 'warning'],
        'danger', 'error' => ['classes' => 'bg-status-danger-bg text-status-danger border-border', 'icon' => 'error'],
        default => ['classes' => 'bg-status-neutral-bg text-ink border-border', 'icon' => 'info'],
    };
    $resolvedIcon = $icon ?? $config['icon'];
@endphp

<div role="alert" {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-control border px-4 py-3 text-body-md {$config['classes']}"]) }}>
    <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5" aria-hidden="true">{{ $resolvedIcon }}</span>
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="text-label-lg m-0 mb-0.5">{{ $title }}</p>
        @endif
        <div class="text-body-md">{{ $slot }}</div>
    </div>
</div>
