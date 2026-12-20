<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verifikasi Email - SIPS Sawit</title>
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    @vite(['resources/css/app.css'])
    <style>
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            line-height: 1;
        }
    </style>
</head>
<body class="flex min-h-screen items-center justify-center bg-surface-container-low p-4 font-sans text-on-surface antialiased">
    <main class="w-full max-w-2xl overflow-hidden rounded-3xl border border-outline-variant bg-surface-container-lowest shadow-xl">
        <div class="bg-gradient-to-r from-sawit-forest to-primary-container p-6 text-white sm:p-8">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-white/15 flex items-center justify-center shadow-inner">
                    <span class="material-symbols-outlined text-2xl" data-icon="mark_email_read">mark_email_read</span>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wider font-semibold opacity-80">SIPS Sawit</p>
                    <h1 class="text-2xl font-bold tracking-tight">Verifikasi Email</h1>
                </div>
            </div>
        </div>

        <div class="space-y-5 p-6 sm:p-8">
            <p class="text-sm text-on-surface-variant leading-relaxed">
                Sebelum mengaktifkan akun, verifikasi alamat email
                <strong class="break-all text-on-surface">{{ auth()->user()->email }}</strong>.
                Jika tautan belum diterima, kirim ulang melalui tombol di bawah.
            </p>

            @if (session('status') === 'verification-email-failed')
                <div aria-live="assertive" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <span class="material-symbols-outlined shrink-0 text-xl text-red-600">error</span>
                    <span>Email belum dapat dikirim. Periksa konfigurasi SMTP aplikasi, lalu coba kirim ulang.</span>
                </div>
            @elseif (session('status') === 'verification-link-sent' && config('mail.default') !== 'log')
                <div aria-live="polite" class="flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">
                    <span class="material-symbols-outlined text-green-600 text-xl shrink-0">check_circle</span>
                    <span>Tautan verifikasi baru telah dikirim ke email Anda.</span>
                </div>
            @elseif (session('status') === 'verification-link-sent')
                <div aria-live="polite" class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
                    <span class="material-symbols-outlined shrink-0 text-xl text-amber-700">info</span>
                    <span>Permintaan tautan tercatat, tetapi mode email saat ini hanya menyimpan pesan ke log dan tidak mengirimkannya ke inbox.</span>
                </div>
            @endif

            @if ($errors->any())
                <div aria-live="assertive" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (config('mail.default') === 'log')
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-900">
                    Email belum dikonfigurasi untuk pengiriman nyata. Untuk pengujian lokal, pesan dapat dilihat di
                    <code class="rounded bg-amber-100 px-1 py-0.5">storage/logs/laravel.log</code>.
                    Agar masuk ke inbox, atur kredensial SMTP di file <code class="rounded bg-amber-100 px-1 py-0.5">.env</code>.
                </div>
            @else
                <div class="rounded-xl border border-outline-variant bg-surface-container-low p-4 text-sm text-on-surface-variant">
                    Jika email belum terlihat, periksa folder spam atau kirim ulang tautan verifikasi.
                </div>
            @endif

            <div class="flex flex-col gap-3 pt-2 sm:flex-row">
                <form method="POST" action="{{ route('verification.send') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary-container text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primary focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/20">
                        <span>Kirim Ulang Email Verifikasi</span>
                        <span class="material-symbols-outlined text-lg" data-icon="forward_to_inbox">forward_to_inbox</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="h-12 w-full rounded-xl border border-outline-variant bg-white text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/20">
                        Keluar
                    </button>
                </form>
            </div>

            <div class="border-t border-outline-variant/60 pt-4 text-center">
                <a class="text-sm font-semibold text-primary-container hover:underline" href="{{ route('login') }}">Kembali ke halaman masuk</a>
            </div>
        </div>
    </main>
</body>
</html>
