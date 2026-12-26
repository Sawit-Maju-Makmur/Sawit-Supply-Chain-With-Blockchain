@props([
    'messages' => null,
])

@php
    $items = is_array($messages) ? $messages : ($messages ? [$messages] : []);
@endphp

@if (! empty($items))
    <div {{ $attributes->merge(['class' => 'mt-1.5 space-y-0.5 text-body-sm text-status-danger', 'role' => 'alert']) }}>
        @foreach ($items as $message)
            <p class="m-0">{{ $message }}</p>
        @endforeach
    </div>
@elseif ($slot->isNotEmpty())
    <p {{ $attributes->merge(['class' => 'mt-1.5 mb-0 text-body-sm text-status-danger', 'role' => 'alert']) }}>
        {{ $slot }}
    </p>
@endif
