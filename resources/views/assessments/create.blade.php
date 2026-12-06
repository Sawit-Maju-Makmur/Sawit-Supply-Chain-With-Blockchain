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

        {{-- ===== Data Petani & Kebun (drill down dari relasi DB) ===== --}}
        <div class="card">
            <h2>Data Petani &amp; Kebun</h2>

            @if ($lahans->isEmpty())
                <div class="alert alert-error">
                    Anda belum memiliki data kebun.
                    <a href="{{ route('lahan.create') }}" style="font-weight:600;">Tambah data lahan</a>
                    terlebih dahulu sebelum mengisi self-assessment.
                </div>
            @endif

            <div class="grid">
                <div>
                    <label class="lbl" for="nama_petani">Nama Petani</label>
                    <input type="text" id="nama_petani" value="{{ $supplier->name }}" readonly>
                </div>
                <div>
                    <label class="lbl" for="lahan_id">Pilih Kebun <span class="req">*</span></label>
                    <select id="lahan_id" name="lahan_id" {{ $lahans->isEmpty() ? 'disabled' : '' }}>
                        <option value="">-- Pilih kebun --</option>
                        @foreach ($lahans as $lahan)
                            <option value="{{ $lahan->id }}"
                                    data-lokasi="{{ $lahan->lokasi }}"
                                    data-luas="{{ $lahan->luas_ha }}"
                                    {{ (string) old('lahan_id') === (string) $lahan->id ? 'selected' : '' }}>
                                {{ $lahan->nama_kebun }}
                            </option>
                        @endforeach
                    </select>
                    @error('lahan_id') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                <div class="full">
                    <label class="lbl" for="lokasi">Lokasi</label>
                    <input type="text" id="lokasi" value="" placeholder="Terisi otomatis setelah memilih kebun" readonly>
                </div>
                <div>
                    <label class="lbl" for="luas_lahan">Luas Lahan (Ha)</label>
                    <input type="text" id="luas_lahan" value="" placeholder="Terisi otomatis" readonly>
                </div>
                <div>
                    <label class="lbl" for="tahun_tanam">Tahun Tanam</label>
                    <input type="number" id="tahun_tanam" name="tahun_tanam" min="1980" max="{{ date('Y') }}" value="{{ old('tahun_tanam') }}">
                    @error('tahun_tanam') <div class="error-text">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        {{-- ===== Kuesioner ===== --}}
        @foreach ($categories as $categoryKey => $categoryTitle)
            @php $group = $questions[$categoryKey] ?? collect(); @endphp
            @continue($group->isEmpty())

            <div class="card">
                <h2>{{ $categoryTitle }}</h2>

                @foreach ($group as $q)
                    <div class="question">
                        <p>{{ $loop->iteration }}. {{ $q->question }}</p>
                        <div class="choices">
                            @foreach ($options as $value => $opt)
                                <label class="choice">
                                    <input type="radio" name="answers[{{ $q->question_key }}]" value="{{ $value }}"
                                           {{ old('answers.' . $q->question_key) === $value ? 'checked' : '' }}>
                                    <span>{{ $opt['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('answers.' . $q->question_key) <div class="error-text">{{ $message }}</div> @enderror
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
        (function () {
            const select = document.getElementById('lahan_id');
            const lokasi = document.getElementById('lokasi');
            const luas   = document.getElementById('luas_lahan');

            function fill() {
                const opt = select.options[select.selectedIndex];
                lokasi.value = opt && opt.value ? opt.dataset.lokasi : '';
                luas.value   = opt && opt.value ? opt.dataset.luas : '';
            }

            select.addEventListener('change', fill);
            fill(); // isi ulang saat halaman dimuat (mis. setelah error validasi)
        })();
    </script>
@endpush
