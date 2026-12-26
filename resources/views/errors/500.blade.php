<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/images/brand/favicon-32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>Gangguan Server - SIPS Sawit</title>
    <style>
        body { align-items: center; background: #F3F6F4; color: #12261C; display: flex; font-family: "Plus Jakarta Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; justify-content: center; margin: 0; min-height: 100vh; padding: 1.5rem; }
        main { background: #FFFFFF; border: 1px solid #DFE7E2; border-radius: 12px; max-width: 32rem; width: 100%; padding: 2rem; text-align: center; }
        .code { display: inline-block; background: #FBE4E4; color: #B83232; font-size: 0.75rem; font-weight: 700; padding: 0.25rem 0.75rem; border-radius: 999px; margin-bottom: 0.75rem; }
        h1 { margin: 0 0 0.75rem; font-size: 1.5rem; color: #12382A; }
        p { color: #5D7066; line-height: 1.6; font-size: 0.925rem; margin: 0 0 0.75rem; }
        a.btn { background: #1F7A4F; border-radius: 8px; color: #FFFFFF; display: inline-block; font-weight: 600; font-size: 0.9rem; margin-top: 0.75rem; padding: 0.7rem 1.25rem; text-decoration: none; }
        a.btn:hover { background: #186340; }
    </style>
</head>
<body>
    <main>
        <div style="margin-bottom: 1.25rem; display: flex; justify-content: center;">
            <img src="{{ asset('images/brand/logo.png') }}" alt="Sawit Maju Makmur" width="847" height="240" style="height: 48px; width: auto; object-fit: contain;">
        </div>
        <span class="code">500 · Gangguan Sistem</span>
        <h1>Terjadi gangguan sementara pada sistem</h1>
        <p>Mohon maaf, permintaan Anda belum dapat diproses saat ini. Silakan coba beberapa saat lagi.</p>
        @auth
            <a href="{{ route('dashboard') }}" class="btn">Kembali ke Dashboard</a>
        @else
            <a href="{{ url('/') }}" class="btn">Kembali ke Beranda</a>
        @endauth
    </main>
</body>
</html>
