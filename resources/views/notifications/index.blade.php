@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="dashboard-header">
    <div>
        <p class="eyebrow">Pusat Pesan</p>
        <h1 class="dashboard-title">Notifikasi</h1>
    </div>
    @if ($notifications->total() > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="pill-link" style="background: var(--sips-primary-soft); color: var(--sips-primary);">
                ✔ Tandai semua dibaca
            </button>
        </form>
    @endif
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if ($notifications->isEmpty())
    <div style="
        text-align: center;
        padding: 3rem 1rem;
        color: var(--sips-muted);
    ">
        <div style="font-size: 3rem; margin-bottom: 1rem;">🔔</div>
        <p style="font-size: 1.1rem; font-weight: 600; margin: 0 0 0.5rem;">Tidak ada notifikasi</p>
        <p style="font-size: 0.9rem; margin: 0;">Semua notifikasi terkait dokumen dan status usaha Anda akan muncul di sini.</p>
    </div>
@else
    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
        @foreach ($notifications as $notif)
            @php
                $data     = $notif->data;
                $isUnread = is_null($notif->read_at);
                $type     = $data['type'] ?? '';

                $iconMap = [
                    'document_rejected'      => ['🚫', '#fee2e2', '#991b1b'],
                    'document_approved'      => ['✅', '#dcfce7', '#166534'],
                    'document_expired'       => ['⏰', '#fff7d6', '#92400e'],
                    'document_expiring_soon' => ['⚠️',  '#fff7d6', '#92400e'],
                    'supplier_status_changed'=> ['🔄', '#e0f2fe', '#0369a1'],
                    'batch_issue_reported'   => ['⚠️', '#fff7d6', '#92400e'],
                    'batch_issue_responded'   => ['📝', '#e0f2fe', '#0369a1'],
                ];
                [$icon, $bgColor, $textColor] = $iconMap[$type] ?? ['📌', '#f1faf5', '#123427'];
            @endphp

            <div style="
                display: flex;
                align-items: flex-start;
                gap: 1rem;
                padding: 1rem 1.1rem;
                border-radius: 1rem;
                border: 1px solid {{ $isUnread ? '#a3c9b3' : 'var(--sips-border)' }};
                background: {{ $isUnread ? '#f0faf4' : '#fafafa' }};
                position: relative;
            ">
                {{-- Dot unread --}}
                @if ($isUnread)
                    <span style="
                        position: absolute; top: 0.75rem; right: 0.75rem;
                        width: 0.5rem; height: 0.5rem;
                        background: #22c55e; border-radius: 999px;
                    "></span>
                @endif

                {{-- Ikon --}}
                <span style="
                    min-width: 2.5rem; height: 2.5rem;
                    border-radius: 0.75rem;
                    background: {{ $bgColor }};
                    display: flex; align-items: center; justify-content: center;
                    font-size: 1.25rem;
                ">{{ $icon }}</span>

                {{-- Konten --}}
                <div style="flex: 1; min-width: 0;">
                    <div style="
                        font-weight: {{ $isUnread ? '700' : '600' }};
                        color: {{ $textColor }};
                        font-size: 0.95rem;
                        margin-bottom: 0.2rem;
                    ">{{ $data['title'] ?? 'Notifikasi' }}</div>

                    <p style="
                        margin: 0 0 0.4rem;
                        font-size: 0.875rem;
                        color: var(--sips-text);
                        line-height: 1.5;
                    ">{{ $data['message'] ?? '' }}</p>

                    @if (!empty($data['notes']))
                        <p style="
                            margin: 0 0 0.5rem;
                            font-size: 0.8rem;
                            color: var(--sips-muted);
                            font-style: italic;
                        ">"{{ $data['notes'] }}"</p>
                    @endif

                    @if (!empty($data['reason']))
                        <p style="
                            margin: 0 0 0.5rem;
                            font-size: 0.8rem;
                            color: var(--sips-muted);
                            font-style: italic;
                        ">"{{ $data['reason'] }}"</p>
                    @endif

                    <div style="
                        display: flex;
                        align-items: center;
                        gap: 0.75rem;
                        margin-top: 0.5rem;
                        flex-wrap: wrap;
                    ">
                        <span style="font-size: 0.75rem; color: var(--sips-muted);">
                            {{ $notif->created_at->diffForHumans() }}
                        </span>

                        @if (!empty($data['url']))
                            <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                                @csrf
                                <button type="submit" style="
                                    background: none; border: none; cursor: pointer;
                                    font-size: 0.8rem; font-weight: 700;
                                    color: var(--sips-primary); padding: 0;
                                    text-decoration: underline;
                                ">Lihat detail →</button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('notifications.destroy', $notif->id) }}"
                              onsubmit="return confirm('Hapus notifikasi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="
                                background: none; border: none; cursor: pointer;
                                font-size: 0.8rem; color: #dc2626; padding: 0;
                            ">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    @if ($notifications->hasPages())
        <div style="margin-top: 1.5rem;">
            {{ $notifications->links() }}
        </div>
    @endif
@endif
@endsection
