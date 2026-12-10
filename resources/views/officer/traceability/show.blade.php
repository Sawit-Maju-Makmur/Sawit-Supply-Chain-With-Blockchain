@extends('layouts.management')

@section('title', 'Detail Traceability TBS')

@push('styles')
    <style>
        .trace-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:16px 0}
        .trace-step{border:1px solid var(--br);border-radius:10px;padding:12px;background:var(--card)}
        .trace-step.done{border-color:var(--pr);background:var(--prs)}
        .trace-step .step-number{display:inline-flex;width:26px;height:26px;align-items:center;justify-content:center;border-radius:50%;background:var(--br);margin-right:6px;font-weight:700}
        .trace-step.done .step-number{background:var(--pr);color:#fff}
        .trace-step strong{display:block;margin-top:8px}
        #traceability-map{height:360px;min-height:300px;width:100%;border:1px solid var(--br);border-radius:10px;overflow:hidden}
        @media(max-width:760px){.trace-steps{grid-template-columns:1fr 1fr}}
        @media(max-width:480px){.trace-steps{grid-template-columns:1fr}}
    </style>
@endpush

@section('content')
    @php
        $lahan = $pengirimanTbs->lahan;
        $assessment = $supplier?->latestSelfAssessment;
        $scanEvents = $pengirimanTbs->scanEvents;
        $latestScan = $scanEvents->first();
        $scanCoordinates = $scanEvents
            ->filter(fn ($scan) => $scan->latitude !== null && $scan->longitude !== null)
            ->map(fn ($scan) => [
                'latitude' => (float) $scan->latitude,
                'longitude' => (float) $scan->longitude,
                'label' => 'QR scan · '.$scan->scanned_at?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            ])
            ->values();
        $hasMapData = ($lahan?->latitude !== null && $lahan?->longitude !== null)
            || (is_array($lahan?->polygon_coordinates) && count($lahan->polygon_coordinates) >= 3)
            || $scanCoordinates->isNotEmpty();
        $currentStep = match ($pengirimanTbs->status_pengiriman) {
            'dipanen' => 1,
            'dalam_perjalanan' => 2,
            'tiba_di_mill' => 3,
            'terverifikasi' => 4,
            default => 1,
        };
        $steps = [
            1 => 'Dipanen',
            2 => 'Dalam Perjalanan',
            3 => 'Tiba di Mill',
            4 => 'Terverifikasi',
        ];
    @endphp

    <div class="hd">
        <div>
            <h1>Pelacakan {{ $pengirimanTbs->kode_batch }}</h1>
            <p class="mut">Perjalanan TBS dari lahan panen sampai penerimaan dan verifikasi di mill.</p>
        </div>
        <a href="{{ route('officer.traceability.index') }}" class="btn l">Kembali ke daftar</a>
    </div>

    @if ($errors->any())
        <div class="alert er" role="alert">
            <ul style="margin:0; padding-left:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if (session('error'))
        <div class="alert er" role="alert">{{ session('error') }}</div>
    @endif
    @if (! $supplierOperable)
        <div class="alert er" role="alert">
            Aksi operasional diblokir: pemasok harus aktif dan seluruh dokumen legalitasnya berstatus disetujui, memiliki berkas, serta belum kedaluwarsa.
        </div>
    @endif

    <section class="card">
        <div class="hd">
            <div>
                <h3 style="margin-bottom:4px;">Perjalanan TBS</h3>
                <span class="mut">Status saat ini: {{ \App\Models\PengirimanTbs::STATUSES[$pengirimanTbs->status_pengiriman] ?? ucfirst($pengirimanTbs->status_pengiriman) }}</span>
            </div>
            <strong>{{ number_format((float) $pengirimanTbs->berat_tbs_kg, 2, ',', '.') }} kg</strong>
        </div>
        <div class="trace-steps">
            @foreach ($steps as $number => $label)
                <div class="trace-step {{ $number <= $currentStep ? 'done' : '' }}">
                    <span class="step-number">{{ $number }}</span>
                    <strong>{{ $label }}</strong>
                    <span class="step-detail mut">
                        @if ($number === 1)
                            Lahan Asal: {{ $lahan?->nama_kebun ?? 'Lahan tidak tersedia' }}
                            <br>
                            Pemasok: {{ $supplier?->name ?? 'Pemasok tidak tersedia' }}
                            <br>
                            Panen: {{ $pengirimanTbs->tanggal_panen?->format('d/m/Y') ?? 'Tanggal belum dicatat' }}
                        @elseif ($number === 2)
                            @if ($pengirimanTbs->waktu_berangkat)
                                Berangkat: {{ $pengirimanTbs->waktu_berangkat->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            @else
                                Belum berangkat
                            @endif
                            @if ($latestScan?->scanned_at)
                                <br>
                                Scan QR: {{ $latestScan->scanned_at->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            @endif
                        @elseif ($number === 3)
                            @if (in_array($pengirimanTbs->status_pengiriman, ['tiba_di_mill', 'terverifikasi'], true))
                                {{ $pengirimanTbs->waktu_tiba_mill?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Waktu tiba belum dicatat' }}
                            @else
                                Belum tiba
                            @endif
                        @else
                            @if ($pengirimanTbs->status_pengiriman === 'terverifikasi')
                                Diverifikasi:
                                {{ $pengirimanTbs->updated_at?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Status terverifikasi' }}
                                @if ($pengirimanTbs->verifier)
                                    <br>
                                    Oleh: {{ $pengirimanTbs->verifier->name }}
                                @endif
                            @else
                                Belum diverifikasi
                            @endif
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card">
        <div class="hd">
            <div>
                <h3 style="margin-bottom:4px;">Evaluasi progres traceability</h3>
                <span class="mut">Skor berbobot mengikuti tahap batch saat ini; ini menunjukkan progres, bukan verifikasi bukti tiap kriteria.</span>
            </div>
            @if ($traceabilityEvaluation['score'] !== null)
                <strong>{{ number_format($traceabilityEvaluation['score'], 2, ',', '.') }}%</strong>
            @else
                <span class="chip wa">{{ $traceabilityEvaluation['status'] }}</span>
            @endif
        </div>
        @if ($traceabilityCriteria->isNotEmpty())
            <div class="tw">
                <table>
                    <thead>
                        <tr><th>Kriteria</th><th>Bobot</th><th>Kontribusi progres</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($traceabilityEvaluation['criteria'] as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item['criterion']->name }}</strong>
                                    @if ($item['criterion']->description)
                                        <div class="mut">{{ $item['criterion']->description }}</div>
                                    @endif
                                </td>
                                <td>{{ number_format((float) $item['criterion']->weight, 2, ',', '.') }}%</td>
                                <td>{{ number_format($item['score'], 2, ',', '.') }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mut" style="margin:0;">Belum ada kriteria traceability aktif. Tambahkan kriteria pada pengaturan asesmen officer.</p>
        @endif
    </section>

    <div class="grid2">
        <section class="card">
            <h3>1. Asal lahan</h3>
            <dl>
                <dt>Nama kebun</dt><dd>{{ $lahan?->nama_kebun ?? '-' }}</dd>
                <dt>Lokasi</dt><dd>{{ $lahan?->lokasi ?? '-' }}</dd>
                <dt>Luas</dt><dd>{{ $lahan?->luas_ha ? number_format((float) $lahan->luas_ha, 2, ',', '.').' ha' : '-' }}</dd>
                <dt>Status/dokumen lahan</dt><dd>{{ $lahan?->status_lahan ?? '-' }}{{ $lahan?->no_dokumen ? ' · '.$lahan->no_dokumen : '' }}</dd>
                <dt>Panen</dt><dd>{{ $pengirimanTbs->tanggal_panen?->format('d/m/Y') }}</dd>
                <dt>Catatan lahan</dt><dd>{{ $lahan?->keterangan ?: '-' }}</dd>
            </dl>
        </section>

        <section class="card">
            <h3>2. Profil pemasok</h3>
            <dl>
                <dt>Nama</dt><dd>{{ $supplier?->name ?? 'Pemasok tidak tersedia' }}</dd>
                <dt>Jenis</dt><dd>{{ $supplier?->type_label ?? '-' }}</dd>
                <dt>Alamat</dt><dd>{{ $supplier?->address ?: '-' }}</dd>
                <dt>Kabupaten</dt><dd>{{ $supplier?->regency ?: '-' }}</dd>
                <dt>Telepon / email</dt><dd>{{ $supplier?->phone ?: '-' }}{{ $supplier?->email ? ' · '.$supplier->email : '' }}</dd>
                <dt>Status pemasok</dt><dd>{{ $supplier?->status_label ?? '-' }}</dd>
            </dl>
            <hr style="border:0;border-top:1px solid var(--br);margin:14px 0;">
            <h3>Status self-assessment</h3>
            @if ($assessment)
                <p style="margin:0;">
                    {{ $assessment->level }}
                    · {{ number_format((float) $assessment->percentage, 2, ',', '.') }}%
                    · diperbarui {{ $assessment->updated_at?->format('d/m/Y') }}
                </p>
            @else
                <p class="mut" style="margin:0;">Belum ada self-assessment untuk pemasok ini.</p>
            @endif
        </section>
    </div>

    <div class="grid2">
        <section class="card">
            <h3>Dokumen legalitas lahan</h3>
            @if ($lahan && $lahan->documents->isNotEmpty())
                <div class="tw">
                    <table style="min-width:500px;">
                        <thead><tr><th>Jenis</th><th>Status</th><th>Berlaku sampai</th><th>Berkas</th></tr></thead>
                        <tbody>
                            @foreach ($lahan->documents as $document)
                                <tr>
                                    <td>{{ $document->type }}</td>
                                    <td>{{ \App\Models\Document::STATUSES[$document->status] ?? ucfirst($document->status) }}</td>
                                    <td>{{ $document->expires_at?->format('d/m/Y') ?? 'Tidak dicantumkan' }}</td>
                                    <td>
                                        @if ($document->file_path)
                                            <a href="{{ route('officer.traceability.documents.download', $document) }}">Lihat dokumen</a>
                                        @else
                                            <span class="mut">Belum tersedia</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mut">Belum ada dokumen legalitas yang terhubung ke lahan ini.</p>
            @endif
        </section>

        <section class="card">
            <h3>3–4. Logistik dan penerimaan mill</h3>
            <dl>
                <dt>Kode batch</dt><dd>{{ $pengirimanTbs->kode_batch }}</dd>
                <dt>Mill tujuan</dt><dd>{{ $pengirimanTbs->nama_mill }}</dd>
                <dt>Waktu berangkat</dt><dd>{{ $pengirimanTbs->waktu_berangkat?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Belum dicatat' }}</dd>
                <dt>Waktu tiba</dt><dd>{{ $pengirimanTbs->waktu_tiba_mill?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Belum dicatat' }}</dd>
                <dt>Diverifikasi oleh</dt><dd>{{ $pengirimanTbs->verifier?->name ?? 'Belum diverifikasi' }}</dd>
                <dt>Catatan officer</dt><dd>{{ $pengirimanTbs->catatan_officer ?: '-' }}</dd>
            </dl>
        </section>
    </div>

    <section class="card">
        <h3>Peta asal lahan</h3>
        @if ($hasMapData)
            <div id="traceability-map" style="height:360px;min-height:300px;width:100%;" role="img" aria-label="Peta koordinat dan area lahan asal"></div>
        @else
            <p class="mut" style="margin:0;">Koordinat dan poligon belum tersedia untuk lahan ini.</p>
        @endif
    </section>

    <section class="card">
        <h3>Riwayat scan QR keberangkatan</h3>
        @if ($scanEvents->isNotEmpty())
            <div class="tw">
                <table>
                    <thead><tr><th>Waktu scan</th><th>Dipindai oleh</th><th>Lokasi</th></tr></thead>
                    <tbody>
                        @foreach ($scanEvents as $scan)
                            <tr>
                                <td>{{ $scan->scanned_at?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $scan->scanner?->name ?? 'Akun dihapus' }}</td>
                                <td>
                                    @if ($scan->latitude !== null && $scan->longitude !== null)
                                        <a href="https://maps.google.com/?q={{ $scan->latitude }},{{ $scan->longitude }}" target="_blank" rel="noopener noreferrer">
                                            {{ $scan->latitude }}, {{ $scan->longitude }}
                                        </a>
                                        @if ($scan->accuracy_m !== null)
                                            <span class="mut">· akurasi ±{{ number_format((float) $scan->accuracy_m, 0, ',', '.') }} m</span>
                                        @endif
                                    @else
                                        <span class="mut">Lokasi GPS tidak tersedia</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mut" style="margin:0;">Belum ada scan QR untuk memulai perjalanan batch ini.</p>
        @endif
    </section>

    @if ($supplierOperable)
    <section class="card">
        <h3>Perbarui status pengiriman</h3>
        <form method="POST" action="{{ route('officer.traceability.status', $pengirimanTbs) }}">
            @csrf
            @method('PATCH')
            <div class="bar">
                <select name="status_pengiriman" required aria-label="Status pengiriman">
                    @foreach (\App\Models\PengirimanTbs::STATUSES as $status => $label)
                        <option value="{{ $status }}" @selected(old('status_pengiriman', $pengirimanTbs->status_pengiriman) === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <label for="catatan_officer" style="display:block;margin-bottom:6px;">Catatan officer</label>
            <textarea id="catatan_officer" name="catatan_officer" maxlength="2000" placeholder="Catatan penerimaan atau hasil verifikasi">{{ old('catatan_officer', $pengirimanTbs->catatan_officer) }}</textarea>
            <button type="submit" class="btn" style="margin-top:10px;">Simpan status</button>
        </form>
    </section>
    @endif
@endsection

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@push('scripts')
    @if ($hasMapData)
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            const lahanMapData = {{ \Illuminate\Support\Js::from([
                'latitude' => $lahan?->latitude === null ? null : (float) $lahan->latitude,
                'longitude' => $lahan?->longitude === null ? null : (float) $lahan->longitude,
                'polygon' => $lahan->polygon_coordinates ?? [],
                'scans' => $scanCoordinates,
                'name' => $lahan->nama_kebun,
            ]) }};
            const validPoint = point => Array.isArray(point)
                && point.length >= 2
                && Number.isFinite(Number(point[0]))
                && Number.isFinite(Number(point[1]))
                && Number(point[0]) >= -90
                && Number(point[0]) <= 90
                && Number(point[1]) >= -180
                && Number(point[1]) <= 180;
            const coordinates = Array.isArray(lahanMapData.polygon)
                ? lahanMapData.polygon.filter(validPoint).map(point => [Number(point[0]), Number(point[1])])
                : [];
            const hasPin = lahanMapData.latitude !== null
                && lahanMapData.longitude !== null
                && validPoint([lahanMapData.latitude, lahanMapData.longitude]);
            const scanPoints = Array.isArray(lahanMapData.scans)
                ? lahanMapData.scans.filter(scan => validPoint([scan.latitude, scan.longitude]))
                : [];

            if (document.getElementById('traceability-map')) {
                const map = L.map('traceability-map');
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                if (coordinates.length >= 3) {
                    const area = L.polygon(coordinates).addTo(map);
                }

                if (hasPin) {
                    L.marker([lahanMapData.latitude, lahanMapData.longitude])
                        .addTo(map)
                        .bindPopup(lahanMapData.name);
                }

                scanPoints.forEach(scan => {
                    L.marker([Number(scan.latitude), Number(scan.longitude)])
                        .addTo(map)
                        .bindPopup(scan.label);
                });

                const allPoints = coordinates
                    .concat(hasPin ? [[lahanMapData.latitude, lahanMapData.longitude]] : [])
                    .concat(scanPoints.map(scan => [Number(scan.latitude), Number(scan.longitude)]));
                if (allPoints.length > 1) {
                    map.fitBounds(L.latLngBounds(allPoints), { padding: [20, 20] });
                } else if (allPoints.length === 1) {
                    map.setView(allPoints[0], 14);
                } else {
                    map.setView([-0.5, 101.5], 5);
                }
            }
        </script>
    @endif
@endpush
