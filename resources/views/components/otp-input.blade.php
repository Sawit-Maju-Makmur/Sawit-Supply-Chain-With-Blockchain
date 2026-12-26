@props([
    'length' => 6,
    'errorMessage' => null,
    'remainingSeconds' => 0,
    'expiresMinutes' => 10,
    'remainingAttempts' => 5,
    'isActive' => true,
    'resendFormId' => 'otp-resend-form',
])

@php
    $hasError = is_string($errorMessage) && trim($errorMessage) !== '';
    $formattedClock = sprintf('%02d:%02d', intdiv(max(0, (int) $remainingSeconds), 60), max(0, (int) $remainingSeconds) % 60);
@endphp

<div data-otp-root data-otp-length="{{ $length }}" class="space-y-4">
    {{-- Input tersembunyi tunggal bernama "code" yang dikirim ke server --}}
    <input type="hidden" name="code" value="" data-otp-hidden dusk="otp-code-input">

    {{-- 6 Kotak Input Digit --}}
    <div class="space-y-2.5">
        <p class="text-center text-label-lg text-deep m-0">
            Kode Verifikasi ({{ $length }} digit)
        </p>

        <div
            role="group"
            aria-label="Kode verifikasi {{ $length }} digit"
            data-otp-boxes
            dusk="otp-boxes"
            class="otp-boxes {{ $hasError ? 'is-error otp-shake' : '' }}"
        >
            @for ($i = 1; $i <= $length; $i++)
                <input
                    id="otp-digit-{{ $i }}"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="{{ $i === 1 ? $length : 1 }}"
                    autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}"
                    aria-label="Digit {{ $i }} dari {{ $length }}"
                    @if ($hasError)
                        aria-invalid="true"
                        aria-describedby="otp-code-error"
                    @endif
                    data-otp-digit="{{ $i - 1 }}"
                    dusk="otp-digit-{{ $i }}"
                    class="otp-digit"
                >
            @endfor
        </div>

        {{-- Cadangan tanpa JavaScript --}}
        <noscript>
            <div class="mt-3 space-y-1.5">
                <label for="otp-noscript-code" class="block text-center text-body-sm font-semibold text-ink">
                    JavaScript nonaktif — masukkan {{ $length }} digit kode di bawah ini:
                </label>
                <input
                    id="otp-noscript-code"
                    name="code"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="{{ $length }}"
                    autocomplete="one-time-code"
                    placeholder="{{ str_repeat('0', $length) }}"
                    class="sips-input h-12 text-center text-xl font-bold tracking-[0.35em] tabular-nums"
                >
            </div>
        </noscript>

        {{-- Pesan Error Tepat di Bawah Kotak --}}
        <div aria-live="polite" class="min-h-[20px] text-center">
            @if ($hasError)
                <p id="otp-code-error" role="alert" dusk="otp-error" class="m-0 inline-flex items-center justify-center gap-1.5 text-body-sm font-medium text-status-danger">
                    <span class="material-symbols-outlined text-[16px] shrink-0" aria-hidden="true">error</span>
                    <span>{{ $errorMessage }}</span>
                </p>
            @endif
        </div>
    </div>

    {{-- Baris Hitung Mundur (Kiri) & Tautan Kirim Ulang (Kanan) --}}
    <div class="flex flex-col items-center justify-between gap-2 rounded-control border border-border bg-canvas px-4 py-3 text-body-sm text-ink-muted sm:flex-row">
        <p class="m-0 text-center sm:text-left">
            Sisa waktu:
            <strong
                data-otp-clock
                dusk="otp-resend-countdown"
                data-remaining="{{ max(0, (int) $remainingSeconds) }}"
                class="font-bold text-primary tabular-nums"
            >{{ $formattedClock }}</strong>
        </p>

        <p class="m-0 text-center sm:text-right">
            Belum menerima kode?
            <button
                type="submit"
                form="{{ $resendFormId }}"
                data-otp-resend-btn
                dusk="otp-resend-submit"
                @disabled($remainingSeconds > 0)
                class="otp-resend-link ml-1"
            >Kirim ulang</button>
        </p>
    </div>

    {{-- Masa Berlaku & Sisa Percobaan --}}
    <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-body-sm text-ink-muted sm:justify-between">
        <span>Kode berlaku {{ $expiresMinutes }} menit.</span>
        @if ($isActive)
            <span class="tabular-nums">Sisa percobaan: <strong class="text-ink">{{ $remainingAttempts }}</strong></span>
        @endif
    </div>

    {{-- Tombol Verifikasi Cadangan dengan Status Loading --}}
    <button
        type="submit"
        data-otp-submit
        dusk="otp-verify-submit"
        class="sips-btn sips-btn-primary w-full h-12"
    >
        <span data-otp-submit-label>Verifikasi</span>
        <span class="material-symbols-outlined text-lg" aria-hidden="true">verified</span>
    </button>
</div>
