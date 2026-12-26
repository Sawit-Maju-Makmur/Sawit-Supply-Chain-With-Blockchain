@extends('layouts.app')

@section('title', 'Detail Panen – ' . $harvest->kode_panen)

@push('styles')
<style>
    .qr-wrapper {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.9rem;
        padding: 1.5rem;
        background: #ffffff;
        border: 1.5px solid #DFE7E2;
        border-radius: 12px;
    }

    .qr-svg-frame {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 8px;
        background: #ffffff;
        border-radius: 8px;
    }

    .qr-svg-frame svg {
        width: 220px;
        height: 220px;
        max-width: 100%;
        height: auto;
        display: block;
    }

    .hash-box {
        font-family: monospace;
        font-size: 0.78rem;
        word-break: break-all;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.6rem 0.8rem;
        color: #334155;
        line-height: 1.6;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1rem;
        padding: 0.6rem 0;
        border-bottom: 1px solid var(--sips-border);
        font-size: 0.9rem;
    }
    .detail-row:last-child { border-bottom: none; }
    .detail-label { color: var(--sips-muted); font-weight: 600; white-space: nowrap; }
    .detail-value { font-weight: 700; text-align: right; color: var(--sips-text); }
</style>
@endpush

@section('content')
<div class="dashboard-header">
    <div>
        <p class="eyebrow">Hasil Panen</p>
        <h1 class="dashboard-title" style="font-size:1.8rem;">
            {{ $harvest->kode_panen }}
        </h1>
    </div>
    <a href="{{ route('pemasok.harvests.index') }}"
       style="color:var(--sips-muted); font-size:0.9rem;">← Kembali</a>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-[1.35fr_1fr] gap-6 items-start">

    {{-- ── Kolom kiri: Detail panen + info hash-chain ──────────────────── --}}
    <div class="flex flex-col gap-5">

        {{-- Detail Panen --}}
        <section class="action-card">
            <h2 class="card-title">Detail Muatan Panen</h2>
            <div>
                <div class="detail-row">
                    <span class="detail-label">Kode Panen</span>
                    <span class="detail-value" style="font-family:monospace; color:var(--sips-primary);">
                        {{ $harvest->kode_panen }}
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Kode Verifikasi</span>
                    <span class="detail-value font-mono tracking-wider text-deep" dusk="detail-verification-code">
                        {{ $labelData['kode_verifikasi'] }}
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Jenis Komoditas</span>
                    <span class="detail-value">{{ $harvest->jenis_komoditas }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Jumlah</span>
                    <span class="detail-value">{{ $labelData['jumlah_formatted'] }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Tanggal Panen</span>
                    <span class="detail-value">{{ $labelData['tanggal_panen_formatted'] }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Lahan / Kebun</span>
                    <span class="detail-value">{{ $labelData['nama_kebun'] }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Lokasi Lahan</span>
                    <span class="detail-value">{{ $harvest->lahan?->lokasi ?? '-' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Luas Lahan</span>
                    <span class="detail-value">{{ number_format($harvest->lahan?->luas_ha ?? 0, 2, ',', '.') }} ha</span>
                </div>
                @if ($harvest->keterangan)
                <div class="detail-row">
                    <span class="detail-label">Keterangan</span>
                    <span class="detail-value" style="text-align:left; max-width:60%;">{{ $harvest->keterangan }}</span>
                </div>
                @endif
            </div>
        </section>

        {{-- Informasi Pemasok --}}
        <section class="action-card">
            <h2 class="card-title">Informasi Pemasok</h2>
            <div>
                <div class="detail-row">
                    <span class="detail-label">Nama Pemasok</span>
                    <span class="detail-value">{{ $harvest->supplier?->name ?? '-' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Tipe</span>
                    <span class="detail-value">{{ $harvest->supplier?->type_label ?? '-' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">NIK</span>
                    <span class="detail-value" style="font-family:monospace;">
                        {{ $harvest->supplier?->nik ?? '-' }}
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">NPWP</span>
                    <span class="detail-value" style="font-family:monospace;">
                        {{ $harvest->supplier?->npwp ?? '-' }}
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Alamat</span>
                    <span class="detail-value" style="text-align:right; max-width:60%;">
                        {{ $harvest->supplier?->address ?? '-' }}
                    </span>
                </div>
            </div>
        </section>

        {{-- Catatan Digital Berantai (Hash-Chain) --}}
        <section class="action-card">
            <h2 class="card-title">Catatan Digital Berantai (Hash-Chain)</h2>
            @php
                $bc = $harvest->blockchain_status;
                $colors = [
                    'confirmed' => ['bg'=>'#E2F2E9','color'=>'#1F7A4F'],
                    'pending'   => ['bg'=>'#FCEFD3','color'=>'#A8670A'],
                    'failed'    => ['bg'=>'#FBE4E4','color'=>'#B83232'],
                ];
                $c = $colors[$bc] ?? ['bg'=>'#F3F6F4','color'=>'#5D7066'];
            @endphp
            <div style="display:inline-flex; align-items:center; gap:0.5rem;
                        padding:0.4rem 0.9rem; border-radius:999px; margin-bottom:1rem;
                        background:{{ $c['bg'] }}; color:{{ $c['color'] }};
                        font-weight:700; font-size:0.85rem;">
                {{ $harvest->blockchain_status_label }}
            </div>

            @if ($harvest->tx_hash)
            <div>
                <p style="margin:0 0 0.35rem; font-size:0.82rem; font-weight:700; color:var(--sips-muted);">
                    Hash Catatan (HMAC-SHA256)
                </p>
                <div class="hash-box">{{ $harvest->tx_hash }}</div>
            </div>
            <div class="detail-row" style="margin-top:0.75rem;">
                <span class="detail-label">Nomor Urut Blok</span>
                <span class="detail-value" style="font-family:monospace;">
                    #{{ is_numeric($harvest->block_number) ? number_format((int) $harvest->block_number, 0, ',', '.') : ($harvest->block_number ?? '-') }}
                </span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Dicatat pada</span>
                <span class="detail-value">
                    {{ $harvest->blockchain_confirmed_at?->copy()->timezone(config('app.timezone'))->locale('id')->translatedFormat('d F Y H:i') ?? '-' }}
                </span>
            </div>
            @endif
        </section>
    </div>

    {{-- ── Kolom kanan: Kartu QR Code Verifikasi ───────────────────────── --}}
    <div>
        <section
            class="action-card"
            data-harvest-qr-card
            data-qr-pdf-base="{{ route('pemasok.harvests.qr-pdf', $harvest) }}"
            data-qr-image-mode="{{ $gdAvailable ? 'server' : 'browser' }}"
            data-qr-logo-url="{{ $logoWhiteUrl }}"
            data-qr-label='@json($labelData)'
            data-qr-spec='@json($labelSpec)'
        >
            <h2 class="card-title text-center">QR Code Verifikasi</h2>

            <div class="qr-wrapper" id="qr-section">
                <div id="qr-svg-container" class="qr-svg-frame" dusk="harvest-qr-svg">
                    {!! $qrSvg !!}
                </div>

                {{-- Kotak Kode Verifikasi 8 Digit --}}
                <div class="w-full rounded-control border border-primary bg-[#E8F3EC] px-4 py-3 text-center">
                    <p class="m-0 text-[11px] font-bold uppercase tracking-widest text-primary">
                        Kode Verifikasi
                    </p>
                    <div class="mt-1 flex flex-wrap items-center justify-center gap-2">
                        <span
                            class="font-mono text-2xl font-bold tracking-[0.18em] text-deep tabular-nums"
                            dusk="qr-verification-code"
                        >{{ $labelData['kode_verifikasi'] }}</span>
                        <button
                            type="button"
                            data-copy-code="{{ $labelData['kode_verifikasi'] }}"
                            dusk="btn-copy-verification-code"
                            class="inline-flex items-center gap-1 rounded-control border border-primary/30 bg-surface px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary hover:text-white transition-colors cursor-pointer"
                        >
                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">content_copy</span>
                            <span>Salin kode</span>
                        </button>
                    </div>
                </div>

                <p class="m-0 text-xs text-ink-muted text-center max-w-[260px] leading-relaxed">
                    Pindai QR Code ini untuk memverifikasi asal-usul hasil panen melalui catatan digital berantai (hash-chain) SIPS Sawit.
                </p>
            </div>

            {{-- Umpan balik salin & error ekspor gambar --}}
            <div
                data-qr-copy-feedback
                role="status"
                aria-live="polite"
                hidden
                class="mt-3 rounded-control border border-status-success/30 bg-status-success-bg px-3.5 py-2.5 text-body-sm font-medium text-status-success"
            ></div>
            <div
                data-qr-export-error
                dusk="qr-export-error"
                role="alert"
                aria-live="assertive"
                hidden
                class="mt-3 rounded-control border border-status-danger/30 bg-status-danger-bg px-3.5 py-2.5 text-body-sm font-medium text-status-danger"
            ></div>

            {{-- Tombol Utama "Cetak / Unduh QR" dengan Dropdown 4 Opsi + Salin URL --}}
            <div class="mt-4 flex flex-col gap-2.5">
                <div class="relative">
                    <button
                        type="button"
                        data-qr-menu-toggle
                        dusk="qr-actions-toggle"
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-controls="qr-actions-dropdown"
                        class="sips-btn sips-btn-primary w-full h-11 justify-between px-4"
                    >
                        <span class="inline-flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">print</span>
                            <span>Cetak / Unduh QR</span>
                        </span>
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">expand_more</span>
                    </button>

                    <div
                        id="qr-actions-dropdown"
                        data-qr-menu
                        dusk="qr-actions-menu"
                        role="menu"
                        aria-label="Pilihan cetak dan unduh label QR"
                        hidden
                        class="absolute left-0 right-0 z-30 mt-2 rounded-card border border-border bg-surface p-2 shadow-level2"
                    >
                        {{-- Pilihan ukuran kertas untuk Cetak & Unduh PDF --}}
                        <div class="mb-2 flex items-center justify-between gap-2 rounded-control border border-border bg-canvas px-3 py-2">
                            <span class="text-xs font-semibold text-ink-muted">Ukuran kertas</span>
                            <div class="inline-flex rounded-control border border-border bg-surface p-0.5" role="group" aria-label="Ukuran kertas PDF dan cetak">
                                <button
                                    type="button"
                                    data-qr-paper-option="a6"
                                    dusk="qr-paper-a6"
                                    aria-pressed="true"
                                    class="rounded-[6px] bg-primary px-2.5 py-1 text-xs font-bold text-white transition-colors cursor-pointer"
                                >
                                    A6
                                </button>
                                <button
                                    type="button"
                                    data-qr-paper-option="a4"
                                    dusk="qr-paper-a4"
                                    aria-pressed="false"
                                    class="rounded-[6px] bg-transparent px-2.5 py-1 text-xs font-semibold text-ink-muted hover:text-deep transition-colors cursor-pointer"
                                >
                                    A4
                                </button>
                            </div>
                        </div>

                        <a
                            href="{{ route('pemasok.harvests.qr-pdf', ['harvest' => $harvest, 'inline' => 1, 'paper' => 'a6']) }}"
                            target="_blank"
                            rel="noopener"
                            role="menuitem"
                            data-qr-action-print
                            dusk="qr-action-print"
                            class="flex w-full min-h-[44px] items-center gap-3 rounded-control px-3 py-2 text-left text-ink no-underline hover:bg-primary-soft/60 focus:bg-primary-soft/60 focus:outline-none transition-colors"
                        >
                            <span class="material-symbols-outlined text-[20px] text-primary shrink-0" aria-hidden="true">print</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-label-lg text-deep">Cetak</span>
                                <span class="block text-xs text-ink-muted" data-qr-print-caption>Buka PDF di tab baru (A6, 1 halaman)</span>
                            </span>
                        </a>

                        <a
                            href="{{ route('pemasok.harvests.qr-pdf', ['harvest' => $harvest, 'paper' => 'a6']) }}"
                            role="menuitem"
                            data-qr-action-pdf
                            dusk="qr-action-pdf"
                            class="flex w-full min-h-[44px] items-center gap-3 rounded-control px-3 py-2 text-left text-ink no-underline hover:bg-primary-soft/60 focus:bg-primary-soft/60 focus:outline-none transition-colors"
                        >
                            <span class="material-symbols-outlined text-[20px] text-primary shrink-0" aria-hidden="true">picture_as_pdf</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-label-lg text-deep">Unduh PDF</span>
                                <span class="block text-xs text-ink-muted" data-qr-pdf-caption>Siap cetak, ukuran A6</span>
                            </span>
                        </a>

                        <a
                            href="{{ route('pemasok.harvests.qr-png', $harvest) }}"
                            role="menuitem"
                            data-qr-action-png
                            dusk="qr-action-png"
                            class="flex w-full min-h-[44px] items-center gap-3 rounded-control px-3 py-2 text-left text-ink no-underline hover:bg-primary-soft/60 focus:bg-primary-soft/60 focus:outline-none transition-colors"
                        >
                            <span class="material-symbols-outlined text-[20px] text-primary shrink-0" aria-hidden="true">image</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-label-lg text-deep">Unduh PNG</span>
                                <span class="block text-xs text-ink-muted">Label resolusi tinggi (300 DPI)</span>
                            </span>
                        </a>

                        <a
                            href="{{ route('pemasok.harvests.qr-jpg', $harvest) }}"
                            role="menuitem"
                            data-qr-action-jpg
                            dusk="qr-action-jpg"
                            class="flex w-full min-h-[44px] items-center gap-3 rounded-control px-3 py-2 text-left text-ink no-underline hover:bg-primary-soft/60 focus:bg-primary-soft/60 focus:outline-none transition-colors"
                        >
                            <span class="material-symbols-outlined text-[20px] text-primary shrink-0" aria-hidden="true">photo</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-label-lg text-deep">Unduh JPG</span>
                                <span class="block text-xs text-ink-muted">Label ukuran file lebih kecil</span>
                            </span>
                        </a>
                    </div>
                </div>

                <button
                    type="button"
                    data-copy-url="{{ $harvest->qr_url }}"
                    dusk="btn-copy-verify-url"
                    class="sips-btn sips-btn-secondary w-full h-11"
                >
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">link</span>
                    <span>Salin URL Verifikasi</span>
                </button>
            </div>

            <div class="mt-4">
                <p class="m-0 mb-1.5 text-xs font-bold text-ink-muted">
                    URL Verifikasi
                </p>
                <div class="hash-box" id="verify-url">{{ $harvest->qr_url }}</div>
            </div>
        </section>
    </div>

</div>
@endsection
