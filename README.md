<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Cara Menjalankan

Prasyarat: PHP 8.2+ (dengan ekstensi `pdo_mysql`, `zip`, `mbstring`, `xml`, `fileinfo`), Composer, Node.js & npm, serta MySQL. Ekstensi PHP GD bersifat opsional. Jika aktif, label QR PNG/JPG dibuat di server; jika tidak, otomatis dibuat di browser dengan hasil yang sama.

1. Pasang dependensi backend dan frontend:
   ```bash
   composer install
   npm install
   ```
2. Salin berkas lingkungan dan buat application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Atur koneksi database pada `.env` (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) dan pastikan database sudah dibuat di MySQL.
4. Jalankan migrasi beserta seeder data demo:
   ```bash
   php artisan migrate --seed
   ```
5. Buat symbolic link storage:
   ```bash
   php artisan storage:link
   ```
6. Bangun aset frontend (atau jalankan dev server):
   ```bash
   npm run build
   # atau untuk pengembangan: npm run dev
   ```
7. Jalankan server lokal Laravel:
   ```bash
   php artisan serve
   ```

### Akun Demo Bawaan Seeder (`RoleSeeder`)

Setelah `php artisan migrate --seed`, tersedia 4 akun demo (seluruhnya ber-password `password123` dan sudah terverifikasi):

| Role | Nama | Email | Password |
|---|---|---|---|
| `pemasok` | Pemasok Demo | `pemasok@sawit.test` | `password123` |
| `sustainability_officer` | Officer Demo | `officer@sawit.test` | `password123` |
| `management` | Management Demo | `management@sawit.test` | `password123` |
| `eksportir_importir` | Eksportir Demo | `eksportir@sawit.test` | `password123` |

## Konfigurasi Email Verifikasi

Konfigurasi bawaan `MAIL_MAILER=log` hanya menulis email ke `storage/logs/laravel.log`; email tidak masuk ke inbox. Untuk mengirim email verifikasi, atur kredensial SMTP dari penyedia email Anda di file `.env` lokal:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=akun-smtp-anda
MAIL_PASSWORD=password-atau-app-password
MAIL_FROM_ADDRESS=alamat-pengirim-anda@example.com
MAIL_FROM_NAME="${APP_NAME}"
APP_URL=http://127.0.0.1:8000
```

Gunakan host, port, dan kredensial yang diberikan penyedia SMTP. Untuk Gmail, gunakan App Password, bukan password akun. Jangan membagikan atau meng-commit nilai rahasia dari `.env`. `APP_URL` harus sama dengan alamat yang digunakan membuka aplikasi karena tautan verifikasi ditandatangani. Setelah mengubah konfigurasi, jalankan `php artisan config:clear` dan mulai ulang server Laravel.

## Verifikasi Akun (OTP)

Alur pendaftaran baru menyimpan data pendaftar sementara di tabel `registration_requests` (dengan kata sandi sudah di-hash dan token acak di session). Akun baru di tabel `users` (beserta role `pemasok` dan baris `suppliers`) **baru dibuat setelah kode OTP 6 digit berhasil diverifikasi**. Jika verifikasi tidak diselesaikan atau dibatalkan, tidak ada akun yang tercipta.

Setelah mengisi form `/register`, pendaftar diarahkan ke `/verify-email` untuk memilih metode penerimaan kode OTP 6 digit:

1. **Email**: kode OTP 6 digit benar-benar dikirim ke email pendaftar (berlaku 10 menit, maksimal 5 percobaan salah, jeda kirim ulang 60 detik, maksimal 5 pengiriman per jam). Jika berhasil, akun dibuat dengan `users.email_verified_at` terisi dan otomatis login.
2. **Nomor HP (Mode Demo)**: kode tidak dikirim lewat SMS/WhatsApp ke luar. Kode 6 digit yang aktif hanya ditampilkan pada dropdown **"Lihat kode OTP demo"** di bagian bawah halaman input OTP milik session pendaftar tersebut. Mode demo otomatis **nonaktif** jika `APP_ENV=production` apa pun nilai `OTP_PHONE_DEMO`. Jika berhasil, akun dibuat dengan `users.phone_verified_at` terisi dan otomatis login.

Halaman input OTP (`/verify-email/otp`) memakai 6 kotak digit terpisah (mendukung ketik cepat, paste, backspace, panah, auto-submit, hitung mundur dari server, dan cadangan `<noscript>`). Akun lama yang belum terverifikasi juga dapat memakai alur OTP yang sama; akun dinyatakan terverifikasi jika `email_verified_at` atau `phone_verified_at` terisi.

Pembersihan permintaan pendaftaran kedaluwarsa (tanpa menyentuh `users`) dijadwalkan harian dan dapat dijalankan manual:

```bash
php artisan registrations:prune
```

### Pengaturan Variabel `OTP_*` di `.env`

```dotenv
OTP_LENGTH=6
OTP_EXPIRES_MINUTES=10
OTP_RESEND_SECONDS=60
OTP_MAX_ATTEMPTS=5
OTP_MAX_SENDS_PER_HOUR=5
OTP_PHONE_DEMO=true
OTP_REGISTRATION_EXPIRES_MINUTES=30
```

### Pengaturan Gmail SMTP untuk Pengiriman Kode OTP Nyata

Untuk mengirim kode OTP ke kotak masuk email nyata menggunakan Gmail (aktifkan 2-Step Verification di akun Google lalu buat **App Password**):

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=email-anda@gmail.com
MAIL_PASSWORD=app-password-16-karakter
MAIL_FROM_ADDRESS=email-anda@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Jangan pernah menuliskan App Password asli ke repository atau file yang di-commit. Setelah mengubah `.env`, jalankan `php artisan config:clear` dan mulai ulang server Laravel.

## Tugas Terjadwal & Verifikasi Catatan Berantai

### 1. Pemeriksaan Kedaluwarsa Dokumen (PBI 15)

Jadwal otomatis telah didaftarkan di `routes/console.php` (harian pukul 07:00). Di komputer lokal, scheduler Laravel tidak berjalan sendiri sampai perintah berikut dijalankan:

```bash
# Jalankan sekali secara manual (default peringatan 7 hari sebelum kedaluwarsa):
php artisan documents:check-expiry --days=7

# Atau jalankan scheduler Laravel secara terus-menerus saat pengembangan:
php artisan schedule:work
```

### 2. Verifikasi & Backfill Catatan Digital Berantai / Hash-Chain (PBI 12)

Setiap panen baru dicatat dengan nomor urut blok (`1, 2, 3, ...`), `previous_hash` yang menautkan ke blok sebelumnya, dan tanda tangan `HMAC-SHA256`:

```bash
# Periksa integritas seluruh catatan panen (mendeteksi perubahan data atau rantai putus):
php artisan ledger:verify

# Rangkai data panen lama yang belum memiliki previous_hash (idempoten, aman dijalankan ulang):
php artisan ledger:backfill-harvests
```

