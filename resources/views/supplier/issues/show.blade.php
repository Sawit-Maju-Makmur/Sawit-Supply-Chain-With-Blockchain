@extends('layouts.app')

@section('title', 'Detail Laporan Masalah Batch')

@section('content')
<div class="dashboard-header">
    <div>
        <p class="eyebrow">Laporan Masalah Batch</p>
        <h1 class="dashboard-title">{{ $batchIssue->title }}</h1>
    </div>
    <a href="{{ route('pemasok.issues.index') }}" class="pill-link" style="background:var(--sips-muted);">← Kembali ke Daftar</a>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<section class="action-card" style="margin-bottom:1.25rem;">
    <h2 class="card-title">📋 Detail Laporan</h2>
    <div class="detail-row"><span class="detail-label">Kode Batch</span><span class="detail-value">{{ $batchIssue->pengirimanTbs?->kode_batch ?? 'tidak tersedia' }}</span></div>
    <div class="detail-row"><span class="detail-label">Kategori</span><span class="detail-value">{{ $batchIssue->category_label }}</span></div>
    <div class="detail-row"><span class="detail-label">Keparahan</span><span class="detail-value">{{ $batchIssue->severity_label }}</span></div>
    <div class="detail-row"><span class="detail-label">Status</span><span class="detail-value">{{ $batchIssue->status_label }}</span></div>
    <div class="detail-row"><span class="detail-label">Pelapor</span><span class="detail-value">{{ $batchIssue->reporter?->name ?? 'Akun dihapus' }}</span></div>
    <div class="detail-row"><span class="detail-label">Tanggal laporan</span><span class="detail-value">{{ $batchIssue->created_at?->timezone(config('app.timezone'))->format('d M Y H:i') ?? '-' }}</span></div>
    <div style="padding-top:0.75rem;">
        <strong>Deskripsi</strong>
        <p style="margin:0.35rem 0 0; white-space:pre-line;">{{ $batchIssue->description }}</p>
    </div>
    @if ($batchIssue->supplier_response)
        <div style="padding-top:0.75rem;">
            <strong>Tanggapan Anda</strong>
            <p style="margin:0.35rem 0 0; white-space:pre-line;">{{ $batchIssue->supplier_response }}</p>
            <span class="action-sub">Dikirim {{ $batchIssue->responded_at?->timezone(config('app.timezone'))->format('d M Y H:i') ?? '-' }}</span>
        </div>
    @endif
</section>

@if ($batchIssue->status !== 'ditindaklanjuti')
    <section class="action-card">
        <h2 class="card-title">✍️ Tanggapi Laporan</h2>
        <form method="POST" action="{{ route('pemasok.issues.respond', $batchIssue) }}" style="display:flex; flex-direction:column; gap:0.8rem;">
            @csrf
            @method('PATCH')
            <div>
                <label for="supplier-response" style="display:block; margin-bottom:0.3rem; font-weight:700;">Tanggapan</label>
                <textarea id="supplier-response" name="supplier_response" rows="5" minlength="10" maxlength="2000" required style="width:100%; padding:0.65rem; border:1px solid var(--sips-border); border-radius:0.6rem;">{{ old('supplier_response', $batchIssue->supplier_response) }}</textarea>
                <x-input-error class="mt-2" :messages="$errors->get('supplier_response')" />
            </div>
            <div>
                <label for="response-status" style="display:block; margin-bottom:0.3rem; font-weight:700;">Status tindak lanjut</label>
                <select id="response-status" name="status" required style="width:100%; max-width:24rem; padding:0.65rem; border:1px solid var(--sips-border); border-radius:0.6rem;">
                    @foreach (['diakui', 'ditindaklanjuti'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $batchIssue->status === 'diakui' ? 'diakui' : 'ditindaklanjuti') === $status)>{{ \App\Models\BatchIssue::STATUSES[$status] }}</option>
                    @endforeach
                </select>
                <x-input-error class="mt-2" :messages="$errors->get('status')" />
            </div>
            <button type="submit" class="pill-link" style="border:0; cursor:pointer; align-self:flex-start;">Kirim Tanggapan</button>
        </form>
    </section>
@endif
@endsection
