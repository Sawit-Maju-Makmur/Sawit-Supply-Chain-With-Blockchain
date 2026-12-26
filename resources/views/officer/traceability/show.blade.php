@extends('layouts.app')

@section('title', 'Detail Traceability TBS')
@section('topbar_subtitle', 'Rincian perjalanan batch TBS dari kebun asal hingga verifikasi di mill.')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        #traceability-map {
            height: 360px;
            min-height: 300px;
            width: 100%;
            z-index: 0;
        }
        .trace-step {
            border: 1px solid #DFE7E2;
            border-radius: 8px;
            padding: 16px;
            background-color: #F3F6F4;
        }
        .trace-step.done {
            border-color: #1F7A4F;
            background-color: #E2F2E9;
        }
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

    <x-ui.page-header
        eyebrow="Portal Sustainability Officer"
        :title="'Pelacakan ' . $pengirimanTbs->kode_batch"
        description="Perjalanan TBS dari lahan panen sampai penerimaan dan verifikasi di mill."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" size="sm" :href="route('officer.traceability.index')" icon="arrow_back">
                Kembali ke daftar
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->any())
        <x-ui.alert tone="danger" title="Validasi gagal" class="mb-5">
            <ul class="list-disc pl-5 m-0 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if (! $supplierOperable)
        <x-ui.alert tone="danger" title="Aksi operasional diblokir" class="mb-5">
            Aksi operasional diblokir: pemasok harus aktif dan seluruh dokumen legalitasnya berstatus disetujui, memiliki berkas, serta belum kedaluwarsa.
        </x-ui.alert>
    @endif

    {{-- Stepper Perjalanan TBS --}}
    <x-ui.card
        title="Perjalanan TBS"
        :subtitle="'Status saat ini: ' . (\App\Models\PengirimanTbs::STATUSES[$pengirimanTbs->status_pengiriman] ?? ucfirst($pengirimanTbs->status_pengiriman))"
        class="mb-6"
    >
        <x-slot:actions>
            <x-ui.status-chip tone="success">{{ number_format((float) $pengirimanTbs->berat_tbs_kg, 2, ',', '.') }} kg</x-ui.status-chip>
        </x-slot:actions>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            @foreach ($steps as $number => $label)
                @php $done = $number <= $currentStep; @endphp
                <div class="trace-step{{ $done ? ' done' : '' }}">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="w-7 h-7 rounded-full inline-flex items-center justify-center text-label-md tabular-nums {{ $done ? 'bg-primary text-white' : 'bg-border text-ink-muted' }}">
                            {{ $number }}
                        </span>
                        <strong class="text-label-lg text-deep">{{ $label }}</strong>
                    </div>
                    <div class="text-body-sm text-ink-muted space-y-0.5">
                        @if ($number === 1)
                            <div>Lahan Asal: {{ $lahan?->nama_kebun ?? 'Lahan tidak tersedia' }}</div>
                            <div>Pemasok: {{ $supplier?->name ?? 'Pemasok tidak tersedia' }}</div>
                            <div class="tabular-nums">Panen: {{ $pengirimanTbs->tanggal_panen?->format('d/m/Y') ?? 'Tanggal belum dicatat' }}</div>
                        @elseif ($number === 2)
                            @if ($pengirimanTbs->waktu_berangkat)
                                <div class="tabular-nums">Berangkat: {{ $pengirimanTbs->waktu_berangkat->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</div>
                            @else
                                <div>Belum berangkat</div>
                            @endif
                            @if ($latestScan?->scanned_at)
                                <div class="tabular-nums">Scan QR: {{ $latestScan->scanned_at->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</div>
                            @endif
                        @elseif ($number === 3)
                            @if (in_array($pengirimanTbs->status_pengiriman, ['tiba_di_mill', 'terverifikasi'], true))
                                <div class="tabular-nums">{{ $pengirimanTbs->waktu_tiba_mill?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Waktu tiba belum dicatat' }}</div>
                            @else
                                <div>Belum tiba</div>
                            @endif
                        @else
                            @if ($pengirimanTbs->status_pengiriman === 'terverifikasi')
                                <div class="tabular-nums">Diverifikasi: {{ $pengirimanTbs->updated_at?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Status terverifikasi' }}</div>
                                @if ($pengirimanTbs->verifier)
                                    <div>Oleh: {{ $pengirimanTbs->verifier->name }}</div>
                                @endif
                            @else
                                <div>Belum diverifikasi</div>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    {{-- Evaluasi Progres Traceability --}}
    <div class="mb-6">
        <x-ui.table>
            <x-slot:toolbar>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-headline-sm text-deep m-0">Evaluasi progres traceability</h2>
                        <p class="text-body-sm text-ink-muted mt-0.5 mb-0">Skor berbobot mengikuti tahap batch saat ini; ini menunjukkan progres, bukan verifikasi bukti tiap kriteria.</p>
                    </div>
                    @if ($traceabilityEvaluation['score'] !== null)
                        <span class="text-headline-md text-deep tabular-nums">{{ number_format($traceabilityEvaluation['score'], 2, ',', '.') }}%</span>
                    @else
                        <x-ui.status-chip tone="warning">{{ $traceabilityEvaluation['status'] }}</x-ui.status-chip>
                    @endif
                </div>
            </x-slot:toolbar>

            @if ($traceabilityCriteria->isNotEmpty())
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Kriteria</th>
                        <th class="px-4 py-3 text-right text-label-md uppercase text-ink-muted">Bobot</th>
                        <th class="px-5 py-3 text-right text-label-md uppercase text-ink-muted">Kontribusi progres</th>
                    </tr>
                </x-slot:head>
                @foreach ($traceabilityEvaluation['criteria'] as $item)
                    <tr class="hover:bg-row-hover transition-colors">
                        <td class="px-5 py-3.5 min-h-[48px]">
                            <div class="text-label-lg text-ink">{{ $item['criterion']->name }}</div>
                            @if ($item['criterion']->description)
                                <div class="text-body-sm text-ink-muted mt-0.5">{{ $item['criterion']->description }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right text-body-md text-ink-muted tabular-nums">{{ number_format((float) $item['criterion']->weight, 2, ',', '.') }}%</td>
                        <td class="px-5 py-3.5 text-right text-label-lg text-deep tabular-nums">{{ number_format($item['score'], 2, ',', '.') }}%</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td class="px-5 py-6 text-body-md text-ink-muted">
                        Belum ada kriteria traceability aktif. Tambahkan kriteria pada pengaturan asesmen officer.
                    </td>
                </tr>
            @endif
        </x-ui.table>
    </div>

    {{-- Asal Lahan & Profil Pemasok --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
        <x-ui.card title="1. Asal lahan">
            <dl class="grid grid-cols-1 sm:grid-cols-[155px_1fr] gap-x-4 gap-y-2.5 text-body-md m-0">
                <dt class="text-ink-muted font-medium">Nama kebun</dt>
                <dd class="text-ink m-0">{{ $lahan?->nama_kebun ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">Lokasi</dt>
                <dd class="text-ink m-0">{{ $lahan?->lokasi ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">Luas</dt>
                <dd class="text-ink tabular-nums m-0">{{ $lahan?->luas_ha ? number_format((float) $lahan->luas_ha, 2, ',', '.').' ha' : '-' }}</dd>

                <dt class="text-ink-muted font-medium">Status/dokumen lahan</dt>
                <dd class="text-ink m-0">{{ $lahan?->status_lahan ?? '-' }}{{ $lahan?->no_dokumen ? ' · '.$lahan->no_dokumen : '' }}</dd>

                <dt class="text-ink-muted font-medium">Panen</dt>
                <dd class="text-ink tabular-nums m-0">{{ $pengirimanTbs->tanggal_panen?->format('d/m/Y') }}</dd>

                <dt class="text-ink-muted font-medium">Catatan lahan</dt>
                <dd class="text-ink m-0">{{ $lahan?->keterangan ?: '-' }}</dd>
            </dl>
        </x-ui.card>

        <x-ui.card title="2. Profil pemasok">
            <dl class="grid grid-cols-1 sm:grid-cols-[155px_1fr] gap-x-4 gap-y-2.5 text-body-md m-0">
                <dt class="text-ink-muted font-medium">Nama</dt>
                <dd class="text-ink m-0">{{ $supplier?->name ?? 'Pemasok tidak tersedia' }}</dd>

                <dt class="text-ink-muted font-medium">Jenis</dt>
                <dd class="text-ink m-0">{{ $supplier?->type_label ?? '-' }}</dd>

                <dt class="text-ink-muted font-medium">Alamat</dt>
                <dd class="text-ink m-0">{{ $supplier?->address ?: '-' }}</dd>

                <dt class="text-ink-muted font-medium">Kabupaten</dt>
                <dd class="text-ink m-0">{{ $supplier?->regency ?: '-' }}</dd>

                <dt class="text-ink-muted font-medium">Telepon / email</dt>
                <dd class="text-ink m-0">{{ $supplier?->phone ?: '-' }}{{ $supplier?->email ? ' · '.$supplier->email : '' }}</dd>

                <dt class="text-ink-muted font-medium">Status pemasok</dt>
                <dd class="text-ink m-0">{{ $supplier?->status_label ?? '-' }}</dd>
            </dl>

            <div class="mt-4 pt-4 border-t border-border">
                <h3 class="text-label-lg text-deep m-0 mb-1.5">Status self-assessment</h3>
                @if ($assessment)
                    <p class="text-body-md text-ink tabular-nums m-0">
                        {{ $assessment->level }}
                        · {{ number_format((float) $assessment->percentage, 2, ',', '.') }}%
                        · diperbarui {{ $assessment->updated_at?->format('d/m/Y') }}
                    </p>
                @else
                    <p class="text-body-sm text-ink-muted m-0">Belum ada self-assessment untuk pemasok ini.</p>
                @endif
            </div>
        </x-ui.card>
    </div>

    {{-- Dokumen Legalitas & Logistik Mill --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
        <x-ui.card title="Dokumen legalitas lahan" :padded="false">
            @if ($lahan && $lahan->documents->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse min-w-[480px]">
                        <thead class="bg-table-head border-b border-border">
                            <tr>
                                <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Jenis</th>
                                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Status</th>
                                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Berlaku sampai</th>
                                <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Berkas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border bg-surface text-body-md">
                            @foreach ($lahan->documents as $document)
                                <tr class="hover:bg-row-hover">
                                    <td class="px-5 py-3 text-label-lg text-ink">{{ $document->type }}</td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-chip :status="$document->status">
                                            {{ \App\Models\Document::STATUSES[$document->status] ?? ucfirst($document->status) }}
                                        </x-ui.status-chip>
                                    </td>
                                    <td class="px-4 py-3 text-ink-muted tabular-nums">{{ $document->expires_at?->format('d/m/Y') ?? 'Tidak dicantumkan' }}</td>
                                    <td class="px-5 py-3">
                                        @if ($document->file_path)
                                            <a href="{{ route('officer.documents.download', $document) }}" class="text-label-md text-primary hover:underline">Lihat dokumen</a>
                                        @else
                                            <span class="text-body-sm text-ink-muted">Belum tersedia</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-5 sm:p-6">
                    <p class="text-body-md text-ink-muted m-0">Belum ada dokumen legalitas yang terhubung ke lahan ini.</p>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card title="3–4. Logistik dan penerimaan mill">
            <dl class="grid grid-cols-1 sm:grid-cols-[155px_1fr] gap-x-4 gap-y-2.5 text-body-md m-0">
                <dt class="text-ink-muted font-medium">Kode batch</dt>
                <dd class="text-ink tabular-nums m-0">{{ $pengirimanTbs->kode_batch }}</dd>

                <dt class="text-ink-muted font-medium">Mill tujuan</dt>
                <dd class="text-ink m-0">{{ $pengirimanTbs->nama_mill }}</dd>

                <dt class="text-ink-muted font-medium">Waktu berangkat</dt>
                <dd class="text-ink tabular-nums m-0">{{ $pengirimanTbs->waktu_berangkat?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Belum dicatat' }}</dd>

                <dt class="text-ink-muted font-medium">Waktu tiba</dt>
                <dd class="text-ink tabular-nums m-0">{{ $pengirimanTbs->waktu_tiba_mill?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Belum dicatat' }}</dd>

                <dt class="text-ink-muted font-medium">Diverifikasi oleh</dt>
                <dd class="text-ink m-0">{{ $pengirimanTbs->verifier?->name ?? 'Belum diverifikasi' }}</dd>

                <dt class="text-ink-muted font-medium">Catatan officer</dt>
                <dd class="text-ink m-0">{{ $pengirimanTbs->catatan_officer ?: '-' }}</dd>
            </dl>
        </x-ui.card>
    </div>

    {{-- Peta Asal Lahan --}}
    <x-ui.card title="Peta asal lahan" class="mb-6">
        @if ($hasMapData)
            <div id="traceability-map" style="height:360px;min-height:300px;width:100%;" class="rounded-control border border-border overflow-hidden" role="img" aria-label="Peta koordinat dan area lahan asal"></div>
        @else
            <p class="text-body-md text-ink-muted m-0">Koordinat dan poligon belum tersedia untuk lahan ini.</p>
        @endif
    </x-ui.card>

    {{-- Riwayat Scan QR --}}
    <div class="mb-6">
        <x-ui.table>
            <x-slot:toolbar>
                <h2 class="text-headline-sm text-deep m-0">Riwayat scan QR keberangkatan</h2>
            </x-slot:toolbar>
            @if ($scanEvents->isNotEmpty())
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Waktu scan</th>
                        <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Dipindai oleh</th>
                        <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Lokasi</th>
                    </tr>
                </x-slot:head>
                @foreach ($scanEvents as $scan)
                    <tr class="hover:bg-row-hover">
                        <td class="px-5 py-3.5 text-body-md text-ink tabular-nums">{{ $scan->scanned_at?->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</td>
                        <td class="px-4 py-3.5 text-body-md text-ink">{{ $scan->scanner?->name ?? 'Akun dihapus' }}</td>
                        <td class="px-5 py-3.5 text-body-md">
                            @if ($scan->latitude !== null && $scan->longitude !== null)
                                <a href="https://maps.google.com/?q={{ $scan->latitude }},{{ $scan->longitude }}" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline tabular-nums">
                                    {{ $scan->latitude }}, {{ $scan->longitude }}
                                </a>
                                @if ($scan->accuracy_m !== null)
                                    <span class="text-body-sm text-ink-muted">· akurasi ±{{ number_format((float) $scan->accuracy_m, 0, ',', '.') }} m</span>
                                @endif
                            @else
                                <span class="text-body-sm text-ink-muted">Lokasi GPS tidak tersedia</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td class="px-5 py-6 text-body-md text-ink-muted">Belum ada scan QR untuk memulai perjalanan batch ini.</td>
                </tr>
            @endif
        </x-ui.table>
    </div>

    {{-- Form Update Status --}}
    @if ($supplierOperable)
        <x-ui.card title="Perbarui status pengiriman">
            <form method="POST" action="{{ route('officer.traceability.status', $pengirimanTbs) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <div class="max-w-sm">
                    <x-ui.select name="status_pengiriman" required aria-label="Status pengiriman">
                        @foreach (\App\Models\PengirimanTbs::STATUSES as $status => $label)
                            <option value="{{ $status }}" @selected(old('status_pengiriman', $pengirimanTbs->status_pengiriman) === $status)>{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-ui.label for="catatan_officer">Catatan officer</x-ui.label>
                    <x-ui.textarea id="catatan_officer" name="catatan_officer" rows="3" maxlength="2000" placeholder="Catatan penerimaan atau hasil verifikasi">{{ old('catatan_officer', $pengirimanTbs->catatan_officer) }}</x-ui.textarea>
                </div>
                <x-ui.button type="submit" variant="primary" icon="save">Simpan status</x-ui.button>
            </form>
        </x-ui.card>
    @endif
@endsection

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
                    const area = L.polygon(coordinates, { color: '#1F7A4F', fillColor: '#5DB07A', fillOpacity: 0.3 }).addTo(map);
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
