<x-app-layout title="Detail Pengiriman TBS – Eksportir">
    <div class="dashboard-header">
        <div>
            <p class="eyebrow">Traceability Detail</p>
            <h1 class="dashboard-title">{{ $pengirimanTbs->kode_batch }}</h1>
        </div>
        <a href="{{ route('eksportir.traceability.index') }}" class="pill-link" style="background:var(--sips-muted);">← Kembali ke Daftar</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <div style="display:grid; grid-template-columns:1.4fr 1fr; gap:1.5rem; align-items:start;">

        <div style="display:flex; flex-direction:column; gap:1.25rem;">

            <section class="action-card">
                <h2 class="card-title">📋 Detail Pengiriman TBS</h2>
                <div>
                    <div class="detail-row">
                        <span class="detail-label">Kode Batch</span>
                        <span class="detail-value" style="font-family:monospace; color:var(--sips-primary); font-weight:700;">
                            {{ $pengirimanTbs->kode_batch }}
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status Pengiriman</span>
                        <span class="detail-value" style="font-weight:700; color:var(--sips-primary);">
                            {{ \App\Models\PengirimanTbs::STATUSES[$pengirimanTbs->status_pengiriman] ?? ucfirst($pengirimanTbs->status_pengiriman) }}
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Pemasok</span>
                        <span class="detail-value">{{ $pengirimanTbs->supplier?->name ?? $pengirimanTbs->lahan?->supplier?->name ?? '-' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Lahan / Kebun</span>
                        <span class="detail-value">{{ $pengirimanTbs->lahan?->nama_kebun ?? '-' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Lokasi Lahan</span>
                        <span class="detail-value">{{ $pengirimanTbs->lahan?->lokasi ?? '-' }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Berat TBS</span>
                        <span class="detail-value">{{ number_format($pengirimanTbs->berat_tbs_kg ?? 0, 2, ',', '.') }} kg</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Tanggal Panen</span>
                        <span class="detail-value">{{ $pengirimanTbs->tanggal_panen?->format('d M Y') ?? '-' }}</span>
                    </div>
                    @if ($pengirimanTbs->waktu_berangkat)
                        <div class="detail-row">
                            <span class="detail-label">Waktu Berangkat</span>
                            <span class="detail-value">{{ $pengirimanTbs->waktu_berangkat->copy()->timezone(config('app.timezone'))->format('d M Y H:i') }}</span>
                        </div>
                    @endif
                    @if ($pengirimanTbs->waktu_tiba_mill)
                        <div class="detail-row">
                            <span class="detail-label">Waktu Tiba di Mill</span>
                            <span class="detail-value">{{ $pengirimanTbs->waktu_tiba_mill->copy()->timezone(config('app.timezone'))->format('d M Y H:i') }}</span>
                        </div>
                    @endif
                    @if ($pengirimanTbs->catatan_officer)
                        <div class="detail-row">
                            <span class="detail-label">Catatan Officer</span>
                            <span class="detail-value" style="text-align:left; max-width:60%;">{{ $pengirimanTbs->catatan_officer }}</span>
                        </div>
                    @endif
                </div>
            </section>

            @if ($supplier)
            <section class="action-card">
                <h2 class="card-title">🏭 Informasi Pemasok</h2>
                <div>
                    <div class="detail-row">
                        <span class="detail-label">Nama Pemasok</span>
                        <span class="detail-value">{{ $supplier->name }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Tipe</span>
                        <span class="detail-value">{{ $supplier->type_label }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status</span>
                        <span class="detail-value" style="font-weight:700; color:{{ $supplier->isActive() ? '#16a34a' : '#dc2626' }};">
                            {{ $supplier->status_label }}
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">NIK / NPWP</span>
                        <span class="detail-value" style="font-family:monospace;">
                            {{ $supplier->nik ?? '-' }} / {{ $supplier->npwp ?? '-' }}
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Lokasi</span>
                        <span class="detail-value">{{ $supplier->formattedLocation() }}</span>
                    </div>
                </div>
            </section>
            @endif

            <section class="action-card">
                <h2 class="card-title">📄 Dokumen Legalitas</h2>
                @if ($documents->isEmpty())
                    <p style="margin:0; color:var(--sips-muted);">Belum ada dokumen legalitas yang tercatat untuk pemasok ini.</p>
                @else
                    <div class="action-list">
                        @foreach ($documents as $document)
                            <div class="action-item">
                                <div>
                                    <span class="action-name">{{ $document->type }}</span>
                                    <span class="action-sub">{{ $document->lahan?->nama_kebun ?? $document->plot?->name ?? 'Lahan tidak tersedia' }}</span>
                                </div>
                                <span class="record-badge" data-status="{{ $document->status }}">
                                    {{ \App\Models\Document::STATUSES[$document->status] ?? ucfirst($document->status) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="action-card">
                <h2 class="card-title">⚠️ Laporkan Masalah Batch</h2>
                @if ($pengirimanTbs->status_pengiriman === 'dipanen')
                    <p style="margin:0; color:var(--sips-muted);">Laporan tersedia setelah batch memulai perjalanan.</p>
                @elseif (! $supplier)
                    <p style="margin:0; color:var(--sips-muted);">Laporan tidak dapat dikirim karena pemasok batch tidak tersedia.</p>
                @else
                    <form method="POST" action="{{ route('eksportir.traceability.issues.store', $pengirimanTbs) }}" style="display:flex; flex-direction:column; gap:0.8rem;">
                        @csrf
                        <div>
                            <label for="issue-category" style="display:block; margin-bottom:0.3rem; font-weight:700;">Kategori</label>
                            <select id="issue-category" name="category" required style="width:100%; padding:0.65rem; border:1px solid var(--sips-border); border-radius:0.6rem;">
                                <option value="">Pilih kategori</option>
                                @foreach (\App\Models\BatchIssue::CATEGORIES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('category')" />
                        </div>
                        <div>
                            <label for="issue-severity" style="display:block; margin-bottom:0.3rem; font-weight:700;">Tingkat keparahan</label>
                            <select id="issue-severity" name="severity" required style="width:100%; padding:0.65rem; border:1px solid var(--sips-border); border-radius:0.6rem;">
                                <option value="">Pilih tingkat keparahan</option>
                                @foreach (\App\Models\BatchIssue::SEVERITIES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('severity') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('severity')" />
                        </div>
                        <div>
                            <label for="issue-title" style="display:block; margin-bottom:0.3rem; font-weight:700;">Judul</label>
                            <input id="issue-title" name="title" value="{{ old('title') }}" maxlength="150" required style="width:100%; padding:0.65rem; border:1px solid var(--sips-border); border-radius:0.6rem;">
                            <x-input-error class="mt-2" :messages="$errors->get('title')" />
                        </div>
                        <div>
                            <label for="issue-description" style="display:block; margin-bottom:0.3rem; font-weight:700;">Deskripsi</label>
                            <textarea id="issue-description" name="description" rows="4" minlength="10" maxlength="2000" required style="width:100%; padding:0.65rem; border:1px solid var(--sips-border); border-radius:0.6rem;">{{ old('description') }}</textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('description')" />
                        </div>
                        <button type="submit" class="pill-link" style="border:0; cursor:pointer; align-self:flex-start;">Kirim Laporan</button>
                    </form>
                @endif
            </section>

            <section class="action-card">
                <h2 class="card-title">📝 Riwayat Laporan Masalah</h2>
                @if ($pengirimanTbs->issues->isEmpty())
                    <p style="margin:0; color:var(--sips-muted);">Belum ada laporan masalah untuk batch ini.</p>
                @else
                    <div class="action-list">
                        @foreach ($pengirimanTbs->issues as $issue)
                            @php
                                $issueColors = [
                                    'rendah' => ['#dcfce7', '#166534'],
                                    'sedang' => ['#fff7d6', '#92400e'],
                                    'tinggi' => ['#fee2e2', '#991b1b'],
                                ];
                                [$severityBg, $severityColor] = $issueColors[$issue->severity] ?? ['#f1f5f9', '#475569'];
                            @endphp
                            <article class="action-item" style="align-items:flex-start;">
                                <div style="min-width:0;">
                                    <span class="action-name">{{ $issue->title }}</span>
                                    <span class="action-sub">{{ $issue->category_label }} · {{ $issue->created_at?->timezone(config('app.timezone'))->format('d M Y H:i') ?? '-' }}</span>
                                    <p style="margin:0.5rem 0 0; white-space:pre-line;">{{ $issue->description }}</p>
                                    @if ($issue->supplier_response)
                                        <p style="margin:0.5rem 0 0; color:var(--sips-muted);"><strong>Tanggapan pemasok:</strong> {{ $issue->supplier_response }}</p>
                                    @endif
                                </div>
                                <div style="display:flex; flex-direction:column; gap:0.35rem; align-items:flex-end; white-space:nowrap;">
                                    <span class="record-badge" style="background:{{ $severityBg }}; color:{{ $severityColor }};">{{ $issue->severity_label }}</span>
                                    <span class="record-badge">{{ $issue->status_label }}</span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

        </div>

        <div>

            <section class="action-card">
                <h2 class="card-title">⚙️ Aksi Operasional</h2>

                @if ($supplierOperable)
                    @if ($pengirimanTbs->status_pengiriman === 'dalam_perjalanan')
                        <form method="POST" action="{{ route('eksportir.traceability.receive', $pengirimanTbs) }}" style="display:inline;">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="pill-link" style="width:100%; margin-bottom:0.75rem; background:#0ea5e9;">
                                📥 Terima di Mill (Tiba di Mill)
                            </button>
                        </form>
                    @elseif ($pengirimanTbs->status_pengiriman === 'tiba_di_mill')
                        <form method="POST" action="{{ route('eksportir.traceability.verify', $pengirimanTbs) }}" style="display:inline;">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="pill-link" style="width:100%; margin-bottom:0.75rem; background:#059669;">
                                ✅ Verifikasi Batch (Siap Ekspor)
                            </button>
                        </form>
                    @elseif ($pengirimanTbs->status_pengiriman === 'terverifikasi')
                        <div style="width:100%; padding:0.65rem 1rem; background:var(--sips-success); color:var(--sips-success-text); border-radius:999px; font-size:0.85rem; font-weight:700; margin-bottom:0.75rem; text-align:center;">
                            ✅ Sudah Terverifikasi – Siap Ekspor
                        </div>
                    @else
                        <p style="margin:0; color:var(--sips-muted); font-size:0.85rem;">
                            Aksi operasional tersedia saat batch dalam status Dalam Perjalanan.
                        </p>
                    @endif
                @else
                    <div style="width:100%; padding:0.65rem 1rem; background:var(--sips-warning); color:var(--sips-warning-text); border-radius:999px; font-size:0.85rem; font-weight:700; margin-bottom:0.75rem; text-align:center;">
                        ⚠️ Diblokir: Pemasok belum aktif atau dokumen legalitas belum lengkap.
                    </div>
                    <p style="margin:0; color:var(--sips-muted); font-size:0.85rem;">
                        Hubungi manajemen untuk menyelesaikan verifikasi dokumen pemasok.
                    </p>
                @endif
            </section>

            @if ($pengirimanTbs->scanEvents->isNotEmpty())
            <section class="action-card">
                <h2 class="card-title">📍 Riwayat Scan QR</h2>
                <div style="display:flex; flex-direction:column; gap:0.75rem;">
                    @foreach ($pengirimanTbs->scanEvents as $scan)
                        <div style="padding:0.75rem 0.9rem; border:1px solid var(--sips-border); border-radius:0.9rem; background:#f9fdfb;">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem;">
                                <div>
                                    <span style="font-weight:700; color:var(--sips-text);">{{ $scan->scanner?->name ?? 'Akun dihapus' }}</span>
                                    <span style="display:block; font-size:0.8rem; color:var(--sips-muted); margin-top:0.2rem;">
                                        {{ $scan->scanned_at->copy()->timezone(config('app.timezone'))->format('d M Y H:i') }}
                                    </span>
                                </div>
                                @if ($scan->latitude !== null && $scan->longitude !== null)
                                    <div style="text-align:right;">
                                        <a href="https://maps.google.com/?q={{ $scan->latitude }},{{ $scan->longitude }}" target="_blank" rel="noopener noreferrer"
                                           style="font-size:0.8rem; color:var(--sips-primary); font-weight:600;">
                                            📍 Lihat di Peta
                                        </a>
                                        @if ($scan->accuracy_m !== null)
                                            <div style="font-size:0.75rem; color:var(--sips-muted); margin-top:0.15rem;">
                                                Akurasi ±{{ number_format((float) $scan->accuracy_m, 0, ',', '.') }} m
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div style="text-align:right; font-size:0.8rem; color:var(--sips-muted);">
                                        Lokasi GPS tidak tersedia
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
            @endif

        </div>
    </div>

    <style>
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
</x-app-layout>