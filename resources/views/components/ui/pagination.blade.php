@props([
    'paginator',
    'itemLabel' => 'data',
])

@if ($paginator && $paginator->total() > 0)
    <div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3']) }}>
        <p class="text-body-sm text-ink-muted tabular-nums m-0">
            Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }} {{ $itemLabel }}
            (halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }})
        </p>

        @if ($paginator->hasPages())
            <nav class="flex items-center gap-2" aria-label="Navigasi halaman">
                @if ($paginator->previousPageUrl())
                    <x-ui.button variant="secondary" size="sm" :href="$paginator->previousPageUrl()" dusk="prev" icon="chevron_left">
                        Sebelumnya
                    </x-ui.button>
                @else
                    <x-ui.button variant="secondary" size="sm" disabled icon="chevron_left">
                        Sebelumnya
                    </x-ui.button>
                @endif

                @if ($paginator->nextPageUrl())
                    <x-ui.button variant="secondary" size="sm" :href="$paginator->nextPageUrl()" dusk="next">
                        Berikutnya
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
                    </x-ui.button>
                @else
                    <x-ui.button variant="secondary" size="sm" disabled>
                        Berikutnya
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
                    </x-ui.button>
                @endif
            </nav>
        @endif
    </div>
@endif
