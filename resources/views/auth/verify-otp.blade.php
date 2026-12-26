<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/images/brand/favicon-32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>Masukkan Kode Verifikasi - SIPS Sawit</title>
    <x-app-loader part="head" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-auth.bg-styles />
</head>
<body class="sips-auth-bg flex min-h-screen items-center justify-center p-4 sm:p-6 font-sans text-ink antialiased overflow-x-hidden">
    <x-app-loader />
    <main class="sips-auth-card w-full max-w-2xl overflow-hidden rounded-card border border-[#DFE7E2] bg-surface">
        <div class="bg-gradient-to-r from-deep to-primary p-6 text-white sm:p-8 space-y-4">
            <a href="{{ url('/') }}" class="inline-flex items-center">
                <x-brand.logo variant="white" class="h-12" />
            </a>
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-white/15 flex items-center justify-center shadow-inner shrink-0">
                    <span class="material-symbols-outlined text-2xl" aria-hidden="true">password</span>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider font-semibold opacity-80">Verifikasi Akun SIPS Sawit</p>
                    <h1 class="text-2xl font-bold tracking-tight">Masukkan Kode Verifikasi</h1>
                </div>
            </div>
        </div>

        <div class="space-y-5 p-6 sm:p-8">
            <div class="space-y-1 text-center">
                <p class="text-body-md text-ink-muted leading-relaxed m-0">
                    @if ($channel === 'phone')
                        Kode demo dibuat untuk nomor
                        <strong class="text-ink tabular-nums">{{ $maskedTarget }}</strong>.
                    @else
                        Kode {{ $codeLength }} digit telah dikirim ke
                        <strong class="break-all text-ink">{{ $maskedTarget }}</strong>.
                    @endif
                </p>
                @if (! empty($isRegistrationFlow))
                    <p class="text-body-sm text-ink-muted m-0">
                        Selesaikan verifikasi untuk membuat akun Anda.
                    </p>
                @endif
            </div>

            @if (session('status') === 'otp-email-sent' || session('status') === 'otp-email-resent')
                @if ($isLogMailer)
                    <div aria-live="polite" class="flex items-start gap-3 rounded-control border border-status-warning/25 bg-status-warning-bg p-4 text-body-md text-status-warning" role="status">
                        <span class="material-symbols-outlined shrink-0 text-xl" aria-hidden="true">info</span>
                        <span>Mode email saat ini adalah <code class="rounded bg-white/70 px-1 py-0.5 text-ink">log</code>. Kode OTP dicatat di <code class="rounded bg-white/70 px-1 py-0.5 text-ink">storage/logs/laravel.log</code> dan belum dikirim ke inbox nyata.</span>
                    </div>
                @else
                    <div aria-live="polite" class="flex items-center gap-3 rounded-control border border-status-success/25 bg-status-success-bg p-4 text-body-md text-status-success" role="status">
                        <span class="material-symbols-outlined text-xl shrink-0" aria-hidden="true">check_circle</span>
                        <span>{{ session('status') === 'otp-email-resent' ? 'Kode verifikasi baru telah dikirim ke email Anda.' : 'Kode verifikasi telah dikirim ke email Anda.' }}</span>
                    </div>
                @endif
            @elseif (session('status') === 'otp-demo-sent' || session('status') === 'otp-demo-resent')
                <div aria-live="polite" class="flex items-center gap-3 rounded-control border border-status-success/25 bg-status-success-bg p-4 text-body-md text-status-success" role="status">
                    <span class="material-symbols-outlined text-xl shrink-0" aria-hidden="true">check_circle</span>
                    <span>{{ session('status') === 'otp-demo-resent' ? 'Kode OTP demo baru telah dibuat. Lihat di bagian bawah halaman.' : 'Kode OTP demo siap digunakan. Lihat di bagian bawah halaman.' }}</span>
                </div>
            @endif

            @if ($errors->has('resend'))
                <div aria-live="assertive" class="flex items-start gap-3 rounded-control border border-status-danger/25 bg-status-danger-bg p-4 text-body-md text-status-danger" role="alert" dusk="otp-resend-error">
                    <span class="material-symbols-outlined shrink-0 text-xl" aria-hidden="true">error</span>
                    <span>{{ $errors->first('resend') }}</span>
                </div>
            @elseif (! $errors->has('code') && $isExpired)
                <div aria-live="polite" class="flex items-start gap-3 rounded-control border border-status-warning/25 bg-status-warning-bg p-4 text-body-md text-status-warning" role="status">
                    <span class="material-symbols-outlined shrink-0 text-xl" aria-hidden="true">schedule</span>
                    <span>Kode verifikasi sebelumnya sudah kedaluwarsa. Silakan kirim ulang kode baru.</span>
                </div>
            @elseif (! $errors->has('code') && $isInvalidated)
                <div aria-live="polite" class="flex items-start gap-3 rounded-control border border-status-danger/25 bg-status-danger-bg p-4 text-body-md text-status-danger" role="status">
                    <span class="material-symbols-outlined shrink-0 text-xl" aria-hidden="true">block</span>
                    <span>Kode sebelumnya sudah dibatalkan. Silakan minta kode baru.</span>
                </div>
            @endif

            {{-- Form Verifikasi 6 Kotak OTP --}}
            <form method="POST" action="{{ route('verification.otp.verify') }}" dusk="otp-verify-form">
                @csrf

                <x-otp-input
                    :length="$codeLength"
                    :error-message="$errors->first('code')"
                    :remaining-seconds="$remainingResendSeconds"
                    :expires-minutes="$expiresMinutes"
                    :remaining-attempts="$remainingAttempts"
                    :is-active="$isActive"
                    resend-form-id="otp-resend-form"
                />
            </form>

            {{-- Form Kirim Ulang Terpisah (ditautkan oleh button form="otp-resend-form") --}}
            <form id="otp-resend-form" method="POST" action="{{ route('verification.otp.resend') }}" class="hidden">
                @csrf
            </form>

            {{-- Navigasi Ganti Metode, Ubah Data / Batalkan (Tamu) atau Keluar (Akun Lama) --}}
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-t border-border pt-4">
                <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-2 sm:justify-start">
                    <a href="{{ route('verification.notice') }}" class="inline-flex items-center gap-1.5 text-label-lg text-primary hover:underline" dusk="otp-change-method">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                        <span>Ganti metode verifikasi</span>
                    </a>

                    @if (! empty($isRegistrationFlow))
                        <a href="{{ route('verification.registration.edit') }}" class="inline-flex items-center gap-1.5 text-label-lg text-ink-muted hover:text-primary hover:underline" dusk="otp-edit-registration">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                            <span>Ubah data pendaftaran</span>
                        </a>
                    @endif
                </div>

                <div class="flex items-center justify-center sm:justify-end">
                    @if (! empty($isRegistrationFlow))
                        <form method="POST" action="{{ route('verification.registration.cancel') }}">
                            @csrf
                            <button type="submit" class="sips-btn sips-btn-secondary h-10" dusk="otp-cancel-registration">
                                Batalkan pendaftaran
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="sips-btn sips-btn-secondary h-10" dusk="otp-logout-btn">Keluar</button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Dropdown Kode OTP Demo: HANYA untuk kanal nomor HP saat mode demo aktif --}}
            @if ($channel === 'phone' && $demoCode !== null)
                <details class="rounded-control border border-status-warning/30 bg-status-warning-bg/60 p-4" dusk="otp-demo-details">
                    <summary class="cursor-pointer select-none text-label-lg text-status-warning flex items-center justify-between gap-2" dusk="otp-demo-summary">
                        <span class="inline-flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">science</span>
                            <span>Lihat kode OTP demo</span>
                        </span>
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">expand_more</span>
                    </summary>
                    <div class="mt-3 pt-3 border-t border-status-warning/20 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="text-body-sm text-ink-muted">Kode OTP aktif saat ini:</span>
                            <span
                                dusk="otp-demo-code"
                                id="otp-demo-code-value"
                                class="inline-block rounded-control bg-surface border border-border px-4 py-1.5 font-mono text-xl font-bold tracking-[0.25em] text-deep tabular-nums"
                            >{{ $demoCode }}</span>
                        </div>
                        <p class="m-0 text-body-sm text-ink-muted">
                            Mode demo: pada sistem sungguhan, kode ini dikirim lewat SMS/WhatsApp.
                        </p>
                    </div>
                </details>
            @endif
        </div>
    </main>
</body>
</html>
