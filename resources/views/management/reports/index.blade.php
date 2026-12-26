@extends('layouts.app')

@section('title', 'Laporan Interaktif')
@section('topbar_subtitle', 'Ringkasan pemasok, keberlanjutan, traceability, dan dokumen untuk kebutuhan audit.')

@section('content')
    @php
        $viewerRole = \App\Http\Middleware\EnsureUserHasRole::roleOf(auth()->user());
        $portalLabel = $viewerRole === 'sustainability_officer' ? 'Portal Sustainability Officer' : 'Portal Management';
        $cards = [
            'suppliers' => ['Laporan pemasok', 'Identitas, lahan, status dokumen, dan riwayat perubahan status.', 'inventory_2'],
            'sustainability' => ['Laporan sustainability', 'Skor dan level self-assessment pemasok.', 'eco'],
            'traceability' => ['Laporan traceability', 'Batch TBS, status pengiriman, hash transaksi, dan integritas blockchain.', 'qr_code_scanner'],
            'expiry' => ['Laporan kedaluwarsa', 'Dokumen pemasok yang sudah atau akan kedaluwarsa dalam 90 hari.', 'event_busy'],
        ];
    @endphp

    <x-ui.page-header
        :eyebrow="$portalLabel"
        title="Laporan Interaktif"
        description="Ringkasan pemasok, keberlanjutan, traceability, dan dokumen untuk kebutuhan audit."
    />

    {{-- Summary KPI --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <x-ui.stat-card label="Total pemasok" :value="$metrics['total_suppliers']" icon="groups" iconTone="primary" />
        <x-ui.stat-card label="Pemasok kategori hijau" :value="$metrics['green_percent'] . '%'" icon="eco" iconTone="primary" />
        <x-ui.stat-card label="Batch terlacak penuh" :value="$metrics['full_trace']" icon="verified" iconTone="primary" />
        <x-ui.stat-card label="Dokumen kedaluwarsa ≤ 90 hari" :value="$metrics['expiring_documents']" icon="event_busy" :iconTone="$metrics['expiring_documents'] > 0 ? 'warning' : 'primary'" />
    </section>

    {{-- Filter Bar --}}
    <x-ui.card class="mb-6">
        <form method="GET" action="{{ route('management.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-label-md text-ink-muted mb-1">
                    Dari tanggal
                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="sips-input mt-1">
                </label>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-label-md text-ink-muted mb-1">
                    Sampai tanggal
                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="sips-input mt-1">
                </label>
            </div>
            <div class="lg:col-span-3">
                <label class="block text-label-md text-ink-muted mb-1">
                    Kategori assessment
                    <select id="category" name="category" class="sips-select mt-1">
                        @foreach (['Semua', 'Hijau', 'Kuning', 'Merah'] as $option)
                            <option value="{{ $option }}" @selected($filters['category'] === $option)>{{ $option }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="lg:col-span-3">
                <label class="block text-label-md text-ink-muted mb-1">
                    Tipe pemasok
                    <select id="supplier_type" name="supplier_type" class="sips-select mt-1">
                        <option value="Semua" @selected($filters['supplier_type'] === 'Semua')>Semua tipe</option>
                        @foreach (\App\Models\Supplier::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected($filters['supplier_type'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="lg:col-span-2 flex items-center gap-2 pb-1">
                <x-ui.button variant="primary" type="submit" icon="filter_list" class="flex-1">Terapkan filter</x-ui.button>
                @if ($filters['date_from'] || $filters['date_to'] || $filters['category'] !== 'Semua' || $filters['supplier_type'] !== 'Semua')
                    <x-ui.button variant="secondary" :href="route('management.reports.index')">Reset</x-ui.button>
                @endif
            </div>
        </form>
    </x-ui.card>

    {{-- Report Type Cards --}}
    <section class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
        @foreach ($cards as $key => [$title, $description, $icon])
            <x-ui.card :title="$title" :subtitle="$description">
                <x-slot:actions>
                    <x-ui.status-chip tone="success">{{ count($reportData[$key]) }} data</x-ui.status-chip>
                </x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button variant="secondary" size="sm" icon="visibility" :href="route('management.reports.preview', array_merge(['report' => $key], $filters))">Pratinjau</x-ui.button>
                    <x-ui.button variant="primary" size="sm" icon="picture_as_pdf" :href="route('management.reports.pdf', array_merge(['report' => $key], $filters))">PDF</x-ui.button>
                    <x-ui.button variant="secondary" size="sm" icon="table_view" :href="route('management.reports.excel', array_merge(['report' => $key], $filters))">Unduh CSV (bisa dibuka di Excel)</x-ui.button>
                    <x-ui.button variant="secondary" size="sm" icon="print" :href="route('management.reports.print', array_merge(['report' => $key], $filters))">Cetak</x-ui.button>
                </div>
            </x-ui.card>
        @endforeach
    </section>

    {{-- Preview Table --}}
    @if ($preview)
        <section id="preview">
            <x-ui.table minWidth="min-w-[840px]">
                <x-slot:toolbar>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-headline-sm text-deep m-0">{{ $cards[$preview][0] }}</h2>
                            <p class="text-body-sm text-ink-muted mt-0.5 mb-0">Pratinjau berdasarkan filter aktif.</p>
                        </div>
                        <x-ui.status-chip tone="success">{{ count($previewRows) }} data</x-ui.status-chip>
                    </div>
                </x-slot:toolbar>

                @if ($preview === 'suppliers')
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Pemasok</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Tipe</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Kabupaten</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Lahan / Luas</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Status</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Dokumen</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Perubahan status terakhir</th>
                            <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Diubah oleh</th>
                        </tr>
                    </x-slot:head>
                    @forelse ($previewRows as $row)
                        @php
                            $statusTone = match ($row['status_key']) {
                                'active' => 'success',
                                'inactive' => 'danger',
                                default => 'warning',
                            };
                            $documentTone = match ($row['documents']) {
                                'Lengkap' => 'success',
                                'Sebagian' => 'warning',
                                default => 'danger',
                            };
                        @endphp
                        <tr class="hover:bg-row-hover">
                            <td class="px-5 py-3.5 min-h-[48px] text-label-lg text-ink">{{ $row['name'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $row['type'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $row['regency'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink tabular-nums">{{ $row['lands'] }} / {{ number_format($row['area'], 2, ',', '.') }} ha</td>
                            <td class="px-4 py-3.5"><x-ui.status-chip :tone="$statusTone">{{ $row['status'] }}</x-ui.status-chip></td>
                            <td class="px-4 py-3.5"><x-ui.status-chip :tone="$documentTone">{{ $row['documents'] }}</x-ui.status-chip></td>
                            <td class="px-4 py-3.5 text-body-sm text-ink-muted">{{ $row['status_change'] }}</td>
                            <td class="px-5 py-3.5 text-body-sm text-ink-muted">{{ $row['status_changed_by'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-8 text-center text-body-md text-ink-muted">Tidak ada pemasok yang cocok dengan filter.</td></tr>
                    @endforelse
                @elseif ($preview === 'sustainability')
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Pemasok</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Tipe</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Level</th>
                            <th class="px-4 py-3 text-right text-label-md uppercase text-ink-muted">Skor</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Kategori</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Kelayakan</th>
                            <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Tanggal assessment</th>
                        </tr>
                    </x-slot:head>
                    @forelse ($previewRows as $row)
                        @php $categoryTone = ['Hijau' => 'success', 'Kuning' => 'warning', 'Merah' => 'danger'][$row['category']] ?? 'neutral'; @endphp
                        <tr class="hover:bg-row-hover">
                            <td class="px-5 py-3.5 min-h-[48px] text-label-lg text-ink">{{ $row['name'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $row['type'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink">{{ $row['level'] }}</td>
                            <td class="px-4 py-3.5 text-right text-label-lg text-deep tabular-nums">{{ number_format($row['score'], 2, ',', '.') }}%</td>
                            <td class="px-4 py-3.5"><x-ui.status-chip :tone="$categoryTone">{{ $row['category'] }}</x-ui.status-chip></td>
                            <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $row['eligibility'] }}</td>
                            <td class="px-5 py-3.5 text-body-md text-ink-muted tabular-nums">{{ $row['verified_at'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-body-md text-ink-muted">Tidak ada assessment yang cocok dengan filter.</td></tr>
                    @endforelse
                @elseif ($preview === 'traceability')
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Batch</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Pemasok</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Tipe</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Lahan / Kabupaten</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Komoditas / Berat</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Status</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Hash transaksi</th>
                            <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Integritas</th>
                        </tr>
                    </x-slot:head>
                    @forelse ($previewRows as $row)
                        @php $integrityTone = ['Valid' => 'success', 'Menunggu' => 'warning', 'Rusak' => 'danger'][$row['integrity']] ?? 'neutral'; @endphp
                        <tr class="hover:bg-row-hover">
                            <td class="px-5 py-3.5 min-h-[48px] text-label-lg text-deep tabular-nums">{{ $row['batch'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink">{{ $row['supplier'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $row['type'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink">{{ $row['land'] }}<div class="text-body-sm text-ink-muted">{{ $row['regency'] }}</div></td>
                            <td class="px-4 py-3.5 text-body-md text-ink tabular-nums">{{ $row['commodity'] }} / {{ number_format($row['weight'], 2, ',', '.') }} kg</td>
                            <td class="px-4 py-3.5 text-body-md text-ink">{{ $row['shipment_status'] }}<div class="text-body-sm text-ink-muted">{{ $row['mill_status'] }}</div></td>
                            <td class="px-4 py-3.5 text-body-sm font-mono text-ink-muted max-w-[180px] break-all">{{ $row['hash'] }}</td>
                            <td class="px-5 py-3.5"><x-ui.status-chip :tone="$integrityTone">{{ $row['integrity'] }}</x-ui.status-chip></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-8 text-center text-body-md text-ink-muted">Belum ada batch yang cocok dengan filter.</td></tr>
                    @endforelse
                @else
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Pemasok</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Dokumen</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Status dokumen</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Nomor</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Lahan</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Kedaluwarsa</th>
                            <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Sisa hari</th>
                            <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Status</th>
                        </tr>
                    </x-slot:head>
                    @forelse ($previewRows as $row)
                        @php $expiryTone = $row['status'] === 'Kedaluwarsa' ? 'danger' : 'warning'; @endphp
                        <tr class="hover:bg-row-hover">
                            <td class="px-5 py-3.5 min-h-[48px] text-label-lg text-ink">{{ $row['name'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink">{{ $row['document_type'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $row['document_status'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink-muted tabular-nums">{{ $row['document_number'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink-muted">{{ $row['land'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink-muted tabular-nums">{{ $row['expiry_date'] }}</td>
                            <td class="px-4 py-3.5 text-body-md text-ink tabular-nums">{{ $row['remaining_days'] }}</td>
                            <td class="px-5 py-3.5"><x-ui.status-chip :tone="$expiryTone">{{ $row['status'] }}</x-ui.status-chip></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-8 text-center text-body-md text-ink-muted">Tidak ada dokumen yang kedaluwarsa dalam rentang ini.</td></tr>
                    @endforelse
                @endif
            </x-ui.table>
        </section>
    @endif
@endsection
