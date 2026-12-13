@extends('layouts.management')

@section('title', 'Versi Kriteria Asesmen')

@section('content')
    <header class="hd">
        <div>
            <h1>Versi Kriteria Asesmen</h1>
            <p class="mut">Terbitkan kriteria Sustainability dan Traceability. Total bobot setiap kategori harus tepat 100%.</p>
        </div>
        <span class="pbi">Sustainability Officer</span>
    </header>

    @if ($errors->any())
        <div class="alert er" role="alert">
            <ul style="margin:0; padding-left:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($versions->isNotEmpty())
        <section class="card">
            <div class="bar" style="align-items:center; margin-bottom:0;">
                <strong>Versi aktif: {{ $activeVersion ? 'v'.$activeVersion->version_number : 'Belum ada' }}</strong>
                <form method="GET" action="{{ route('officer.criteria.versions.index') }}" class="bar" style="align-items:center; margin:0;">
                    <label for="version">Riwayat versi</label>
                    <select id="version" name="version">
                        @foreach ($versions as $version)
                            <option value="{{ $version->id }}" @selected($version->id === $displayVersion?->id)>
                                v{{ $version->version_number }}{{ $version->is_active ? ' (aktif)' : ' (arsip)' }}
                            </option>
                        @endforeach
                    </select>
                    <button class="btn l" type="submit">Lihat versi</button>
                </form>
            </div>
            @if ($displayVersion)
                <p class="mut" style="margin-bottom:0;">
                    {{ $displayVersion->notes ?: 'Tidak ada catatan versi.' }}
                    @if ($displayVersion->creator)
                        <span> · Dibuat oleh {{ $displayVersion->creator->name }}</span>
                    @endif
                </p>
            @endif
        </section>
    @else
        <div class="alert er" role="status">Belum ada versi kriteria. Lengkapi kedua kategori untuk menerbitkan versi pertama.</div>
    @endif

    @if ($isReadOnly)
        <div class="alert ok" role="status">Versi arsip hanya dapat dilihat dan tidak mengubah kriteria aktif.</div>
    @endif

    <form method="POST" action="{{ route('officer.criteria.versions.store') }}" id="criteria-version-form">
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
            <section class="card category-card" data-category="{{ $category }}">
                <div class="hd">
                    <div>
                        <h2 style="margin:0 0 4px;">{{ $label }}</h2>
                        <p class="mut" style="margin:0;">Bobot seluruh kriteria dalam kategori harus tepat 100%.</p>
                    </div>
                    <span class="chip total-chip wa" aria-live="polite">Total <strong>0</strong>%</span>
                </div>
                <div class="tw">
                    <table>
                        <thead>
                            <tr>
                                <th>Kriteria</th>
                                <th>Pertanyaan asesmen</th>
                                <th>Referensi regulasi</th>
                                <th>Bobot (%)</th>
                                @unless ($isReadOnly)
                                    <th>Aksi</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $index => $item)
                                @php($rowKey = $category.'_'.$index)
                                <tr>
                                    <td>
                                        <input type="hidden" name="criteria[{{ $rowKey }}][category]" value="{{ $category }}">
                                        <input type="text" name="criteria[{{ $rowKey }}][name]" value="{{ old('criteria.'.$rowKey.'.name', $item->name) }}" maxlength="160" required @readonly($isReadOnly)>
                                    </td>
                                    <td><input type="text" name="criteria[{{ $rowKey }}][question_text]" value="{{ old('criteria.'.$rowKey.'.question_text', $item->question_text) }}" maxlength="255" required @readonly($isReadOnly)></td>
                                    <td><input type="text" name="criteria[{{ $rowKey }}][regulatory_reference]" value="{{ old('criteria.'.$rowKey.'.regulatory_reference', $item->regulatory_reference) }}" maxlength="255" @readonly($isReadOnly)></td>
                                    <td><input type="number" name="criteria[{{ $rowKey }}][weight_percentage]" value="{{ old('criteria.'.$rowKey.'.weight_percentage', number_format((float) $item->weight_percentage, 2, '.', '')) }}" min="0" max="100" step="0.01" required @readonly($isReadOnly)></td>
                                    @unless ($isReadOnly)
                                        <td><button class="btn d" type="button" data-remove-criterion>Hapus</button></td>
                                    @endunless
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @unless ($isReadOnly)
                    <button class="btn l" type="button" data-add-criterion>Tambah kriteria</button>
                @endunless
            </section>
        @endforeach

        @unless ($isReadOnly)
            <section class="card">
                <div class="bar" style="margin-bottom:0;">
                    <input type="text" name="notes" maxlength="255" value="{{ old('notes') }}" placeholder="Catatan versi (opsional)">
                    <button class="btn" type="submit" id="publish-version" disabled>Simpan sebagai versi berikutnya</button>
                </div>
            </section>
        @endunless
    </form>

    @unless ($isReadOnly)
        <template id="criterion-version-row">
            <tr>
                <td>
                    <input type="hidden" data-field="category">
                    <input type="text" data-field="name" maxlength="160" required>
                </td>
                <td><input type="text" data-field="question_text" maxlength="255" required></td>
                <td><input type="text" data-field="regulatory_reference" maxlength="255"></td>
                <td><input type="number" data-field="weight_percentage" value="0" min="0" max="100" step="0.01" required></td>
                <td><button class="btn d" type="button" data-remove-criterion>Hapus</button></td>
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
