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

    @if (! $supplier->isProfileComplete())
        <div class="alert alert-error">
            <strong>Profil Usaha belum lengkap.</strong>
            Lengkapi Profil Usaha terlebih dahulu ({{ implode(', ', $supplier->missingProfileFields()) }}) sebelum mengisi self-assessment.
            <div style="margin-top: 0.75rem;">
                <a href="{{ route('pemasok.profile.edit') }}" class="btn btn-primary">Lengkapi Profil Usaha</a>
            </div>
        </div>
    @elseif ($lahans->isEmpty())
        <div class="alert alert-error">
            <strong>Belum ada data lahan.</strong>
            Anda harus mendaftarkan minimal satu lahan kebun terlebih dahulu sebelum mengisi self-assessment.
            <div style="margin-top: 0.75rem;">
                <a href="{{ route('lahan.create') }}" class="btn btn-primary">Tambah Data Lahan</a>
            </div>
        </div>
    @else
        @php
            $selectedLahanId = old('lahan_id', $lahans->first()->id);
            $selectedLahan = $lahans->firstWhere('id', (int) $selectedLahanId) ?? $lahans->first();
        @endphp

        @if ($errors->any())
            <div class="alert alert-error">
                Terdapat {{ $errors->count() }} isian yang belum benar. Mohon periksa kembali formulir.
            </div>
        @endif

        <form method="POST" action="{{ route('assessments.store') }}" novalidate>
            @csrf

            {{-- ===== Data Kebun ===== --}}
            <div class="card">
                <h2>Data Petani &amp; Kebun</h2>
                <div class="grid">
                    <div>
                        <span class="lbl">Nama Petani / Usaha</span>
                        <div class="p-2.5 border rounded bg-gray-50 text-sm font-semibold text-gray-800">
                            {{ $supplier->name }}
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Diambil dari Profil Usaha.
                            <a href="{{ route('pemasok.profile.edit') }}" class="underline text-green-700 font-semibold">Ubah di Profil Usaha</a>
                        </div>
                    </div>
                    <div>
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
                        <span class="lbl">Lokasi Lahan</span>
                        <div id="selected-lahan-lokasi" class="p-2.5 border rounded bg-gray-50 text-sm font-semibold text-gray-800">
                            {{ $selectedLahan->lokasi }}
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Diambil otomatis dari data lahan terpilih.
                            <a href="{{ route('lahan.index') }}" class="underline text-green-700 font-semibold">Kelola Data Lahan</a>
                        </div>
                    </div>
                    <div>
                        <span class="lbl">Luas Lahan (Ha)</span>
                        <div id="selected-lahan-luas" class="p-2.5 border rounded bg-gray-50 text-sm font-semibold text-gray-800">
                            {{ $selectedLahan->luas_ha }}
                        </div>
                        <div class="text-xs text-gray-500 mt-1">Diambil otomatis dari data lahan terpilih.</div>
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
    @endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('lahan_id');
    const luasEl = document.getElementById('selected-lahan-luas');
    const lokasiEl = document.getElementById('selected-lahan-lokasi');
    if (!select || !luasEl || !lokasiEl) return;

    const syncLahanPreview = () => {
        const opt = select.options[select.selectedIndex];
        if (!opt) return;
        luasEl.textContent = opt.dataset.luas || '-';
        lokasiEl.textContent = opt.dataset.lokasi || '-';
    };

    select.addEventListener('change', syncLahanPreview);
});
</script>
@endpush
