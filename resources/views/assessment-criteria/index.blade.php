@extends('layouts.management')

@section('title', 'Versi Kriteria Asesmen')

@section('content')
    <header class="hd">
        <div>
            <h1>Versi Kriteria Asesmen</h1>
            <p class="mut">Atur kriteria Sustainability dan Traceability. Total bobot tiap kategori harus tepat 100%.</p>
        </div>
        <span class="pbi">PBI 10, Sprint 1</span>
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
        <div class="alert er" role="status">Belum ada versi kriteria. Buat versi pertama dengan mengisi kedua kategori di bawah.</div>
    @endif

    <form method="POST" action="{{ route('officer.criteria.versions.store') }}" id="criteria-form">
        @csrf
        @foreach ($categories as $category => $label)
            @php($items = $displayVersion?->criteria->where('category', $category) ?? collect())
            <section class="card category-card" data-category="{{ $category }}">
                <div class="hd">
                    <div>
                        <h2>{{ $label }}</h2>
                        <p class="mut">{{ $category === 'sustainability' ? 'Prinsip dan praktik keberlanjutan pemasok.' : 'Pencatatan asal dan aliran TBS.' }}</p>
                    </div>
                    <span class="chip total-chip wa" aria-live="polite">Total <strong>0</strong>%</span>
                </div>
                <div class="tw">
                    <table>
                        <thead>
                            <tr><th>Kriteria</th><th>Pertanyaan self-assessment</th><th>Bobot (%)</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $index => $item)
                                <tr>
                                    <td>
                                        <input type="text" name="criteria[{{ $category }}_{{ $index }}][name]" value="{{ $item->name }}" maxlength="160" required @readonly($isReadOnly)>
                                        <input type="hidden" name="criteria[{{ $category }}_{{ $index }}][category]" value="{{ $category }}">
                                    </td>
                                    <td><input type="text" name="criteria[{{ $category }}_{{ $index }}][question_text]" value="{{ $item->question_text }}" maxlength="255" required @readonly($isReadOnly)></td>
                                    <td><input type="number" name="criteria[{{ $category }}_{{ $index }}][weight_percentage]" value="{{ number_format((float) $item->weight_percentage, 2, '.', '') }}" min="0" max="100" step="0.01" required @readonly($isReadOnly)></td>
                                    <td>
                                        @unless ($isReadOnly)
                                            <button class="btn d remove" type="button" aria-label="Hapus kriteria">Hapus</button>
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @unless ($isReadOnly)
                    <button class="btn l add-criterion" type="button">Tambah kriteria</button>
                @endunless
            </section>
        @endforeach

        @unless ($isReadOnly)
            <section class="card">
                <div class="bar" style="margin-bottom:0;">
                    <input type="text" name="notes" maxlength="255" value="{{ old('notes') }}" placeholder="Catatan versi (opsional)">
                    <button class="btn" type="submit" id="save-button" disabled>Simpan sebagai versi berikutnya</button>
                </div>
            </section>
        @endunless
    </form>

    @if ($isReadOnly)
        <div class="alert ok" role="status">Versi arsip hanya dapat dilihat dan tidak mengubah kriteria aktif.</div>
    @endif

    <template id="criterion-row">
        <tr>
            <td><input type="text" data-field="name" maxlength="160" required><input type="hidden" data-field="category"></td>
            <td><input type="text" data-field="question_text" maxlength="255" required></td>
            <td><input type="number" data-field="weight_percentage" value="0" min="0" max="100" step="0.01" required></td>
            <td><button class="btn d remove" type="button" aria-label="Hapus kriteria">Hapus</button></td>
        </tr>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('criteria-form');
            const saveButton = document.getElementById('save-button');
            const template = document.getElementById('criterion-row');
            let rowId = 0;

            const updateCategory = (card) => {
                let total = 0;
                card.querySelectorAll('input[name*="[weight_percentage]"]').forEach((input) => {
                    total += Number(input.value) || 0;
                });
                const valid = Math.abs(total - 100) < 0.001;
                const chip = card.querySelector('.total-chip');
                chip.querySelector('strong').textContent = Number.isInteger(total) ? total : total.toFixed(2);
                chip.classList.toggle('ok', valid);
                chip.classList.toggle('wa', !valid);
                return valid;
            };

            const updateAll = () => {
                const valid = [...document.querySelectorAll('.category-card')].map(updateCategory).every(Boolean);
                if (saveButton) saveButton.disabled = !valid;
            };

            document.querySelectorAll('.category-card').forEach((card) => {
                card.addEventListener('input', updateAll);
                card.querySelector('.add-criterion')?.addEventListener('click', () => {
                    const fragment = template.content.cloneNode(true);
                    const category = card.dataset.category;
                    fragment.querySelectorAll('[data-field]').forEach((input) => {
                        const field = input.dataset.field;
                        input.name = `criteria[${category}_${rowId}][${field}]`;
                        if (field === 'category') input.value = category;
                    });
                    rowId += 1;
                    card.querySelector('tbody').appendChild(fragment);
                    updateAll();
                });
                card.addEventListener('click', (event) => {
                    if (event.target.classList.contains('remove')) {
                        event.target.closest('tr').remove();
                        updateAll();
                    }
                });
            });

            form.addEventListener('submit', (event) => {
                if (![...document.querySelectorAll('.category-card')].map(updateCategory).every(Boolean)) {
                    event.preventDefault();
                }
            });
            updateAll();
        });
    </script>
@endsection
