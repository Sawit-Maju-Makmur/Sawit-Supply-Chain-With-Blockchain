@props([
    'invalid' => false,
    'describedBy' => null,
])

<textarea
    @if ($invalid) aria-invalid="true" @endif
    @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->merge(['class' => 'sips-textarea']) }}
>{{ $slot }}</textarea>
