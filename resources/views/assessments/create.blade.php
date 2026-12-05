@extends('layouts.app')

@section('title', 'Formulir Self-Assessment')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sawit.css') }}">
@endpush

@section('content')
    <h1 class="page-title">Formulir Mandiri (Self-Assessment)</h1>
    <p class="page-sub">
        Isi data kebun dan jawab setiap pernyataan untuk mengevaluasi tingkat kepatuhan
        praktik sustainability dan traceability kebun sawit Anda.
    </p>

    @unless ($supplierOperable)
        <div class="alert" role="status" style="background:#fff7ed;border:1px solid #fdba74;color:#9a3412;">
            Anda tetap dapat mengisi ulang self-assessment untuk memperbaiki skor. Namun, pemasok belum dapat
            beroperasi sampai status pemasok aktif dan dokumen legalitas terbaru disetujui serta masih berlaku.
            <a href="{{ route('pemasok.documents.index') }}" style="font-weight:600;text-decoration:underline;">Periksa dokumen legalitas</a>.
        </div>
    @endunless

    @if ($errors->any())
        <div class="alert alert-error">
            Terdapat {{ $errors->count() }} isian yang belum benar. Mohon periksa kembali formulir.
        </div>
    @endif

    <form method="POST" action="{{ route('assessments.store') }}" novalidate>
        @csrf

        {{-- ===== Data Kebun ===== --}}
        <div class="card">
            <h2>Data Usaha &amp; Kebun</h2>
            <div class="grid">
                <div>
                    <label class="lbl" for="supplier_name">Nama Petani / Usaha</label>
                    <input type="text" id="supplier_name" value="{{ $supplier->name }}" readonly aria-readonly="true">
                    <small>Diambil dari <a href="{{ route('pemasok.profile.edit') }}">Profil Usaha</a>.</small>
                </div>
                <div>
                    @php
                        $selectedLahanId = old('lahan_id', $lahans->first()->id);
                        $selectedLahan = $lahans->firstWhere('id', (int) $selectedLahanId) ?? $lahans->first();
                    @endphp
                    <label class="lbl" for="lahan_id">Pilih Lahan / Kebun <span class="req">*</span></label>
                    <select id="lahan_id" name="lahan_id">
                        @foreach ($lahans as $lahan)
                            <option value="{{ $lahan->id }}"
                                    data-luas="{{ $lahan->luas_ha }}"
                                    data-lokasi="{{ $lahan->lokasi }}"
                                    @selected((int) $selectedLahanId === (int) $lahan->id)>
                                {{ $lahan->nama_kebun }} ({{ $lahan->luas_ha }} Ha)
                            </option>
                        @endforeach
                    </select>
                    @error('lahan_id') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                <div class="full">
                    <label class="lbl" for="selected-lahan-lokasi">Lokasi Lahan</label>
                    <input type="text" id="selected-lahan-lokasi" value="{{ $selectedLahan->lokasi }}" readonly aria-readonly="true">
                    <small>Diambil otomatis dari data lahan terpilih. <a href="{{ route('lahan.index') }}">Kelola Data Lahan</a>.</small>
                </div>
                <div>
                    <label class="lbl" for="selected-lahan-luas">Luas Lahan (Ha)</label>
                    <input type="text" id="selected-lahan-luas" value="{{ $selectedLahan->luas_ha }}" readonly aria-readonly="true">
                </div>
                <div>
                    <label class="lbl" for="tahun_tanam">Tahun Tanam</label>
                    <input type="number" id="tahun_tanam" name="tahun_tanam" min="1980" max="{{ date('Y') }}" value="{{ old('tahun_tanam') }}">
                    @error('tahun_tanam') <div class="error-text">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        {{-- ===== Kuesioner ===== --}}
        @foreach ($categories as $category)
            <div class="card">
                <h2>{{ $category['title'] }}</h2>

                @foreach ($category['questions'] as $key => $text)
                    <div class="question">
                        <p>{{ $loop->iteration }}. {{ $text }}</p>
                        <div class="choices">
                            @foreach ($options as $value => $opt)
                                <label class="choice">
                                    <input type="radio" name="answers[{{ $key }}]" value="{{ $value }}"
                                           {{ old("answers.$key") === $value ? 'checked' : '' }}>
                                    <span>{{ $opt['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error("answers.$key") <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                @endforeach
            </div>
        @endforeach

        {{-- ===== Catatan ===== --}}
        <div class="card">
            <h2>Catatan Tambahan</h2>
            <textarea name="catatan" rows="3" placeholder="Opsional: kendala atau rencana perbaikan di kebun Anda...">{{ old('catatan') }}</textarea>
            @error('catatan') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="actions">
            <a href="{{ route('assessments.index') }}" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-primary">Kirim &amp; Evaluasi</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const lahanSelect = document.getElementById('lahan_id');
            const luasInput = document.getElementById('selected-lahan-luas');
            const lokasiInput = document.getElementById('selected-lahan-lokasi');

            if (!lahanSelect || !luasInput || !lokasiInput) {
                return;
            }

            lahanSelect.addEventListener('change', function () {
                const selected = lahanSelect.options[lahanSelect.selectedIndex];
                luasInput.value = selected.dataset.luas || '';
                lokasiInput.value = selected.dataset.lokasi || '';
            });
        });
    </script>
@endpush
