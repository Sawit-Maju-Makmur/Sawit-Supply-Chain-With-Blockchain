<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
        <h1>Sesi Anda telah berakhir</h1>
        <p>Halaman terlalu lama terbuka atau sesi login sudah kedaluwarsa. Permintaan ini tidak diproses.</p>
        <p>Buka halaman login kembali untuk mendapatkan sesi dan token keamanan yang baru.</p>
        <a href="{{ route('login') }}">Kembali ke halaman login</a>
    </main>
</body>
</html>
