@props([
    'invalid' => false,
    'describedBy' => null,
])

<input
    @if ($invalid) aria-invalid="true" @endif
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->merge(['class' => 'sips-input']) }}
/>
