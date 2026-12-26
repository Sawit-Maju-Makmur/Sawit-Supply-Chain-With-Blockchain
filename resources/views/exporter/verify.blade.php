<x-app-layout title="Verifikasi QR – Eksportir">
    <div class="dashboard-header">
        <div>
            <p class="eyebrow">Verifikasi QR Code</p>
            <h1 class="dashboard-title">{{ $harvest->kode_panen }}</h1>
        </div>
        <a href="{{ route('eksportir.scan.form') }}" class="pill-link" style="background:var(--sips-muted);">← Kembali ke Pindai QR</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <div class="verify-hero">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-primary-soft text-primary mb-3" aria-hidden="true">
            <span class="material-symbols-outlined text-3xl">qr_code_2</span>
        </div>
        <h1 style="margin:0 0 0.5rem; font-size:1.75rem; letter-spacing:-0.04em;">Verifikasi Hasil Panen</h1>
        <p style="margin:0 0 1rem; color:var(--sips-muted); font-size:0.95rem;">
            Catatan digital berantai (hash-chain) milik sistem SIPS Sawit untuk batch ini.
        </p>

        @php
            $integrityStatus = $ledgerIntegrity['status'] ?? 'unrecorded';
            $integrityLabel = $ledgerIntegrity['label'] ?? 'Belum tercatat dalam rantai';
            $integrityClass = match ($integrityStatus) {
                'matched' => 'confirmed',
                'tampered' => 'tampered',
                default => 'unrecorded',
            };
            $integrityIcon = match ($integrityStatus) {
                'matched' => 'verified',
                'tampered' => 'gpp_bad',
                default => 'history',
            };
        @endphp
        <div class="verify-badge {{ $integrityClass }}">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $integrityIcon }}</span>
            {{ $integrityLabel }}
        </div>

        <p style="margin:0.5rem 0 0; font-size:0.82rem; color:var(--sips-muted);">
            Kode Panen:
            <strong style="font-family:monospace; color:var(--sips-primary);">{{ $harvest->kode_panen }}</strong>
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start mb-6">

        <section class="action-card">
            <h2 class="card-title">📋 Detail Muatan</h2>
            <div class="detail-grid">
                <div class="detail-cell">
                    <span class="detail-cell-label">Jenis Komoditas</span>
                    <span class="detail-cell-value">{{ $harvest->jenis_komoditas }}</span>
                </div>
                <div class="detail-cell">
                    <span class="detail-cell-label">Jumlah</span>
                    <span class="detail-cell-value">{{ number_format($harvest->jumlah_kg, 2, ',', '.') }} kg</span>
                </div>
                <div class="detail-cell">
                    <span class="detail-cell-label">Tanggal Panen</span>
                    <span class="detail-cell-value">{{ $harvest->tanggal_panen->locale('id')->translatedFormat('d M Y') }}</span>
                </div>
                <div class="detail-cell">
                    <span class="detail-cell-label">Lahan / Kebun</span>
                    <span class="detail-cell-value">{{ $harvest->lahan?->nama_kebun ?? '-' }}</span>
                </div>
                <div class="detail-cell" style="grid-column:1 / -1; border-right:none;">
                    <span class="detail-cell-label">Lokasi Lahan</span>
                    <span class="detail-cell-value">{{ $harvest->lahan?->lokasi ?? '-' }}</span>
                </div>
            </div>
        </section>

        <section class="action-card">
            <h2 class="card-title">🏭 Informasi Pemasok</h2>
            <div class="detail-grid">
                <div class="detail-cell" style="grid-column:1 / -1; border-right:none;">
                    <span class="detail-cell-label">Nama Pemasok</span>
                    <span class="detail-cell-value">{{ $harvest->supplier?->name ?? '-' }}</span>
                </div>
                <div class="detail-cell">
                    <span class="detail-cell-label">Tipe Usaha</span>
                    <span class="detail-cell-value">{{ $harvest->supplier?->type_label ?? '-' }}</span>
                </div>
                <div class="detail-cell">
                    <span class="detail-cell-label">Luas Lahan</span>
                    <span class="detail-cell-value">{{ number_format($harvest->lahan?->luas_ha ?? 0, 2, ',', '.') }} ha</span>
                </div>
                <div class="detail-cell" style="grid-column:1 / -1; border-right:none;">
                    <span class="detail-cell-label">Status Lahan</span>
                    <span class="detail-cell-value">
                        {{ \App\Models\Lahan::STATUS[$harvest->lahan?->status_lahan ?? ''] ?? ($harvest->lahan?->status_lahan ?? '-') }}
                    </span>
                </div>
            </div>
        </section>

    </div>

    @if ($harvest->tx_hash)
    <section class="action-card" style="margin-bottom:1.5rem;">
        <h2 class="card-title">Catatan Digital Berantai (Hash-Chain)</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="min-w-0 space-y-3">
                <div>
                    <p style="margin:0 0 0.4rem; font-size:0.82rem; font-weight:700; color:var(--sips-muted);">
                        Hash Catatan (HMAC-SHA256)
                    </p>
                    <div class="hash-box break-all">{{ $harvest->tx_hash }}</div>
                </div>
                @if ($harvest->previous_hash)
                <div>
                    <p style="margin:0 0 0.4rem; font-size:0.82rem; font-weight:700; color:var(--sips-muted);">
                        Hash Sebelumnya
                    </p>
                    <div class="hash-box break-all">{{ $harvest->previous_hash }}</div>
                </div>
                @endif
            </div>
            <div style="display:flex; flex-direction:column; gap:0.65rem;">
                <div>
                    <p style="margin:0 0 0.2rem; font-size:0.82rem; font-weight:700; color:var(--sips-muted);">Nomor Urut Blok</p>
                    <p style="margin:0; font-family:monospace; font-weight:700; font-size:1.1rem; color:var(--sips-primary);">
                        #{{ is_numeric($harvest->block_number) ? number_format((int) $harvest->block_number, 0, ',', '.') : ($harvest->block_number ?? '-') }}
                    </p>
                </div>
                <div>
                    <p style="margin:0 0 0.2rem; font-size:0.82rem; font-weight:700; color:var(--sips-muted);">Status Integritas</p>
                    <p style="margin:0; font-weight:700; font-size:0.9rem;">{{ $integrityLabel }}</p>
                </div>
                <div>
                    <p style="margin:0 0 0.2rem; font-size:0.82rem; font-weight:700; color:var(--sips-muted);">Dicatat Pada</p>
                    <p style="margin:0; font-weight:700; font-size:0.9rem;">
                        {{ $harvest->blockchain_confirmed_at?->copy()->timezone(config('app.timezone'))->format('d M Y – H:i') ?? '-' }}
                    </p>
                </div>
            </div>
        </div>
    </section>
    @endif

    @if ($harvest->pengirimanTbs)
    <section class="action-card">
        <h2 class="card-title">🚚 Status Pengiriman TBS</h2>
        <p style="margin:0 0 0.75rem;">
            Batch <strong>{{ $harvest->pengirimanTbs->kode_batch }}</strong>:
            <strong>{{ \App\Models\PengirimanTbs::STATUSES[$harvest->pengirimanTbs->status_pengiriman] ?? ucfirst($harvest->pengirimanTbs->status_pengiriman) }}</strong>
        </p>
        @if ($harvest->pengirimanTbs->waktu_berangkat)
            <p style="margin:0 0 0.75rem;color:var(--sips-muted);">
                Berangkat pada {{ $harvest->pengirimanTbs->waktu_berangkat->copy()->timezone(config('app.timezone'))->format('d M Y H:i') }}
            </p>
        @endif

        @if ($supplierOperable && $harvest->pengirimanTbs->status_pengiriman === 'dalam_perjalanan')
            <form id="receive-form" method="POST" action="{{ route('eksportir.traceability.receive', $harvest->pengirimanTbs) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="latitude" id="receive-latitude">
                <input type="hidden" name="longitude" id="receive-longitude">
                <input type="hidden" name="accuracy_m" id="receive-accuracy">
                <button type="submit" class="pill-link" style="border:0;cursor:pointer; background:#0ea5e9;">
                    📥 Terima di Mill (Tiba di Mill)
                </button>
                <p id="receive-location-status" style="margin:0.6rem 0 0;font-size:0.82rem;color:var(--sips-muted);">
                    Sistem dapat mencatat lokasi mill saat penerimaan. Jika lokasi tidak tersedia, penerimaan tetap dapat dilanjutkan tanpa GPS.
                </p>
            </form>
        @elseif ($supplierOperable && $harvest->pengirimanTbs->status_pengiriman === 'tiba_di_mill')
            <form id="verify-form" method="POST" action="{{ route('eksportir.traceability.verify', $harvest->pengirimanTbs) }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="pill-link" style="border:0;cursor:pointer; background:#059669;">
                    ✅ Verifikasi Batch (Siap Ekspor)
                </button>
            </form>
        @elseif (! $supplierOperable)
            <p class="alert alert-error" role="alert" style="margin:0;">
                Aksi diblokir sampai pemasok aktif dan dokumen legalitasnya disetujui serta masih berlaku.
            </p>
        @elseif ($harvest->pengirimanTbs->status_pengiriman === 'dipanen')
            <p style="margin:0;color:var(--sips-muted);">
                Pengiriman belum dimulai. Pemasok perlu memindai QR dari akunnya untuk memulai perjalanan ke mill.
            </p>
        @elseif ($harvest->pengirimanTbs->status_pengiriman === 'dalam_perjalanan')
            <p style="margin:0;color:var(--sips-muted);">Batch sedang dalam perjalanan ke mill.</p>
        @elseif ($harvest->pengirimanTbs->status_pengiriman === 'terverifikasi')
            <p style="margin:0;color:var(--sips-muted);">Batch sudah terverifikasi dan siap untuk ekspor.</p>
        @endif

        @if ($harvest->pengirimanTbs->scanEvents->isNotEmpty())
            <div style="margin-top:1rem;">
                <h3 style="margin:0 0 0.5rem;">Lokasi scan tercatat</h3>
                @foreach ($harvest->pengirimanTbs->scanEvents as $scan)
                    <p style="margin:0.35rem 0;font-size:0.85rem;">
                        {{ $scan->scanned_at->copy()->timezone(config('app.timezone'))->format('d M Y H:i') }}
                        · {{ $scan->scanner?->name ?? 'Akun dihapus' }}
                        @if ($scan->latitude !== null && $scan->longitude !== null)
                            · <a href="https://maps.google.com/?q={{ $scan->latitude }},{{ $scan->longitude }}" target="_blank" rel="noopener noreferrer">Lihat lokasi scan</a>
                            @if ($scan->accuracy_m !== null)
                                (akurasi ±{{ number_format((float) $scan->accuracy_m, 0, ',', '.') }} m)
                            @endif
                        @else
                            · Lokasi GPS tidak tersedia
                        @endif
                    </p>
                @endforeach
            </div>
        @endif
    </section>
    @endif

    <div style="text-align:center; padding:1.5rem 1rem; color:var(--sips-muted); font-size:0.82rem; border-top:1px solid var(--sips-border);">
        <p style="margin:0;">
            <strong>Sawit Maju Makmur Supply Chain</strong> — Catatan digital berantai (hash-chain) milik sistem SIPS Sawit.
        </p>
        <p style="margin:0.3rem 0 0;">
            Diterbitkan pada {{ $harvest->created_at->copy()->timezone(config('app.timezone'))->format('d M Y H:i') }}
        </p>
    </div>

    @if ($supplierOperable && $harvest->pengirimanTbs?->status_pengiriman === 'dalam_perjalanan')
    <script>
        const receiveForm = document.getElementById('receive-form');
        if (receiveForm) {
            const locationStatus = document.getElementById('receive-location-status');
            receiveForm.addEventListener('submit', event => {
                if (receiveForm.dataset.locationReady === 'true') {
                    return;
                }

                event.preventDefault();
                const continueWithoutLocation = () => {
                    locationStatus.textContent = 'Lokasi tidak tercatat. Penerimaan tetap dapat diproses tanpa titik GPS.';
                    if (window.confirm('Lokasi GPS tidak tersedia. Lanjutkan penerimaan tanpa mencatat lokasi?')) {
                        receiveForm.dataset.locationReady = 'true';
                        receiveForm.submit();
                    }
                };

                if (!navigator.geolocation) {
                    continueWithoutLocation();
                    return;
                }

                locationStatus.textContent = 'Meminta lokasi perangkat...';
                navigator.geolocation.getCurrentPosition(position => {
                    document.getElementById('receive-latitude').value = position.coords.latitude;
                    document.getElementById('receive-longitude').value = position.coords.longitude;
                    document.getElementById('receive-accuracy').value = position.coords.accuracy;
                    locationStatus.textContent = 'Lokasi penerimaan berhasil didapatkan.';
                    receiveForm.dataset.locationReady = 'true';
                    receiveForm.submit();
                }, continueWithoutLocation, {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0,
                });
            });
        }
    </script>
    @endif

    <style>
        .verify-hero {
            text-align: center;
            padding: 2rem 1rem 1.5rem;
            border-bottom: 1px solid var(--sips-border);
            margin-bottom: 1.5rem;
        }
        .verify-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.2rem;
            border-radius: 999px;
            font-weight: 800;
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }
        .verify-badge.confirmed { background: #e2f2e9; color: #1f7a4f; }
        .verify-badge.tampered { background: #fbe4e4; color: #b83232; }
        .verify-badge.unrecorded { background: #f3f6f4; color: #5d7066; border: 1px solid #dfe7e2; }
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
        }
        .detail-cell {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--sips-border);
            font-size: 0.9rem;
        }
        .detail-cell:nth-child(odd) { border-right: 1px solid var(--sips-border); }
        .detail-cell-label {
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--sips-muted);
            margin-bottom: 0.3rem;
            font-weight: 700;
        }
        .detail-cell-value { font-weight: 700; color: var(--sips-text); }
        .hash-box {
            font-family: monospace;
            font-size: 0.78rem;
            word-break: break-all;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.6rem;
            padding: 0.6rem 0.8rem;
            color: #334155;
            line-height: 1.6;
        }
    </style>
</x-app-layout>