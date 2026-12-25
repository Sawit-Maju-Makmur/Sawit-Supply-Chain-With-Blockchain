@props([
    'invalid' => false,
    'describedBy' => null,
])

<select
    @if ($invalid) aria-invalid="true" @endif
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->merge(['class' => 'sips-select']) }}
>
    {{ $slot }}
</select>
