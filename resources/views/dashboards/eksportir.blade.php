<x-app-layout title="Dashboard Eksportir">
    <div class="exporter-dashboard">
        <section class="exporter-hero">
            <div>
                <p class="exporter-eyebrow">Pusat Operasi Eksportir</p>
                <h1>Monitoring batch TBS</h1>
                <p class="exporter-intro">
                    Pantau kedatangan, verifikasi, dan volume batch yang sudah siap ekspor.
                    Ringkasan ini mencakup data seluruh sistem karena batch belum ditautkan ke akun eksportir tertentu.
                </p>
            </div>
            <div class="exporter-actions">
                <a href="{{ route('eksportir.scan.form') }}" class="exporter-button exporter-button-primary">Pindai QR</a>
                <a href="{{ route('eksportir.traceability.index') }}" class="exporter-button exporter-button-secondary">Semua batch</a>
            </div>
        </section>

        <section class="exporter-metrics" aria-label="Ringkasan status batch">
            <article class="exporter-metric metric-departure">
                <span class="metric-icon" aria-hidden="true">01</span>
                <p class="metric-label">Menunggu keberangkatan</p>
                <p class="metric-value">{{ number_format($waitingDepartureCount) }}</p>
                <p class="metric-note">Pemasok perlu memulai perjalanan</p>
            </article>
            <article class="exporter-metric metric-transit">
                <span class="metric-icon" aria-hidden="true">02</span>
                <p class="metric-label">Dalam perjalanan</p>
                <p class="metric-value">{{ number_format($inTransitCount) }}</p>
                <p class="metric-note">Menunggu diterima di mill</p>
            </article>
            <article class="exporter-metric metric-verification">
                <span class="metric-icon" aria-hidden="true">03</span>
                <p class="metric-label">Menunggu verifikasi</p>
                <p class="metric-value">{{ number_format($awaitingVerificationCount) }}</p>
                <p class="metric-note">Sudah tiba di mill</p>
            </article>
            <article class="exporter-metric metric-ready">
                <span class="metric-icon" aria-hidden="true">04</span>
                <p class="metric-label">Siap ekspor</p>
                <p class="metric-value">{{ number_format($readyForExportCount) }}</p>
                <p class="metric-note">Batch terverifikasi di sistem</p>
            </article>
        </section>

        <section class="exporter-volume">
            <div>
                <p class="volume-label">Volume batch siap ekspor</p>
                <p class="volume-value">{{ number_format($readyForExportWeightKg, 0, ',', '.') }} <span>kg</span></p>
            </div>
            <p class="volume-note">Total berat batch berstatus terverifikasi. Data ini belum mencakup pesanan atau manifest ekspor.</p>
        </section>

        <section class="exporter-volume" style="margin-top:1rem;">
            <div>
                <p class="volume-label">Laporan Saya</p>
                <p class="volume-value">{{ number_format($myBatchIssueCount) }}</p>
            </div>
            <a class="exporter-button exporter-button-secondary" href="{{ route('eksportir.issues.index') }}">Lihat laporan saya</a>
        </section>

        <div class="exporter-panels">
            <section class="exporter-panel">
                <div class="panel-heading">
                    <div>
                        <p class="panel-kicker">Antrean operasional</p>
                        <h2>Perlu tindakan</h2>
                    </div>
                    <span class="panel-count">{{ $shipmentsNeedingAttention->count() }} batch</span>
                </div>

                @if ($shipmentsNeedingAttention->isEmpty())
                    <div class="empty-state">
                        <strong>Tidak ada batch yang menunggu penerimaan atau verifikasi.</strong>
                        @if ($waitingDepartureCount > 0)
                            <span>{{ number_format($waitingDepartureCount) }} batch masih menunggu pemasok memulai perjalanan.</span>
                        @else
                            <span>Batch baru akan muncul di antrean setelah pemasok memulai pengiriman.</span>
                        @endif
                    </div>
                @else
                    <div class="shipment-list">
                        @foreach ($shipmentsNeedingAttention as $shipment)
                            <article class="shipment-row">
                                <div class="shipment-main">
                                    <div class="shipment-title-line">
                                        <strong>{{ $shipment->kode_batch }}</strong>
                                        <span class="shipment-status status-{{ $shipment->status_pengiriman }}">
                                            {{ \App\Models\PengirimanTbs::STATUSES[$shipment->status_pengiriman] ?? ucfirst($shipment->status_pengiriman) }}
                                        </span>
                                    </div>
                                    <span class="shipment-source">
                                        {{ $shipment->supplier?->name ?? $shipment->lahan?->supplier?->name ?? 'Pemasok tidak tersedia' }}
                                        · {{ $shipment->lahan?->nama_kebun ?? 'Lahan tidak tersedia' }}
                                    </span>
                                    <span class="shipment-meta">
                                        {{ number_format((float) $shipment->berat_tbs_kg, 0, ',', '.') }} kg
                                        · Diperbarui {{ $shipment->updated_at?->copy()->timezone(config('app.timezone'))->format('d M Y H:i') ?? '-' }}
                                    </span>
                                    @if (! $shipment->supplier_operable)
                                        <span class="shipment-warning">Aksi tertahan: legalitas pemasok belum memenuhi syarat.</span>
                                    @endif
                                </div>
                                <div class="shipment-action">
                                    <span>
                                        {{ $shipment->status_pengiriman === 'dalam_perjalanan' ? 'Perlu diterima' : 'Perlu diverifikasi' }}
                                    </span>
                                    <a href="{{ route('eksportir.traceability.show', $shipment) }}">Tinjau batch</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <aside class="exporter-panel">
                <div class="panel-heading">
                    <div>
                        <p class="panel-kicker">Batch terverifikasi</p>
                        <h2>Siap ekspor</h2>
                    </div>
                    <a class="panel-link" href="{{ route('eksportir.traceability.index', ['status_pengiriman' => 'terverifikasi']) }}">Lihat semua</a>
                </div>

                @if ($readyShipments->isEmpty())
                    <div class="empty-state">
                        <strong>Belum ada batch terverifikasi.</strong>
                        <span>Batch akan tercatat di sini setelah tiba di mill dan diverifikasi.</span>
                    </div>
                @else
                    <div class="ready-list">
                        @foreach ($readyShipments as $shipment)
                            <a class="ready-row" href="{{ route('eksportir.traceability.show', $shipment) }}">
                                <span>
                                    <strong>{{ $shipment->kode_batch }}</strong>
                                    <small>{{ $shipment->supplier?->name ?? $shipment->lahan?->supplier?->name ?? 'Pemasok tidak tersedia' }}</small>
                                </span>
                                <span class="ready-weight">{{ number_format((float) $shipment->berat_tbs_kg, 0, ',', '.') }} kg</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="workflow-note">
                    <strong>Alur batch</strong>
                    <span>Dipanen → Dalam perjalanan → Tiba di mill → Terverifikasi</span>
                </div>
            </aside>
        </div>
    </div>

    <style>
        .exporter-dashboard { display: flex; flex-direction: column; gap: 1.25rem; }
        .exporter-hero {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 2rem;
            padding: clamp(1.5rem, 4vw, 2.5rem);
            border-radius: 1.4rem;
            color: #fff;
            background: linear-gradient(120deg, #123f35, #176b51 68%, #25856a);
            box-shadow: 0 18px 40px rgba(18, 63, 53, 0.16);
        }
        .exporter-eyebrow, .panel-kicker, .volume-label {
            margin: 0 0 0.45rem;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            font-size: 0.7rem;
            font-weight: 800;
        }
        .exporter-eyebrow { color: #a7f3d0; }
        .exporter-hero h1 { margin: 0; font-size: clamp(1.7rem, 3vw, 2.35rem); letter-spacing: -0.04em; }
        .exporter-intro { max-width: 720px; margin: 0.7rem 0 0; color: rgba(255,255,255,0.82); line-height: 1.65; }
        .exporter-actions { display: flex; flex-shrink: 0; gap: 0.65rem; flex-wrap: wrap; }
        .exporter-button { padding: 0.7rem 1rem; border-radius: 0.7rem; font-size: 0.85rem; font-weight: 800; }
        .exporter-button-primary { color: #123f35; background: #d1fae5; }
        .exporter-button-secondary { color: #fff; border: 1px solid rgba(255,255,255,0.35); background: rgba(255,255,255,0.08); }
        .exporter-metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.85rem; }
        .exporter-metric { position: relative; padding: 1.15rem; overflow: hidden; border: 1px solid var(--sips-border); border-radius: 1rem; background: #fff; }
        .exporter-metric::before { position: absolute; inset: 0 auto 0 0; width: 4px; content: ""; background: #64748b; }
        .metric-departure::before { background: #a78bfa; }
        .metric-transit::before { background: #0ea5e9; }
        .metric-verification::before { background: #f59e0b; }
        .metric-ready::before { background: #16a34a; }
        .metric-icon { float: right; color: #94a3b8; font-size: 0.72rem; font-weight: 800; }
        .metric-label { margin: 0; color: #475569; font-size: 0.82rem; font-weight: 700; }
        .metric-value { margin: 0.35rem 0 0; color: #0f172a; font-size: 2rem; font-weight: 800; line-height: 1.1; }
        .metric-note { margin: 0.45rem 0 0; color: #64748b; font-size: 0.75rem; }
        .exporter-volume { display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; padding: 1.1rem 1.35rem; border: 1px solid #bbf7d0; border-radius: 1rem; background: #f0fdf4; }
        .volume-label { color: #166534; }
        .volume-value { margin: 0; color: #14532d; font-size: 1.7rem; font-weight: 800; }
        .volume-value span { font-size: 0.95rem; }
        .volume-note { max-width: 520px; margin: 0; color: #4b6355; font-size: 0.8rem; line-height: 1.5; text-align: right; }
        .exporter-panels { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(300px, 0.9fr); gap: 1.25rem; align-items: start; }
        .exporter-panel { min-width: 0; padding: 1.25rem; border: 1px solid var(--sips-border); border-radius: 1.1rem; background: #fff; box-shadow: var(--shadow-soft); }
        .panel-heading { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 0.85rem; }
        .panel-kicker { color: var(--sips-primary); }
        .panel-heading h2 { margin: 0; color: var(--sips-text); font-size: 1.15rem; letter-spacing: -0.02em; }
        .panel-count, .panel-link { color: #52635a; font-size: 0.78rem; font-weight: 700; }
        .panel-link { color: var(--sips-primary); }
        .shipment-list, .ready-list { display: flex; flex-direction: column; }
        .shipment-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 0; border-top: 1px solid #edf2ee; }
        .shipment-main { display: flex; min-width: 0; flex-direction: column; gap: 0.3rem; }
        .shipment-title-line { display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; color: #172a22; }
        .shipment-status { padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.68rem; font-weight: 800; }
        .status-dalam_perjalanan { color: #075985; background: #e0f2fe; }
        .status-tiba_di_mill { color: #92400e; background: #fef3c7; }
        .shipment-source, .shipment-meta { overflow: hidden; color: #64748b; font-size: 0.78rem; text-overflow: ellipsis; white-space: nowrap; }
        .shipment-warning { color: #b45309; font-size: 0.74rem; font-weight: 700; }
        .shipment-action { display: flex; flex-shrink: 0; flex-direction: column; align-items: flex-end; gap: 0.35rem; color: #475569; font-size: 0.72rem; }
        .shipment-action a { color: var(--sips-primary); font-size: 0.78rem; font-weight: 800; }
        .empty-state { display: flex; flex-direction: column; gap: 0.35rem; padding: 1.2rem 0; color: #64748b; font-size: 0.82rem; line-height: 1.5; }
        .empty-state strong { color: #334155; }
        .ready-row { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.85rem 0; border-top: 1px solid #edf2ee; color: inherit; }
        .ready-row > span:first-child { display: flex; min-width: 0; flex-direction: column; gap: 0.2rem; }
        .ready-row strong { overflow: hidden; color: #172a22; font-size: 0.82rem; text-overflow: ellipsis; white-space: nowrap; }
        .ready-row small { overflow: hidden; color: #64748b; font-size: 0.72rem; text-overflow: ellipsis; white-space: nowrap; }
        .ready-weight { flex-shrink: 0; color: #166534; font-size: 0.78rem; font-weight: 800; }
        .workflow-note { display: flex; flex-direction: column; gap: 0.4rem; margin-top: 1rem; padding: 0.85rem; border-radius: 0.75rem; color: #475569; background: #f8faf9; font-size: 0.75rem; line-height: 1.5; }
        .workflow-note strong { color: #1f3b2e; }
        @media (max-width: 900px) {
            .exporter-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .exporter-panels { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .exporter-hero, .exporter-volume { align-items: flex-start; flex-direction: column; }
            .exporter-volume { gap: 0.5rem; }
            .volume-note { text-align: left; }
            .exporter-actions { width: 100%; }
            .exporter-button { flex: 1; text-align: center; }
            .exporter-metrics { gap: 0.6rem; }
            .exporter-metric { padding: 0.9rem; }
            .shipment-row { align-items: flex-start; flex-direction: column; }
            .shipment-action { width: 100%; align-items: flex-start; }
        }
    </style>
</x-app-layout>
