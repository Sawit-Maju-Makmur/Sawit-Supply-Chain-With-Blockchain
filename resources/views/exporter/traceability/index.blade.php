<x-app-layout title="Traceability TBS – Eksportir">
    <div class="dashboard-header">
        <div>
            <p class="eyebrow">Traceability Pengiriman TBS</p>
            <h1 class="dashboard-title">Pantau Pengiriman ke Mill</h1>
        </div>
        <a href="{{ route('eksportir.dashboard') }}" class="pill-link" style="background:var(--sips-muted);">← Kembali ke Dashboard</a>
    </div>

    <div class="stats-grid">
        <article class="stat-card">
            <p class="stat-label">Total Batch</p>
            <p class="stat-value">{{ $statistics['total'] }}</p>
            <div class="stat-meta">Semua pengiriman TBS dalam sistem</div>
        </article>
        <article class="stat-card">
            <p class="stat-label">Dipanen</p>
            <p class="stat-value">{{ $statistics['dipanen'] }}</p>
            <div class="stat-meta">Sedang menunggu pengiriman</div>
        </article>
        <article class="stat-card">
            <p class="stat-label">Dalam Perjalanan</p>
            <p class="stat-value">{{ $statistics['dalam_perjalanan'] }}</p>
            <div class="stat-meta">Sedang dalam perjalanan ke mill</div>
        </article>
        <article class="stat-card">
            <p class="stat-label">Tiba di Mill</p>
            <p class="stat-value">{{ $statistics['tiba_di_mill'] }}</p>
            <div class="stat-meta">Sudah tiba, menunggu verifikasi</div>
        </article>
        <article class="stat-card">
            <p class="stat-label">Terverifikasi</p>
            <p class="stat-value">{{ $statistics['terverifikasi'] }}</p>
            <div class="stat-meta">Siap untuk proses ekspor</div>
        </article>
    </div>

    <section class="action-card">
        <h2 class="card-title">Daftar Pengiriman TBS</h2>

        <form method="GET" action="{{ route('eksportir.traceability.index') }}" style="display:flex; gap:0.75rem; margin-bottom:1.25rem; flex-wrap:wrap; align-items:flex-end;">
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                   placeholder="Cari kode batch, nama kebun, atau pemasok…"
                   style="flex:1; min-width:260px; padding:0.65rem 0.9rem; border:1px solid var(--sips-border); border-radius:0.65rem; font-size:0.88rem;">

            <select name="status_pengiriman"
                    style="padding:0.65rem 0.9rem; border:1px solid var(--sips-border); border-radius:0.65rem; font-size:0.88rem; background:#fff;">
                <option value="">Semua status</option>
                @foreach (\App\Models\PengirimanTbs::STATUSES as $key => $label)
                    <option value="{{ $key }}" {{ ($filters['status_pengiriman'] ?? '') === $key ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="pill-link" style="font-size:0.85rem; padding:0.65rem 1rem;">Filter</button>
            <a href="{{ route('eksportir.traceability.index') }}" class="pill-link" style="background:var(--sips-muted); font-size:0.85rem; padding:0.65rem 1rem;">Reset</a>
        </form>

        @if ($pengirimanTbs->isEmpty())
            <div style="text-align:center; padding:3rem 1rem; color:var(--sips-muted);">
                <div style="font-size:3.5rem; margin-bottom:1rem;">🚚</div>
                <p style="font-size:1.1rem; font-weight:600; margin:0 0 0.5rem;">Belum ada data pengiriman TBS.</p>
                <p style="margin:0 0 1.5rem; font-size:0.9rem;">Data pengiriman akan muncul setelah pemasok mencatat hasil panen dan memulai perjalanan.</p>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                    <thead>
                        <tr style="background:var(--sips-primary-soft); color:var(--sips-primary);">
                            <th style="padding:0.75rem 1rem; text-align:left;">Kode Batch</th>
                            <th style="padding:0.75rem 1rem; text-align:left;">Pemasok</th>
                            <th style="padding:0.75rem 1rem; text-align:left;">Lahan / Kebun</th>
                            <th style="padding:0.75rem 1rem; text-align:right;">Berat (kg)</th>
                            <th style="padding:0.75rem 1rem; text-align:center;">Status</th>
                            <th style="padding:0.75rem 1rem; text-align:center; border-radius:0 0.5rem 0.5rem 0;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengirimanTbs as $pengiriman)
                            <tr style="border-bottom:1px solid var(--sips-border);">
                                <td style="padding:0.75rem 1rem;">
                                    <span style="font-weight:700; font-family:monospace; color:var(--sips-primary);">
                                        {{ $pengiriman->kode_batch }}
                                    </span>
                                    @if ($pengiriman->open_issues_count > 0)
                                        <span class="record-badge" style="display:block; width:max-content; margin-top:0.35rem; background:#fff7d6; color:#92400e;">
                                            ⚠️ {{ $pengiriman->open_issues_count }} laporan terbuka
                                        </span>
                                    @endif
                                </td>
                                <td style="padding:0.75rem 1rem;">
                                    {{ $pengiriman->supplier?->name ?? $pengiriman->lahan?->supplier?->name ?? '-' }}
                                    <span style="display:block; font-size:0.78rem; color:var(--sips-muted);">
                                        {{ $pengiriman->supplier?->type_label ?? $pengiriman->lahan?->supplier?->type_label ?? '' }}
                                    </span>
                                </td>
                                <td style="padding:0.75rem 1rem;">
                                    {{ $pengiriman->lahan?->nama_kebun ?? '-' }}
                                </td>
                                <td style="padding:0.75rem 1rem; text-align:right; font-weight:700;">
                                    {{ number_format($pengiriman->berat_tbs_kg ?? 0, 2, ',', '.') }}
                                </td>
                                <td style="padding:0.75rem 1rem; text-align:center;">
                                    @php
                                        $statusColors = [
                                            'dipanen' => ['bg'=>'#fef9c3','color'=>'#92400e'],
                                            'dalam_perjalanan' => ['bg'=>'#dbeafe','color'=>'#1e40af'],
                                            'tiba_di_mill' => ['bg'=>'#fce7f3','color'=>'#9d174d'],
                                            'terverifikasi' => ['bg'=>'#dcfce7','color'=>'#166534'],
                                        ];
                                        $sc = $statusColors[$pengiriman->status_pengiriman] ?? ['bg'=>'#f1f5f9','color'=>'#475569'];
                                    @endphp
                                    <span style="
                                        display:inline-block;
                                        padding:0.25rem 0.65rem;
                                        border-radius:999px;
                                        font-size:0.75rem;
                                        font-weight:700;
                                        background:{{ $sc['bg'] }};
                                        color:{{ $sc['color'] }};
                                    ">
                                        {{ \App\Models\PengirimanTbs::STATUSES[$pengiriman->status_pengiriman] ?? ucfirst($pengiriman->status_pengiriman) }}
                                    </span>
                                </td>
                                <td style="padding:0.75rem 1rem; text-align:center;">
                                    <a href="{{ route('eksportir.traceability.show', $pengiriman) }}"
                                       class="pill-link"
                                       style="font-size:0.78rem; padding:0.4rem 0.8rem;">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:1.5rem;">
                {{ $pengirimanTbs->links() }}
            </div>
        @endif
    </section>
</x-app-layout>