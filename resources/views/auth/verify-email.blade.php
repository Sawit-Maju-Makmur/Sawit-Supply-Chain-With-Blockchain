<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/images/brand/favicon-32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>Verifikasi Email - SIPS Sawit</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas p-4 font-sans text-ink antialiased">
    <main class="w-full max-w-2xl overflow-hidden rounded-card border border-border bg-surface shadow-level2">
        <div class="bg-gradient-to-r from-deep to-primary p-6 text-white sm:p-8 space-y-4">
            <a href="{{ url('/') }}" class="inline-flex items-center">
                <x-brand.logo variant="white" class="h-12" />
            </a>
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-white/15 flex items-center justify-center shadow-inner shrink-0">
                    <span class="material-symbols-outlined text-2xl" data-icon="mark_email_read" aria-hidden="true">mark_email_read</span>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider font-semibold opacity-80">SIPS Sawit</p>
                    <h1 class="text-2xl font-bold tracking-tight">Verifikasi Email</h1>
                </div>
            </div>
        </div>

        <div class="space-y-5 p-6 sm:p-8">
            <p class="text-body-md text-ink-muted leading-relaxed">
                Sebelum mengaktifkan akun, verifikasi alamat email
                <strong class="break-all text-ink">{{ auth()->user()->email }}</strong>.
                Jika tautan belum diterima, kirim ulang melalui tombol di bawah.
            </p>

            @if (session('status') === 'verification-email-failed')
                <div aria-live="assertive" class="flex items-start gap-3 rounded-control border border-status-danger/25 bg-status-danger-bg p-4 text-body-md text-status-danger" role="alert">
                    <span class="material-symbols-outlined shrink-0 text-xl" aria-hidden="true">error</span>
                    <span>Email belum dapat dikirim. Periksa konfigurasi SMTP aplikasi, lalu coba kirim ulang.</span>
                </div>
            @elseif (session('status') === 'verification-link-sent' && config('mail.default') !== 'log')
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
                <div aria-live="assertive" class="rounded-control border border-status-danger/25 bg-status-danger-bg p-4 text-body-md text-status-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (config('mail.default') === 'log')
                <div class="rounded-control border border-status-warning/25 bg-status-warning-bg p-4 text-body-md leading-relaxed text-status-warning">
                    Email belum dikonfigurasi untuk pengiriman nyata. Untuk pengujian lokal, pesan dapat dilihat di
                    <code class="rounded bg-white/70 px-1 py-0.5 text-ink">storage/logs/laravel.log</code>.
                    Agar masuk ke inbox, atur kredensial SMTP di file <code class="rounded bg-white/70 px-1 py-0.5 text-ink">.env</code>.
                </div>
            @else
                <div class="rounded-control border border-border bg-canvas p-4 text-body-md text-ink-muted">
                    Jika email belum terlihat, periksa folder spam atau kirim ulang tautan verifikasi.
                </div>
            @endif

            <div class="flex flex-col gap-3 pt-2 sm:flex-row">
                <form method="POST" action="{{ route('verification.send') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="sips-btn sips-btn-primary w-full h-12">
                        <span>Kirim Ulang Email Verifikasi</span>
                        <span class="material-symbols-outlined text-lg" data-icon="forward_to_inbox" aria-hidden="true">forward_to_inbox</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="sips-btn sips-btn-secondary w-full h-12">
                        Keluar
                    </button>
                </form>
            </div>

            <div class="border-t border-border pt-4 text-center">
                <a class="text-label-lg text-primary hover:underline" href="{{ route('login') }}">Kembali ke halaman masuk</a>
            </div>
        </div>
    </main>
</body>
</html>
