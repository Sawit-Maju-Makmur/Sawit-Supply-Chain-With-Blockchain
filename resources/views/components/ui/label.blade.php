@props([
    'required' => false,
])

<label {{ $attributes->merge(['class' => 'block text-label-lg text-ink mb-1.5']) }}>
    {{ $slot }}
    @if ($required)
        <span class="text-status-danger ml-0.5" aria-hidden="true">*</span>
    @endif
</label>
