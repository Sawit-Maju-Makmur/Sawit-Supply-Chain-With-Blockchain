@extends('layouts.app')

@section('title', 'Review Dokumen Legalitas')
@section('topbar_subtitle', 'Verifikasi keabsahan dan masa berlaku dokumen legalitas pemasok.')

@section('content')
    <x-ui.page-header
        eyebrow="Portal Sustainability Officer"
        title="Review Dokumen Legalitas"
        description="Setujui dokumen yang masih valid atau tolak dengan alasan. Pemasok aktif akan dinonaktifkan bila dokumen legalitasnya ditolak."
    />

    @if ($errors->any())
        <x-ui.alert tone="danger" title="Validasi gagal" class="mb-5">
            <ul class="list-disc pl-5 m-0 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.table minWidth="min-w-[960px]">
        <x-slot:head>
            <tr>
                <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Pemasok / Plot</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Jenis dokumen</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Kedaluwarsa</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Status review</th>
                <th class="px-4 py-3 text-left text-label-md uppercase text-ink-muted">Catatan</th>
                <th class="px-5 py-3 text-left text-label-md uppercase text-ink-muted">Keputusan</th>
            </tr>
        </x-slot:head>

        @forelse ($documents as $document)
            @php
                $isExpired = $document->expires_at?->lt(today()) ?? false;
                $hasFile = ! empty($document->file_path);
            @endphp
            <tr class="hover:bg-row-hover transition-colors align-top">
                <td class="px-5 py-3.5 min-h-[48px]">
                    <div class="text-label-lg text-ink">{{ ($document->lahan?->supplier ?? $document->plot?->supplier)?->name ?? 'Pemasok tidak tersedia' }}</div>
                    <div class="text-body-sm text-ink-muted mt-0.5">{{ $document->lahan?->nama_kebun ?? $document->plot?->name ?? 'Lahan tidak tersedia' }}</div>
                </td>

                <td class="px-4 py-3.5">
                    <div class="text-label-lg text-ink">{{ $document->type }}</div>
                    @if ($hasFile)
                        <div class="mt-1">
                            <a class="inline-flex items-center gap-1 text-label-md text-primary hover:text-primary-hover hover:underline" href="{{ route('officer.documents.download', $document) }}">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">description</span>
                                <span>Lihat berkas legalitas</span>
                            </a>
                        </div>
                    @else
                        <div class="text-body-sm text-ink-muted mt-1">Berkas belum tersedia</div>
                    @endif
                </td>

                <td class="px-4 py-3.5 tabular-nums">
                    <div class="text-body-md text-ink">{{ $document->expires_at?->format('d/m/Y') ?? 'Tidak dicantumkan' }}</div>
                    @if (! $hasFile)
                        <p class="text-body-sm text-status-warning mt-1 mb-0">Berkas belum diunggah; dokumen tidak dapat disetujui.</p>
                    @elseif ($isExpired)
                        <div class="mt-1.5">
                            <x-ui.status-chip status="expired" />
                        </div>
                    @endif
                </td>

                <td class="px-4 py-3.5">
                    <x-ui.status-chip :status="$document->status">
                        {{ \App\Models\Document::STATUSES[$document->status] ?? ucfirst($document->status) }}
                    </x-ui.status-chip>
                    @if ($document->reviewed_at)
                        <div class="text-body-sm text-ink-muted tabular-nums mt-1.5">
                            {{ $document->reviewed_at->format('d/m/Y H:i') }} · {{ $document->reviewedBy?->name ?? 'Officer tidak tersedia' }}
                        </div>
                    @endif
                </td>

                <td class="px-4 py-3.5 text-body-sm text-ink-muted max-w-[220px]">
                    {{ $document->review_notes ?: '-' }}
                </td>

                <td class="px-5 py-3.5 min-w-[280px]">
                    @if ($document->status === 'pending')
                        <div class="space-y-2.5">
                            @if ($isExpired)
                                <p class="text-body-sm text-status-danger m-0">
                                    Dokumen kedaluwarsa tidak dapat disetujui. Tolak dokumen dan minta pemasok mengirim dokumen valid.
                                </p>
                            @else
                                <form method="POST" action="{{ route('officer.documents.review', $document) }}" class="m-0" onsubmit="return confirm('Setujui dokumen legalitas ini? Keputusan yang tersimpan tidak dapat dibatalkan.');">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <x-ui.button
                                        type="submit"
                                        variant="primary"
                                        size="sm"
                                        icon="check_circle"
                                        dusk="approve-{{ $document->id }}"
                                        :disabled="! $hasFile"
                                        :title="! $hasFile ? 'Berkas belum diunggah; dokumen tidak dapat disetujui' : null"
                                        class="w-full"
                                    >
                                        Setujui
                                    </x-ui.button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('officer.documents.review', $document) }}" class="space-y-2 m-0" onsubmit="return confirm('Tolak dokumen legalitas ini? Jika pemasok berstatus aktif, akun pemasok akan otomatis dinonaktifkan.');">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <x-ui.textarea
                                    name="review_notes"
                                    required
                                    maxlength="2000"
                                    rows="2"
                                    placeholder="Alasan penolakan"
                                    class="text-body-sm py-1.5"
                                >{{ old('review_notes') }}</x-ui.textarea>
                                <x-ui.button type="submit" variant="danger" size="sm" icon="cancel" dusk="reject-{{ $document->id }}" class="w-full">
                                    Tolak dokumen
                                </x-ui.button>
                            </form>
                        </div>
                    @else
                        <span class="text-body-sm text-ink-muted">Keputusan tersimpan. Ajukan dokumen baru untuk peninjauan ulang.</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-5 py-10 text-center text-body-md text-ink-muted">
                    Belum ada dokumen legalitas yang diajukan.
                </td>
            </tr>
        @endforelse

        <x-slot:footer>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <span class="text-body-sm text-ink-muted tabular-nums">
                    {{ $documents->total() }} dokumen, halaman {{ $documents->currentPage() }} dari {{ $documents->lastPage() }}
                </span>
                <div>
                    {{ $documents->links() }}
                </div>
            </div>
        </x-slot:footer>
    </x-ui.table>
@endsection
