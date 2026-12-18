@extends('layouts.app')

@section('title', 'Laporan Masalah Batch')

@section('content')
<div class="dashboard-header">
    <div>
        <p class="eyebrow">Portal Pemasok</p>
        <h1 class="dashboard-title">Laporan Masalah Batch</h1>
    </div>
    <a href="{{ route('pemasok.dashboard') }}" class="pill-link" style="background:var(--sips-muted);">← Kembali ke Dashboard</a>
</div>

<section class="action-card">
    <form method="GET" action="{{ route('pemasok.issues.index') }}" style="display:flex; gap:0.75rem; align-items:flex-end; margin-bottom:1rem;">
        <label style="flex:1;">
            <span style="display:block; margin-bottom:0.3rem; font-weight:700;">Filter status</span>
            <select name="status" style="width:100%; padding:0.65rem; border:1px solid var(--sips-border); border-radius:0.6rem;">
                <option value="">Semua status</option>
                @foreach (\App\Models\BatchIssue::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="pill-link" style="border:0; cursor:pointer;">Filter</button>
        <a href="{{ route('pemasok.issues.index') }}" class="pill-link" style="background:var(--sips-muted);">Reset</a>
    </form>

    @if ($issues->isEmpty())
        <p style="margin:0; color:var(--sips-muted);">Belum ada laporan masalah untuk pemasok Anda.</p>
    @else
        <div class="action-list">
            @foreach ($issues as $issue)
                <a class="action-item" href="{{ route('pemasok.issues.show', $issue) }}" style="text-decoration:none; color:inherit;">
                    <div>
                        <span class="action-name">{{ $issue->title }}</span>
                        <span class="action-sub">Batch {{ $issue->pengirimanTbs?->kode_batch ?? 'tidak tersedia' }} · {{ $issue->category_label }} · Dilaporkan {{ $issue->created_at?->timezone(config('app.timezone'))->format('d M Y H:i') ?? '-' }}</span>
                        <span class="action-sub">Pelapor: {{ $issue->reporter?->name ?? 'Akun dihapus' }}</span>
                    </div>
                    <span class="record-badge" style="{{ $issue->status === 'open' ? 'background:#fff7d6;color:#92400e;' : '' }}">{{ $issue->status_label }}</span>
                </a>
            @endforeach
        </div>
        @if ($issues->hasPages())
            <div style="margin-top:1rem;">{{ $issues->links() }}</div>
        @endif
    @endif
</section>
@endsection
