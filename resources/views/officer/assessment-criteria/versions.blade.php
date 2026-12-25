@extends('layouts.app')

@section('title', 'Versi Kriteria Asesmen')
@section('topbar_subtitle', 'Penerbitan versi kriteria dan riwayat bobot asesmen sustainability & traceability.')

@push('styles')
    <style>
        .total-chip.ok {
            background-color: #E2F2E9;
            color: #1F7A4F;
        }
        .total-chip.wa {
            background-color: #FCEFD3;
            color: #A8670A;
        }
    </style>
@endpush

@section('content')
    <x-ui.page-header
        eyebrow="Portal Sustainability Officer"
        title="Versi Kriteria Asesmen"
        description="Terbitkan kriteria Sustainability dan Traceability. Total bobot setiap kategori harus tepat 100%."
    />

    @if ($errors->any())
        <x-ui.alert tone="danger" title="Validasi gagal" class="mb-5">
            <ul class="list-disc pl-5 m-0 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($versions->isNotEmpty())
        <x-ui.card class="mb-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-label-lg text-deep">Versi aktif:</span>
                    <x-ui.status-chip :tone="$activeVersion ? 'success' : 'neutral'">
                        {{ $activeVersion ? 'v'.$activeVersion->version_number : 'Belum ada' }}
                    </x-ui.status-chip>
                </div>

                <form method="GET" action="{{ route('officer.criteria.versions.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <label for="version" class="text-label-md text-ink-muted">Riwayat versi</label>
                    <select id="version" name="version" class="sips-select w-auto min-w-[180px]">
                        @foreach ($versions as $version)
                            <option value="{{ $version->id }}" @selected($version->id === $displayVersion?->id)>
                                v{{ $version->version_number }}{{ $version->is_active ? ' (aktif)' : ' (arsip)' }}
                            </option>
                        @endforeach
                    </select>
                    <x-ui.button variant="secondary" size="sm" type="submit" icon="history">Lihat versi</x-ui.button>
                </form>
            </div>

            @if ($displayVersion)
                <p class="text-body-sm text-ink-muted mt-3 pt-3 border-t border-border mb-0">
                    {{ $displayVersion->notes ?: 'Tidak ada catatan versi.' }}
                    @if ($displayVersion->creator)
                        <span> · Dibuat oleh {{ $displayVersion->creator->name }}</span>
                    @endif
                </p>
            @endif
        </x-ui.card>
    @else
        <x-ui.alert tone="warning" class="mb-5" role="status">
            Belum ada versi kriteria. Lengkapi kedua kategori untuk menerbitkan versi pertama.
        </x-ui.alert>
    @endif

    @if ($isReadOnly)
        <x-ui.alert tone="success" class="mb-5" role="status">
            Versi arsip hanya dapat dilihat dan tidak mengubah kriteria aktif.
        </x-ui.alert>
    @endif

    <form method="POST" action="{{ route('officer.criteria.versions.store') }}" id="criteria-version-form" class="space-y-6">
        @csrf
        @foreach ($categories as $category => $label)
            @php
                $items = $displayVersion?->criteria->where('category', $category) ?? collect();
                if ($items->isEmpty()) {
                    $items = collect([(object) [
                        'name' => '',
                        'question_text' => '',
                        'regulatory_reference' => '',
                        'weight_percentage' => '100',
                    ]]);
                }
            @endphp
            <section class="bg-surface border border-border rounded-card overflow-hidden category-card" data-category="{{ $category }}">
                <div class="px-5 sm:px-6 py-4 border-b border-border flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-headline-sm text-deep m-0">{{ $label }}</h2>
                        <p class="text-body-sm text-ink-muted mt-0.5 mb-0">Bobot seluruh kriteria dalam kategori harus tepat 100%.</p>
                    </div>
                    <span class="total-chip wa inline-flex items-center gap-1 rounded-full px-3 py-1 text-label-sm uppercase tabular-nums" aria-live="polite">
                        Total <strong>0</strong>%
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse min-w-[820px]">
                        <thead class="bg-table-head border-b border-border">
                            <tr>
                                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Kriteria</th>
                                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Pertanyaan asesmen</th>
                                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Referensi regulasi</th>
                                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Bobot (%)</th>
                                @unless ($isReadOnly)
                                    <th class="px-4 py-3 text-right text-label-md uppercase text-ink-muted">Aksi</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border bg-surface">
                            @foreach ($items as $index => $item)
                                @php($rowKey = $category.'_'.$index)
                                <tr class="hover:bg-row-hover">
                                    <td class="px-4 py-3">
                                        <input type="hidden" name="criteria[{{ $rowKey }}][category]" value="{{ $category }}">
                                        <input type="text" name="criteria[{{ $rowKey }}][name]" value="{{ old('criteria.'.$rowKey.'.name', $item->name) }}" maxlength="160" required @readonly($isReadOnly) class="sips-input min-w-[170px]">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="criteria[{{ $rowKey }}][question_text]" value="{{ old('criteria.'.$rowKey.'.question_text', $item->question_text) }}" maxlength="255" required @readonly($isReadOnly) class="sips-input min-w-[240px]">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="text" name="criteria[{{ $rowKey }}][regulatory_reference]" value="{{ old('criteria.'.$rowKey.'.regulatory_reference', $item->regulatory_reference) }}" maxlength="255" @readonly($isReadOnly) class="sips-input min-w-[170px]">
                                    </td>
                                    <td class="px-4 py-3">
                                        <input type="number" name="criteria[{{ $rowKey }}][weight_percentage]" value="{{ old('criteria.'.$rowKey.'.weight_percentage', number_format((float) $item->weight_percentage, 2, '.', '')) }}" min="0" max="100" step="0.01" required @readonly($isReadOnly) class="sips-input w-[110px] tabular-nums">
                                    </td>
                                    @unless ($isReadOnly)
                                        <td class="px-4 py-3 text-right">
                                            <x-ui.button variant="danger" size="sm" type="button" data-remove-criterion>Hapus</x-ui.button>
                                        </td>
                                    @endunless
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @unless ($isReadOnly)
                    <div class="px-5 sm:px-6 py-3.5 border-t border-border bg-canvas/40">
                        <x-ui.button variant="secondary" size="sm" type="button" icon="add" data-add-criterion>Tambah kriteria</x-ui.button>
                    </div>
                @endunless
            </section>
        @endforeach

        @unless ($isReadOnly)
            <x-ui.card>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="flex-1">
                        <x-ui.input type="text" name="notes" maxlength="255" value="{{ old('notes') }}" placeholder="Catatan versi (opsional)" aria-label="Catatan versi" />
                    </div>
                    <x-ui.button variant="primary" type="submit" id="publish-version" icon="publish" disabled>
                        Simpan sebagai versi berikutnya
                    </x-ui.button>
                </div>
            </x-ui.card>
        @endunless
    </form>

    @unless ($isReadOnly)
        <template id="criterion-version-row">
            <tr class="hover:bg-row-hover">
                <td class="px-4 py-3">
                    <input type="hidden" data-field="category">
                    <input type="text" data-field="name" maxlength="160" required class="sips-input min-w-[170px]">
                </td>
                <td class="px-4 py-3">
                    <input type="text" data-field="question_text" maxlength="255" required class="sips-input min-w-[240px]">
                </td>
                <td class="px-4 py-3">
                    <input type="text" data-field="regulatory_reference" maxlength="255" class="sips-input min-w-[170px]">
                </td>
                <td class="px-4 py-3">
                    <input type="number" data-field="weight_percentage" value="0" min="0" max="100" step="0.01" required class="sips-input w-[110px] tabular-nums">
                </td>
                <td class="px-4 py-3 text-right">
                    <button class="sips-btn sips-btn-danger sips-btn-sm" type="button" data-remove-criterion>Hapus</button>
                </td>
            </tr>
        </template>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('criteria-version-form');
                const publishButton = document.getElementById('publish-version');
                const template = document.getElementById('criterion-version-row');
                let rowId = 0;

                const updateCategory = (card) => {
                    const total = [...card.querySelectorAll('[name$="[weight_percentage]"]')]
                        .reduce((sum, input) => sum + (Number(input.value) || 0), 0);
                    const valid = Math.round(total * 100) === 10000;
                    const chip = card.querySelector('.total-chip');
                    chip.querySelector('strong').textContent = Number.isInteger(total) ? total : total.toFixed(2);
                    chip.classList.toggle('ok', valid);
                    chip.classList.toggle('wa', !valid);
                    return valid;
                };

                const updateAll = () => {
                    publishButton.disabled = ![...form.querySelectorAll('.category-card')].map(updateCategory).every(Boolean);
                };

                form.querySelectorAll('.category-card').forEach((card) => {
                    card.addEventListener('input', updateAll);
                    card.addEventListener('click', (event) => {
                        if (event.target.closest('[data-add-criterion]')) {
                            const fragment = template.content.cloneNode(true);
                            const category = card.dataset.category;
                            fragment.querySelectorAll('[data-field]').forEach((input) => {
                                const field = input.dataset.field;
                                input.name = `criteria[${category}_new${rowId}][${field}]`;
                                if (field === 'category') input.value = category;
                            });
                            rowId += 1;
                            card.querySelector('tbody').appendChild(fragment);
                            updateAll();
                        }

                        if (event.target.closest('[data-remove-criterion]')) {
                            event.target.closest('tr').remove();
                            updateAll();
                        }
                    });
                });

                form.addEventListener('submit', (event) => {
                    if (![...form.querySelectorAll('.category-card')].map(updateCategory).every(Boolean)) {
                        event.preventDefault();
                    }
                });

                updateAll();
            });
        </script>
    @endunless
@endsection
