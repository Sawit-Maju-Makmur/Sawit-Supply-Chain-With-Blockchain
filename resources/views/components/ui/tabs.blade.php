@props([
    'items' => [],
])

<nav {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1 border-b border-border mb-5']) }} aria-label="Tab navigasi">
    @foreach ($items as $item)
        @php $active = ! empty($item['active']); @endphp
        <a
            href="{{ $item['href'] }}"
            @if ($active) aria-current="page" @endif
            class="inline-flex items-center gap-1.5 px-4 py-2.5 text-label-lg border-b-2 transition-colors -mb-px {{ $active ? 'border-primary text-primary' : 'border-transparent text-ink-muted hover:text-ink hover:border-border' }}"
        >
            @if (! empty($item['icon']))
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $item['icon'] }}</span>
            @endif
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
    {{ $slot }}
</nav>
