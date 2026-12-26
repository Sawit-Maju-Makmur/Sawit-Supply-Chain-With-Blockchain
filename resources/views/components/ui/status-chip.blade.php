@props([
    'status' => null,
    'tone' => null,
    'label' => null,
    'icon' => null,
])

@php
    $normalized = strtolower(trim((string) $status));

    $map = [
        // Success (#1F7A4F on #E2F2E9)
        'approved' => ['tone' => 'success', 'label' => 'Disetujui'],
        'active' => ['tone' => 'success', 'label' => 'Aktif'],
        'valid' => ['tone' => 'success', 'label' => 'Valid'],
        'disetujui' => ['tone' => 'success', 'label' => 'Disetujui'],
        'terverifikasi' => ['tone' => 'success', 'label' => 'Terverifikasi'],
        'verified' => ['tone' => 'success', 'label' => 'Terverifikasi'],
        'confirmed' => ['tone' => 'success', 'label' => 'Terkonfirmasi'],
        'terjaga' => ['tone' => 'success', 'label' => 'Terjaga'],
        'hijau' => ['tone' => 'success', 'label' => 'Hijau'],
        'tinggi' => ['tone' => 'success', 'label' => 'Tinggi'],
        'ya' => ['tone' => 'success', 'label' => 'Ya'],
        'selesai' => ['tone' => 'success', 'label' => 'Selesai'],
        'diterima' => ['tone' => 'success', 'label' => 'Diterima'],

        // Warning (#A8670A on #FCEFD3)
        'pending' => ['tone' => 'warning', 'label' => 'Menunggu'],
        'menunggu' => ['tone' => 'warning', 'label' => 'Menunggu'],
        'dalam peninjauan' => ['tone' => 'warning', 'label' => 'Dalam Peninjauan'],
        'dalam_pengiriman' => ['tone' => 'warning', 'label' => 'Dalam Pengiriman'],
        'kuning' => ['tone' => 'warning', 'label' => 'Kuning'],
        'sedang' => ['tone' => 'warning', 'label' => 'Sedang'],
        'sebagian' => ['tone' => 'warning', 'label' => 'Sebagian'],
        'expiring' => ['tone' => 'warning', 'label' => 'Segera Berakhir'],
        'perhatian' => ['tone' => 'warning', 'label' => 'Perlu Perhatian'],

        // Danger (#B83232 on #FBE4E4)
        'rejected' => ['tone' => 'danger', 'label' => 'Ditolak'],
        'inactive' => ['tone' => 'danger', 'label' => 'Nonaktif'],
        'invalid' => ['tone' => 'danger', 'label' => 'Tidak Valid'],
        'ditolak' => ['tone' => 'danger', 'label' => 'Ditolak'],
        'failed' => ['tone' => 'danger', 'label' => 'Gagal'],
        'expired' => ['tone' => 'danger', 'label' => 'Kedaluwarsa'],
        'kedaluwarsa' => ['tone' => 'danger', 'label' => 'Kedaluwarsa'],
        'merah' => ['tone' => 'danger', 'label' => 'Merah'],
        'rendah' => ['tone' => 'danger', 'label' => 'Rendah'],
        'tidak' => ['tone' => 'danger', 'label' => 'Tidak'],

        // Neutral (#5D7066 on #F3F6F4 + border #DFE7E2)
        'draft' => ['tone' => 'neutral', 'label' => 'Draft'],
        'archived' => ['tone' => 'neutral', 'label' => 'Diarsipkan'],
        'belum_dinilai' => ['tone' => 'neutral', 'label' => 'Belum Dinilai'],
    ];

    $resolved = $map[$normalized] ?? null;
    $resolvedTone = $tone ?? ($resolved['tone'] ?? 'neutral');
    $resolvedLabel = $label ?? ($slot->isNotEmpty() ? null : ($resolved['label'] ?? ($status ?: 'Draft')));

    $toneClasses = match ($resolvedTone) {
        'success' => 'bg-status-success-bg text-status-success border border-transparent',
        'warning' => 'bg-status-warning-bg text-status-warning border border-transparent',
        'danger' => 'bg-status-danger-bg text-status-danger border border-transparent',
        default => 'bg-status-neutral-bg text-status-neutral border border-border',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-label-sm uppercase whitespace-nowrap {$toneClasses}"]) }}>
    @if ($icon)
        <span class="material-symbols-outlined text-[14px]" aria-hidden="true">{{ $icon }}</span>
    @endif
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        {{ $resolvedLabel }}
    @endif
</span>
