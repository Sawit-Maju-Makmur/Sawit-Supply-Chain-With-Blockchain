@props([
    'title' => null,
    'subtitle' => null,
    'padded' => true,
])

<div {{ $attributes->merge(['class' => 'bg-surface border border-border rounded-card' . ($padded ? ' p-5 sm:p-6' : '')]) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 {{ $padded ? 'pb-4 mb-4 border-b border-border' : 'px-5 sm:px-6 py-4 border-b border-border' }}">
            <div>
                @if ($title)
                    <h2 class="text-headline-sm text-deep m-0">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-body-sm text-ink-muted mt-0.5 mb-0">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</div>
