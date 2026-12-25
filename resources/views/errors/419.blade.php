<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" href="/images/brand/favicon-32.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>Sesi Berakhir</title>
    <style>
        body {
            align-items: center;
            background: #f0faf4;
            color: #123427;
            display: flex;
            font-family: Arial, sans-serif;
            justify-content: center;
            margin: 0;
            min-height: 100vh;
            padding: 1.5rem;
        }
        main {
            background: #fff;
            border: 1px solid #dce9e1;
            border-radius: 1rem;
            max-width: 32rem;
            padding: 2rem;
            text-align: center;
        }
        h1 { margin-top: 0; }
        p { color: #52685d; line-height: 1.6; }
        a {
            background: #087c59;
            border-radius: 999px;
            color: #fff;
            display: inline-block;
            font-weight: 700;
            margin-top: 0.75rem;
            padding: 0.75rem 1.25rem;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <main>
        <div style="margin-bottom: 1.25rem; display: flex; justify-content: center;">
            <img src="{{ asset('images/brand/logo.png') }}" alt="Sawit Maju Makmur" width="847" height="240" style="height: 48px; width: auto; object-fit: contain;">
        </div>
        <h1>Sesi Anda telah berakhir</h1>
        <p>Halaman terlalu lama terbuka atau sesi login sudah kedaluwarsa. Permintaan ini tidak diproses.</p>
        <p>Buka halaman login kembali untuk mendapatkan sesi dan token keamanan yang baru.</p>
        <a href="{{ route('login') }}">Kembali ke halaman login</a>
    </main>
</body>
</html>
