@props([
    'formAction',
    'title' => 'Scan kode QR batch',
    'description' => 'Arahkan kamera ke QR panen untuk membuka detail batch. Setelah batch tiba di mill, Anda dapat mencatat penerimaan dan lokasi scan.',
    'tokenInputName' => 'token',
    'tokenInputId' => 'qr-token',
    'tokenLabel' => 'Atau masukkan kode verifikasi',
    'tokenPlaceholder' => 'Contoh: 4827-1093',
    'tokenHint' => 'Kode 8 digit tercetak di bawah QR pada label panen.',
    'submitLabel' => 'Buka Batch',
    'appUrl' => config('app.url'),
    'allowedPaths' => ['/verifikasi-panen/', '/eksportir/verifikasi-panen/'],
])

@php
    $appOrigin = null;
    if (is_string($appUrl) && $appUrl !== '') {
        $parsed = parse_url($appUrl);
        if (! empty($parsed['scheme']) && ! empty($parsed['host'])) {
            $appOrigin = $parsed['scheme'].'://'.$parsed['host'].(isset($parsed['port']) ? ':'.$parsed['port'] : '');
        }
    }
@endphp

<div
    data-qr-scanner
    data-app-origin="{{ $appOrigin ?? '' }}"
    data-allowed-paths='@json($allowedPaths)'
    class="bg-surface border border-border rounded-card p-5 sm:p-6 max-w-2xl mx-auto"
>
    <div class="mb-4">
        <h2 class="text-headline-sm text-deep m-0">{{ $title }}</h2>
        <p class="text-body-md text-ink-muted mt-1.5 mb-0">{{ $description }}</p>
    </div>

    {{-- Kontrol Kamera & Cadangan Foto --}}
    <div class="flex flex-wrap items-center gap-2.5 mb-3">
        <button
            type="button"
            id="start-camera"
            data-qr-start
            dusk="qr-start-camera"
            class="sips-btn sips-btn-primary"
        >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">qr_code_scanner</span>
            <span>Buka Kamera</span>
        </button>

        <button
            type="button"
            id="stop-camera"
            data-qr-stop
            dusk="qr-stop-camera"
            class="sips-btn sips-btn-secondary"
            hidden
        >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">videocam_off</span>
            <span>Tutup Kamera</span>
        </button>

        <button
            type="button"
            data-qr-switch
            dusk="qr-switch-camera"
            class="sips-btn sips-btn-secondary"
            hidden
        >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">cameraswitch</span>
            <span>Ganti Kamera</span>
        </button>

        <button
            type="button"
            data-qr-flash
            dusk="qr-toggle-flash"
            aria-pressed="false"
            class="sips-btn sips-btn-secondary"
            hidden
        >
            <span class="material-symbols-outlined text-[18px]" data-qr-flash-icon aria-hidden="true">flashlight_on</span>
            <span data-qr-flash-label>Senter</span>
        </button>

        <label
            for="qr-photo-input"
            dusk="qr-photo-button"
            class="sips-btn sips-btn-secondary cursor-pointer"
        >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">photo_camera</span>
            <span>Pindai dari Foto</span>
            <input
                id="qr-photo-input"
                type="file"
                accept="image/*"
                capture="environment"
                data-qr-photo
                dusk="qr-photo-input"
                class="sr-only"
            >
        </label>
    </div>

    {{-- Pesan Status / Error Kamera --}}
    <div
        id="camera-status"
        data-qr-status
        data-tone="info"
        dusk="qr-camera-status"
        role="status"
        aria-live="polite"
        class="rounded-control border border-border bg-canvas px-3.5 py-2.5 text-body-sm text-ink-muted mb-4"
    >
        Tekan "Buka Kamera" untuk memindai QR panen, gunakan "Pindai dari Foto", atau masukkan token di bawah.
    </div>

    {{-- Area Video & Bingkai Bidik --}}
    <div
        data-qr-viewport
        hidden
        class="relative w-full overflow-hidden rounded-card bg-[#0B1F16] border border-border mb-4 aspect-[4/3] sm:aspect-video max-h-[420px]"
    >
        <video
            id="qr-camera"
            data-qr-video
            dusk="qr-camera-video"
            playsinline
            muted
            autoplay
            class="w-full h-full object-cover"
        ></video>

        {{-- Overlay Area Bidik --}}
        <div class="pointer-events-none absolute inset-0 flex items-center justify-center p-6" aria-hidden="true">
            <div class="relative w-52 h-52 sm:w-60 sm:h-60 max-w-full max-h-full">
                <span class="absolute top-0 left-0 w-7 h-7 border-t-4 border-l-4 border-[#5DB07A] rounded-tl-lg"></span>
                <span class="absolute top-0 right-0 w-7 h-7 border-t-4 border-r-4 border-[#5DB07A] rounded-tr-lg"></span>
                <span class="absolute bottom-0 left-0 w-7 h-7 border-b-4 border-l-4 border-[#5DB07A] rounded-bl-lg"></span>
                <span class="absolute bottom-0 right-0 w-7 h-7 border-b-4 border-r-4 border-[#5DB07A] rounded-br-lg"></span>
            </div>
        </div>

        <div class="pointer-events-none absolute bottom-3 inset-x-3 flex justify-center">
            <span class="rounded-full bg-[#12261C]/80 px-3 py-1 text-label-sm text-white">
                Posisikan kode QR di dalam kotak bidik
            </span>
        </div>
    </div>

    {{-- Cadangan Input Token Manual (alur & sidik jari fungsional tetap sama) --}}
    <form
        method="GET"
        action="{{ $formAction }}"
        data-qr-form
        dusk="qr-token-form"
        class="border-t border-border pt-5 mt-5"
    >
        <label for="{{ $tokenInputId }}" class="block text-label-lg text-ink mb-1">
            {{ $tokenLabel }}
        </label>
        @if (! empty($tokenHint))
            <p class="text-body-sm text-ink-muted mt-0 mb-2.5">{{ $tokenHint }}</p>
        @endif
        <div class="flex flex-col sm:flex-row gap-2.5">
            <input
                id="{{ $tokenInputId }}"
                name="{{ $tokenInputName }}"
                type="text"
                inputmode="numeric"
                value="{{ old($tokenInputName) }}"
                maxlength="300"
                required
                autocomplete="off"
                spellcheck="false"
                placeholder="{{ $tokenPlaceholder }}"
                data-qr-token-input
                dusk="qr-token-input"
                class="sips-input flex-1"
            >
            <button
                type="submit"
                dusk="qr-token-submit"
                class="sips-btn sips-btn-primary shrink-0"
            >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
                <span>{{ $submitLabel }}</span>
            </button>
        </div>
    </form>
</div>
