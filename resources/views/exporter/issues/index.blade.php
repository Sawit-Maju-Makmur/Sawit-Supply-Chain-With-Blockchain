<x-app-layout title="Laporan Masalah Saya">
    <div class="dashboard-header">
        <div>
            <p class="eyebrow">Laporan Eksportir</p>
            <h1 class="dashboard-title">Laporan Masalah Saya</h1>
        </div>
        <a href="{{ route('eksportir.dashboard') }}" class="pill-link" style="background:var(--sips-muted);">← Kembali ke Dashboard</a>
    </div>

    <section class="action-card">
        @if ($issues->isEmpty())
            <p style="margin:0; color:var(--sips-muted);">Anda belum mengirim laporan masalah batch.</p>
        @else
            <div class="action-list">
                @foreach ($issues as $issue)
                    <a class="action-item" href="{{ route('eksportir.traceability.show', $issue->pengirimanTbs) }}" style="text-decoration:none; color:inherit;">
                        <div>
                            <span class="action-name">{{ $issue->title }}</span>
                            <span class="action-sub">Batch {{ $issue->pengirimanTbs?->kode_batch ?? 'tidak tersedia' }} · {{ $issue->category_label }} · {{ $issue->created_at?->timezone(config('app.timezone'))->format('d M Y H:i') ?? '-' }}</span>
                        </div>
                        <span class="record-badge">{{ $issue->status_label }}</span>
                    </a>
                @endforeach
            </div>
            @if ($issues->hasPages())
                <div style="margin-top:1rem;">{{ $issues->links() }}</div>
            @endif
        @endif
    </section>
</x-app-layout>
