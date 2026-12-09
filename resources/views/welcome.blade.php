<x-app-layout title="Beranda - SIPS Sawit">
    @auth
        <div class="dashboard-header">
            <div>
                <p class="eyebrow">Selamat datang kembali</p>
                <h1 class="dashboard-title">Beranda, {{ auth()->user()->name }}</h1>
            </div>
            <a href="{{ route('dashboard') }}" class="pill-link">Muka Kerja</a>
        </div>

        <section class="action-card">
            <p style="margin:0 0 1rem; color:#475c53; line-height:1.7;">
                Selamat datang di <strong>SIPS Sawit</strong> &mdash; Sistem Informasi Rantai Pasok Kelapa Sawit dengan verifikasi blockchain.
            </p>
            <p style="margin:0 0 1rem; color:#475c53; line-height:1.7;">
                Gunakan menu di atas untuk mengelola lahan, dokumen legalitas, self-assessment, dan hasil panen Anda.
            </p>
            <a href="{{ route('profile.edit') }}" class="pill-link">Kelola profil</a>
        </section>
    @else
        <div class="dashboard-header">
            <div>
                <p class="eyebrow">Sistem Informasi Rantai Pasok Kelapa Sawit</p>
                <h1 class="dashboard-title">Selamat Datang di SIPS Sawit</h1>
            </div>
            <div class="nav-actions" style="display:flex; gap:0.5rem;">
                <a href="{{ route('login') }}" class="nav-button">Masuk</a>
                <a href="{{ route('register') }}" class="nav-button">Daftar</a>
            </div>
        </div>

        <section class="action-card">
            <h2 class="card-title">Tentang SIPS Sawit</h2>
            <p style="margin:0 0 1rem; color:#475c53; line-height:1.7;">
                SIPS Sawit membantu petani dan pemasok kelapa sawit dalam mencatat lahan, mengelola dokumen legalitas,
                melakukan self-assessment keberlanjutan, serta mencatat hasil panen yang diverifikasi melalui QR Code
                blockchain untuk keberlanjutan dan traceability TBS.
            </p>
            <ul class="action-list" style="margin:0; padding-left:1.2rem;">
                <li style="margin-bottom:0.5rem; color:#475c53;">Manajemen data lahan dan peta batas kebun</li>
                <li style="margin-bottom:0.5rem; color:#475c53;">Pengurusan dokumen legalitas usaha</li>
                <li style="margin-bottom:0.5rem; color:#475c53;">Self-assessment sustainability &amp; traceability</li>
                <li style="margin-bottom:0; color:#475c53;">Pencatatan hasil panen dengan verifikasi blockchain</li>
            </ul>
            <div style="margin-top:1rem;">
                <a href="{{ route('login') }}" class="pill-link">Masuk ke akun saya</a>
            </div>
        </section>
    @endauth
</x-app-layout>
