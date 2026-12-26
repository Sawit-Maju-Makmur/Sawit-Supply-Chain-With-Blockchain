@props([
    'name',
    'title' => null,
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{ open: false }"
    x-on:open-ui-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-ui-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-transition.opacity
        @click="open = false"
        class="fixed inset-0"
        style="background-color: rgba(18, 38, 28, 0.45);"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-transition
        class="relative z-10 w-full {{ $maxWidth }} bg-surface border border-border rounded-card shadow-level-3 p-6"
    >
        @if ($title)
            <div class="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-border">
                <h3 class="text-headline-sm text-deep m-0">{{ $title }}</h3>
                <button
                    type="button"
                    @click="open = false"
                    aria-label="Tutup dialog"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-control text-ink-muted hover:bg-canvas hover:text-ink transition-colors"
                >
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>
        @endif

        <div>
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="mt-6 pt-4 border-t border-border flex flex-wrap justify-end gap-2">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
