<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/images/brand/favicon-32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>Verifikasi Akun - SIPS Sawit</title>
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
                    <span class="material-symbols-outlined text-2xl" data-icon="verified_user" aria-hidden="true">verified_user</span>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider font-semibold opacity-80">SIPS Sawit</p>
                    <h1 class="text-2xl font-bold tracking-tight">Verifikasi Akun</h1>
                </div>
            </div>
        </div>

        <div class="space-y-5 p-6 sm:p-8">
            <p class="text-body-md text-ink-muted leading-relaxed">
                @if (! empty($isRegistrationFlow))
                    Pilih cara menerima kode verifikasi untuk menyelesaikan pendaftaran dan membuat akun Anda.
                @else
                    Pilih cara menerima kode verifikasi untuk mengaktifkan akun Anda.
                @endif
            </p>

            @if (session('status') === 'verification-email-failed')
                <div aria-live="assertive" class="flex items-start gap-3 rounded-control border border-status-danger/25 bg-status-danger-bg p-4 text-body-md text-status-danger" role="alert">
                    <span class="material-symbols-outlined shrink-0 text-xl" aria-hidden="true">error</span>
                    <span>Email belum dapat dikirim. Periksa konfigurasi SMTP aplikasi, lalu coba kirim ulang.</span>
                </div>
            @elseif (session('status') === 'verification-link-sent' && ! $isLogMailer)
                <div aria-live="polite" class="flex items-center gap-3 rounded-control border border-status-success/25 bg-status-success-bg p-4 text-body-md text-status-success" role="status">
                    <span class="material-symbols-outlined text-xl shrink-0" aria-hidden="true">check_circle</span>
                    <span>Tautan verifikasi baru telah dikirim ke email Anda.</span>
                </div>
            @elseif (session('status') === 'verification-link-sent')
                <div aria-live="polite" class="flex items-start gap-3 rounded-control border border-status-warning/25 bg-status-warning-bg p-4 text-body-md text-status-warning" role="status">
                    <span class="material-symbols-outlined shrink-0 text-xl" aria-hidden="true">info</span>
                    <span>Permintaan tautan tercatat, tetapi mode email saat ini hanya menyimpan pesan ke log dan tidak mengirimkannya ke inbox.</span>
                </div>
            @endif

            @if ($errors->any())
                <div aria-live="assertive" class="flex items-start gap-3 rounded-control border border-status-danger/25 bg-status-danger-bg p-4 text-body-md text-status-danger" role="alert" dusk="otp-method-error">
                    <span class="material-symbols-outlined shrink-0 text-xl" aria-hidden="true">error</span>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @if ($isLogMailer)
                <div class="rounded-control border border-status-warning/25 bg-status-warning-bg p-4 text-body-md leading-relaxed text-status-warning">
                    Email belum dikonfigurasi untuk pengiriman nyata. Untuk pengujian lokal, pesan dapat dilihat di
                    <code class="rounded bg-white/70 px-1 py-0.5 text-ink">storage/logs/laravel.log</code>.
                    Agar masuk ke inbox, atur kredensial SMTP di file <code class="rounded bg-white/70 px-1 py-0.5 text-ink">.env</code>.
                </div>
            @endif

            <form method="POST" action="{{ route('verification.otp.send') }}" class="space-y-4" dusk="otp-method-form">
                @csrf

                <div class="space-y-3" role="radiogroup" aria-label="Metode verifikasi akun">
                    {{-- Pilihan 1: Email --}}
                    <label
                        for="channel-email"
                        dusk="otp-channel-email"
                        class="flex cursor-pointer items-start gap-3.5 rounded-card border border-border bg-surface p-4 transition-colors hover:border-primary has-[:checked]:border-primary has-[:checked]:bg-primary-soft/40"
                    >
                        <input
                            id="channel-email"
                            type="radio"
                            name="channel"
                            value="email"
                            class="sips-radio mt-0.5 shrink-0"
                            @checked(old('channel', 'email') === 'email')
                            dusk="otp-radio-email"
                        >
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">mail</span>
                                <span class="text-label-lg text-deep">Kirim kode ke Email</span>
                            </div>
                            <p class="mt-1 text-body-md font-semibold text-ink break-all">{{ $maskedEmail }}</p>
                            <p class="mt-0.5 text-body-sm text-ink-muted">Kode OTP 6 digit akan dikirim langsung ke alamat email terdaftar.</p>
                        </div>
                    </label>

                    {{-- Pilihan 2: Nomor HP (Mode Demo - hanya tampil di luar production) --}}
                    @if ($phoneDemoEnabled)
                        <div class="rounded-card border border-border bg-surface transition-colors {{ $hasPhone ? 'hover:border-primary has-[:checked]:border-primary has-[:checked]:bg-primary-soft/40' : 'opacity-75 bg-canvas/60' }}">
                            <label
                                for="channel-phone"
                                dusk="otp-channel-phone"
                                class="flex items-start gap-3.5 p-4 {{ $hasPhone ? 'cursor-pointer' : 'cursor-not-allowed' }}"
                            >
                                <input
                                    id="channel-phone"
                                    type="radio"
                                    name="channel"
                                    value="phone"
                                    class="sips-radio mt-0.5 shrink-0"
                                    @disabled(! $hasPhone)
                                    @checked($hasPhone && old('channel') === 'phone')
                                    dusk="otp-radio-phone"
                                >
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="material-symbols-outlined text-[20px] {{ $hasPhone ? 'text-primary' : 'text-ink-muted' }}" aria-hidden="true">smartphone</span>
                                        <span class="text-label-lg text-deep">Kirim kode ke Nomor HP (Mode Demo)</span>
                                    </div>
                                    @if ($hasPhone)
                                        <p class="mt-1 text-body-md font-semibold text-ink tabular-nums">{{ $maskedPhone }}</p>
                                        <p class="mt-1 inline-flex items-center gap-1 rounded-full bg-status-warning-bg px-2.5 py-0.5 text-label-sm text-status-warning">
                                            Demo: kode tidak benar-benar dikirim lewat SMS
                                        </p>
                                    @else
                                        <p class="mt-1 text-body-sm font-semibold text-status-danger" dusk="otp-phone-missing">Nomor HP belum diisi</p>
                                        <p class="mt-0.5 text-body-sm text-ink-muted">
                                            @if (! empty($isRegistrationFlow))
                                                Lengkapi nomor HP lewat
                                                <a href="{{ route('verification.registration.edit') }}" class="font-semibold text-primary underline hover:text-primary-hover">ubah data pendaftaran</a>.
                                            @else
                                                Lengkapi nomor HP terlebih dahulu di
                                                <a href="{{ route('profile.edit') }}" class="font-semibold text-primary underline hover:text-primary-hover">halaman profil akun</a>.
                                            @endif
                                        </p>
                                    @endif
                                </div>
                            </label>
                        </div>
                    @endif
                </div>

                <div class="flex flex-col gap-3 pt-2 sm:flex-row">
                    <button type="submit" class="sips-btn sips-btn-primary w-full sm:flex-1 h-12" dusk="otp-send-submit">
                        <span>Kirim Kode Verifikasi</span>
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">send</span>
                    </button>
                </div>
            </form>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-t border-border pt-4">
                @if (! empty($isRegistrationFlow))
                    <div class="flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('verification.registration.edit') }}"
                            class="inline-flex items-center gap-1.5 text-label-lg text-primary hover:underline"
                            dusk="otp-edit-registration"
                        >
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                            <span>Ubah data pendaftaran</span>
                        </a>

                        <form method="POST" action="{{ route('verification.registration.cancel') }}">
                            @csrf
                            <button type="submit" class="sips-btn sips-btn-secondary h-10" dusk="otp-cancel-registration">
                                Batalkan pendaftaran
                            </button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('logout') }}" class="sm:w-auto">
                        @csrf
                        <button type="submit" class="sips-btn sips-btn-secondary w-full sm:w-auto h-10" dusk="otp-logout-btn">
                            Keluar
                        </button>
                    </form>
                @endif

                <a class="text-center text-label-lg text-primary hover:underline" href="{{ route('login') }}">
                    Kembali ke halaman masuk
                </a>
            </div>
        </div>
    </main>
</body>
</html>
