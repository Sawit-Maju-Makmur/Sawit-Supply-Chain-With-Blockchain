@props([
    'minWidth' => 'min-w-[640px]',
])

<div {{ $attributes->merge(['class' => 'bg-surface border border-border rounded-card overflow-hidden']) }}>
    @isset($toolbar)
        <div class="px-5 py-4 border-b border-border bg-surface">
            {{ $toolbar }}
        </div>
    @endisset

    <div class="overflow-x-auto">
        <table class="w-full border-collapse {{ $minWidth }}">
            @isset($head)
                <thead class="bg-table-head border-b border-border">
                    {{ $head }}
                </thead>
            @endisset
            <tbody class="divide-y divide-border bg-surface text-body-md text-ink">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="px-5 py-3.5 border-t border-border bg-surface">
            {{ $footer }}
        </div>
    @endisset
</div>
