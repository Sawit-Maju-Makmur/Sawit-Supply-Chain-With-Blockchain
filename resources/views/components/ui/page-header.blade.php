@props([
    'title',
    'description' => null,
    'eyebrow' => null,
    'breadcrumbs' => [],
])

<header {{ $attributes->merge(['class' => 'flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between pb-5 mb-6 border-b border-border']) }}>
    <div class="min-w-0">
        @if (! empty($breadcrumbs))
            <nav aria-label="Breadcrumb" class="mb-2 flex flex-wrap items-center gap-1.5 text-label-md text-ink-muted">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->first)
                        <span class="material-symbols-outlined text-[14px] text-ink-muted/70" aria-hidden="true">chevron_right</span>
                    @endif
                    @if (! empty($crumb['href']) && ! $loop->last)
                        <a href="{{ $crumb['href'] }}" class="hover:text-primary transition-colors">{{ $crumb['label'] }}</a>
                    @else
                        <span class="{{ $loop->last ? 'text-ink' : '' }}">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        @if ($eyebrow)
            <p class="inline-flex items-center px-2.5 py-1 rounded-full bg-primary-soft text-primary text-label-sm uppercase mb-2 m-0">{{ $eyebrow }}</p>
        @endif

        <h1 class="text-headline-lg text-deep m-0">{{ $title }}</h1>

        @if ($description)
            <p class="text-body-md text-ink-muted mt-1 mb-0">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</header>
