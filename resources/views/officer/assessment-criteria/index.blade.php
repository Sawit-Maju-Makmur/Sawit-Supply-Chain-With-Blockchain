@extends('layouts.app')

@section('title', 'Kriteria Asesmen')
@section('topbar_subtitle', 'Pengaturan kriteria dan bobot evaluasi Sustainability serta Traceability.')

@section('content')
    <x-ui.page-header
        eyebrow="Portal Sustainability Officer"
        title="Kriteria dan Bobot Asesmen"
        description="Atur kriteria Sustainability dan Traceability. Total bobot kriteria aktif wajib tepat 100% pada setiap kategori."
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

    <div class="space-y-6">
        @foreach ($categories as $category => $label)
            @php
                $storedCriteria = $criteriaByCategory->get($category, collect());
                $rows = old('category') === $category
                    ? old('criteria', [])
                    : $storedCriteria->all();
                if (count($rows) === 0) {
                    $rows = [['name' => '', 'description' => '', 'regulatory_reference' => '', 'weight' => '100', 'active' => '1']];
                }
                $activeWeight = collect($rows)->sum(function ($row) {
                    $active = is_array($row) ? ($row['active'] ?? $row['is_active'] ?? false) : $row->is_active;
                    $deleted = is_array($row) ? ($row['delete'] ?? false) : false;
                    $weight = is_array($row) ? ($row['weight'] ?? 0) : $row->weight;

                    return filter_var($active, FILTER_VALIDATE_BOOLEAN) && ! filter_var($deleted, FILTER_VALIDATE_BOOLEAN)
                        ? (float) $weight
                        : 0;
                });
            @endphp

            <section class="bg-surface border border-border rounded-card overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-border flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-headline-sm text-deep m-0">{{ $label }}</h2>
                        <p class="text-body-sm text-ink-muted mt-0.5 mb-0 tabular-nums">
                            Bobot aktif saat ini: <strong class="text-ink">{{ number_format($activeWeight, 2, ',', '.') }}%</strong> / 100%
                        </p>
                    </div>
                    <x-ui.status-chip :tone="round($activeWeight, 2) === 100.0 ? 'success' : 'warning'">
                        {{ round($activeWeight, 2) === 100.0 ? 'Siap digunakan' : 'Belum 100%' }}
                    </x-ui.status-chip>
                </div>

                <form method="POST" action="{{ route('officer.criteria.update', $category) }}" data-criteria-form>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="category" value="{{ $category }}">

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse min-w-[980px]">
                            <thead class="bg-table-head border-b border-border">
                                <tr>
                                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Kriteria</th>
                                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Deskripsi</th>
                                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Referensi regulasi</th>
                                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Bobot (%)</th>
                                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Aktif</th>
                                    <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Aksi</th>
                                </tr>
                            </thead>
                            <tbody data-criteria-list class="divide-y divide-border bg-surface">
                                @foreach ($rows as $index => $criterion)
                                    @php
                                        $value = fn ($key, $fallback = '') => is_array($criterion)
                                            ? ($criterion[$key] ?? $fallback)
                                            : ($criterion->$key ?? $fallback);
                                        $criterionId = $value('id');
                                        $isActive = filter_var($value('active', $value('is_active', true)), FILTER_VALIDATE_BOOLEAN);
                                        $isDeleted = filter_var($value('delete', false), FILTER_VALIDATE_BOOLEAN);
                                    @endphp
                                    <tr class="hover:bg-row-hover align-top">
                                        <td class="px-4 py-3">
                                            <input type="hidden" name="criteria[{{ $index }}][id]" value="{{ $criterionId }}">
                                            <input type="text" name="criteria[{{ $index }}][name]" value="{{ $value('name') }}" maxlength="160" required placeholder="Nama kriteria" class="sips-input min-w-[190px]">
                                        </td>
                                        <td class="px-4 py-3">
                                            <textarea name="criteria[{{ $index }}][description]" maxlength="2000" placeholder="Jelaskan indikator yang dinilai" rows="2" class="sips-textarea min-w-[220px]">{{ $value('description') }}</textarea>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="text" name="criteria[{{ $index }}][regulatory_reference]" value="{{ $value('regulatory_reference') }}" maxlength="255" placeholder="Contoh: nomor regulasi/pasal" class="sips-input min-w-[190px]">
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="number" name="criteria[{{ $index }}][weight]" value="{{ $value('weight', '0') }}" min="0" max="100" step="0.01" required class="sips-input w-[110px] tabular-nums">
                                        </td>
                                        <td class="px-4 py-3 pt-5">
                                            <input type="hidden" name="criteria[{{ $index }}][active]" value="0">
                                            <label class="inline-flex items-center gap-2 text-body-md text-ink cursor-pointer">
                                                <input type="checkbox" name="criteria[{{ $index }}][active]" value="1" class="sips-checkbox" @checked($isActive)>
                                                <span>Aktif</span>
                                            </label>
                                        </td>
                                        <td class="px-4 py-3 pt-4">
                                            @if ($criterionId)
                                                <label class="inline-flex items-center gap-2 text-body-md text-status-danger cursor-pointer pt-1">
                                                    <input type="checkbox" name="criteria[{{ $index }}][delete]" value="1" class="sips-checkbox" @checked($isDeleted)>
                                                    <span>Hapus</span>
                                                </label>
                                            @else
                                                <button type="button" class="sips-btn sips-btn-danger sips-btn-sm" data-remove-row>Hapus baris</button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <template data-row-template>
                        <tr class="hover:bg-row-hover align-top">
                            <td class="px-4 py-3">
                                <input type="hidden" name="criteria[__INDEX__][id]" value="">
                                <input type="text" name="criteria[__INDEX__][name]" value="" maxlength="160" required placeholder="Nama kriteria" class="sips-input min-w-[190px]">
                            </td>
                            <td class="px-4 py-3">
                                <textarea name="criteria[__INDEX__][description]" maxlength="2000" placeholder="Jelaskan indikator yang dinilai" rows="2" class="sips-textarea min-w-[220px]"></textarea>
                            </td>
                            <td class="px-4 py-3">
                                <input type="text" name="criteria[__INDEX__][regulatory_reference]" value="" maxlength="255" placeholder="Contoh: nomor regulasi/pasal" class="sips-input min-w-[190px]">
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" name="criteria[__INDEX__][weight]" value="0" min="0" max="100" step="0.01" required class="sips-input w-[110px] tabular-nums">
                            </td>
                            <td class="px-4 py-3 pt-5">
                                <input type="hidden" name="criteria[__INDEX__][active]" value="0">
                                <label class="inline-flex items-center gap-2 text-body-md text-ink cursor-pointer">
                                    <input type="checkbox" name="criteria[__INDEX__][active]" value="1" class="sips-checkbox" checked>
                                    <span>Aktif</span>
                                </label>
                            </td>
                            <td class="px-4 py-3 pt-4">
                                <button type="button" class="sips-btn sips-btn-danger sips-btn-sm" data-remove-row>Hapus baris</button>
                            </td>
                        </tr>
                    </template>

                    <div class="px-5 sm:px-6 py-4 border-t border-border bg-canvas/40 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <x-ui.button type="button" variant="secondary" size="sm" icon="add" data-add-row>Tambah kriteria</x-ui.button>
                            <x-ui.button type="submit" variant="primary" size="sm" icon="save">Simpan {{ $label }}</x-ui.button>
                        </div>

                        @if ($storedCriteria->isNotEmpty())
                            <p class="text-body-sm text-ink-muted m-0 tabular-nums">
                                Terakhir diubah {{ optional($storedCriteria->max('updated_at'))->format('d/m/Y H:i') }}
                                oleh {{ $storedCriteria->sortByDesc('updated_at')->first()->updatedBy?->name ?? 'akun yang sudah dihapus' }}.
                            </p>
                        @endif
                    </div>
                </form>
            </section>
        @endforeach
    </div>

    <script>
        document.querySelectorAll('[data-criteria-form]').forEach(form => {
            let nextIndex = form.querySelectorAll('[data-criteria-list] tr').length;
            const list = form.querySelector('[data-criteria-list]');
            const template = form.querySelector('[data-row-template]');

            form.querySelector('[data-add-row]').addEventListener('click', () => {
                const row = template.content.cloneNode(true);
                row.querySelectorAll('[name]').forEach(input => {
                    input.name = input.name.replaceAll('__INDEX__', String(nextIndex));
                });
                list.appendChild(row);
                nextIndex += 1;
            });

            list.addEventListener('click', event => {
                if (event.target.matches('[data-remove-row]')) {
                    event.target.closest('tr').remove();
                }
            });
        });
    </script>
@endsection
