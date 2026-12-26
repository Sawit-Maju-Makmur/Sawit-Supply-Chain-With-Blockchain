@props([
    'icon' => 'inbox',
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-10 px-4']) }}>
    <div class="w-12 h-12 rounded-card bg-canvas border border-border flex items-center justify-center text-ink-muted mb-3">
        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">{{ $icon }}</span>
    </div>
    <p class="text-label-lg text-ink m-0">{{ $title }}</p>
    @if ($description)
        <p class="text-body-sm text-ink-muted mt-1 mb-0 max-w-md">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
