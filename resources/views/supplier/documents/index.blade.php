<x-app-layout title="Dokumen Legalitas" subtitle="Unggah berkas sertifikasi untuk diperiksa Sustainability Officer.">
    <x-ui.page-header
        eyebrow="Portal Pemasok"
        title="Dokumen Legalitas"
        subtitle="Unggah berkas sertifikasi untuk diperiksa Sustainability Officer. Berkas hanya dapat diakses oleh Anda dan petugas berwenang."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('pemasok.dashboard')" icon="arrow_back">
                Kembali ke dashboard
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->any())
        <x-ui.alert tone="danger" class="mb-5">
            <ul class="list-disc pl-5 m-0 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @php $lahanList = $lahans ?? $plots ?? []; @endphp
    @forelse ($lahanList as $lahan)
        <x-ui.card class="mb-5">
            <div class="flex flex-wrap items-start justify-between gap-2 pb-4 border-b border-border">
                <div>
                    <h2 class="text-headline-sm text-deep m-0">{{ $lahan->nama_kebun ?? $lahan->name }}</h2>
                    <p class="text-body-sm text-ink-muted mt-1 mb-0">{{ $lahan->lokasi ?? $lahan->regency ?? 'Lokasi belum diisi' }}</p>
                </div>
            </div>

            @php
                $visibleDocuments = $lahan->documents
                    ->sortByDesc('id')
                    ->unique(fn ($document) => strtolower(trim($document->type)))
                    ->values();
            @endphp
            @if ($visibleDocuments->isNotEmpty())
                <p class="mt-4 mb-3 text-body-sm text-ink-muted">Yang ditampilkan adalah pengajuan terbaru untuk setiap jenis dokumen.</p>
                <div class="space-y-3">
                    @foreach ($visibleDocuments as $document)
                        @php
                            $docTone = match ($document->status) {
                                'approved' => 'success',
                                'rejected' => 'danger',
                                default => 'warning',
                            };
                        @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-inner border border-border bg-canvas px-4 py-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-label-lg text-ink m-0">{{ $document->type }}</p>
                                    <x-ui.status-chip :tone="$docTone">
                                        Status: {{ \App\Models\Document::STATUSES[$document->status] ?? ucfirst($document->status) }}
                                    </x-ui.status-chip>
                                </div>
                                <p class="text-body-sm text-ink-muted mt-1 mb-0">
                                    Kedaluwarsa: {{ $document->expires_at?->format('d/m/Y') ?? 'Tidak dicantumkan' }}
                                </p>
                                @if ($document->review_notes)
                                    <p class="mt-1 mb-0 text-body-sm text-status-danger">Catatan officer: {{ $document->review_notes }}</p>
                                @endif
                            </div>
                            @if ($document->file_path)
                                <a href="{{ route('pemasok.documents.download', $document) }}" class="text-label-md text-primary hover:underline inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                                    <span>Unduh {{ $document->original_filename ?: 'berkas' }}</span>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('pemasok.documents.store', $lahan) }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                @php
                    $oldDocuments = old('documents');
                    if (!is_array($oldDocuments) || $oldDocuments === []) {
                        $oldDocuments = [[
                            'type' => old('type'),
                            'expires_at' => old('expires_at'),
                        ]];
                    }
                @endphp
                <div id="document-entries-{{ $lahan->id }}" data-document-list data-next-index="{{ count($oldDocuments) }}" class="space-y-4">
                    @foreach ($oldDocuments as $index => $oldDocument)
                        <div data-document-entry class="grid gap-4 rounded-inner border border-border bg-canvas/50 p-4 md:grid-cols-2">
                            <label class="block text-label-md text-ink">
                                Jenis dokumen
                                <select name="documents[{{ $index }}][type]" required class="sips-select mt-1.5">
                                    <option value="" disabled @selected(empty($oldDocument['type']))>Pilih jenis dokumen</option>
                                    @foreach (\App\Models\Document::TYPES as $type => $label)
                                        <option value="{{ $type }}" @selected(($oldDocument['type'] ?? '') === $type)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block text-label-md text-ink">
                                Tanggal kedaluwarsa (opsional)
                                <input type="date" name="documents[{{ $index }}][expires_at]" value="{{ $oldDocument['expires_at'] ?? '' }}" class="sips-input mt-1.5">
                            </label>
                            <label class="block text-label-md text-ink md:col-span-2">
                                Berkas legalitas (PDF/JPG/PNG, maks. 10 MB per berkas)
                                <input type="file" name="documents[{{ $index }}][file]" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1.5 block w-full rounded-control border border-border bg-surface p-2 text-body-sm text-ink">
                                <span class="mt-1 block text-body-sm font-normal text-ink-muted">Pilih file sertifikat dari perangkat Anda. Format yang diterima: PDF, JPG, atau PNG dengan ukuran maksimal 10 MB per berkas.</span>
                            </label>
                            <button type="button" data-remove-document style="{{ count($oldDocuments) < 2 ? 'display:none;' : '' }}" class="justify-self-start inline-flex items-center gap-1.5 rounded-control border border-status-danger/30 bg-status-danger-bg px-3 py-1.5 text-label-md text-status-danger hover:opacity-90 transition-opacity cursor-pointer">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>
                                <span>Hapus sertifikat ini</span>
                            </button>
                        </div>
                    @endforeach
                </div>
                <template id="document-template-{{ $lahan->id }}">
                    <div data-document-entry class="grid gap-4 rounded-inner border border-border bg-canvas/50 p-4 md:grid-cols-2">
                        <label class="block text-label-md text-ink">
                            Jenis dokumen
                            <select name="documents[__INDEX__][type]" required class="sips-select mt-1.5">
                                <option value="" disabled selected>Pilih jenis dokumen</option>
                                @foreach (\App\Models\Document::TYPES as $type => $label)
                                    <option value="{{ $type }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-label-md text-ink">
                            Tanggal kedaluwarsa (opsional)
                            <input type="date" name="documents[__INDEX__][expires_at]" class="sips-input mt-1.5">
                        </label>
                        <label class="block text-label-md text-ink md:col-span-2">
                            Berkas legalitas (PDF/JPG/PNG, maks. 10 MB per berkas)
                            <input type="file" name="documents[__INDEX__][file]" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1.5 block w-full rounded-control border border-border bg-surface p-2 text-body-sm text-ink">
                            <span class="mt-1 block text-body-sm font-normal text-ink-muted">Pilih file sertifikat dari perangkat Anda. Format yang diterima: PDF, JPG, atau PNG dengan ukuran maksimal 10 MB per berkas.</span>
                        </label>
                        <button type="button" data-remove-document class="justify-self-start inline-flex items-center gap-1.5 rounded-control border border-status-danger/30 bg-status-danger-bg px-3 py-1.5 text-label-md text-status-danger hover:opacity-90 transition-opacity cursor-pointer">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>
                            <span>Hapus sertifikat ini</span>
                        </button>
                    </div>
                </template>
                <div class="flex flex-wrap gap-3 pt-1">
                    <button type="button" data-add-document data-list="document-entries-{{ $lahan->id }}" data-template="document-template-{{ $lahan->id }}" class="sips-btn sips-btn-secondary">+ Tambah sertifikat</button>
                    <button type="submit" class="sips-btn sips-btn-primary">Kirim untuk diperiksa</button>
                </div>
            </form>
        </x-ui.card>
    @empty
        <x-ui.alert tone="warning">
            Belum ada lahan yang terhubung dengan akun pemasok ini. Silakan <a href="{{ route('lahan.create') }}" class="font-semibold underline">tambah data lahan</a> sebelum mengirim dokumen legalitas.
        </x-ui.alert>
    @endforelse

@push('scripts')
<script>
    document.addEventListener('click', (event) => {
        const addButton = event.target.closest('[data-add-document]');
        if (addButton) {
            const list = document.getElementById(addButton.dataset.list);
            const template = document.getElementById(addButton.dataset.template);
            const index = Number(list.dataset.nextIndex);
            list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
            list.querySelectorAll('[data-remove-document]').forEach((button) => {
                button.style.display = '';
            });
            list.dataset.nextIndex = String(index + 1);
            return;
        }

        const removeButton = event.target.closest('[data-remove-document]');
        if (removeButton) {
            const list = removeButton.closest('[data-document-list]');
            const entries = list.querySelectorAll('[data-document-entry]');
            if (entries.length > 1) {
                removeButton.closest('[data-document-entry]').remove();
                if (list.querySelectorAll('[data-document-entry]').length === 1) {
                    list.querySelector('[data-remove-document]').style.display = 'none';
                }
            }
        }
    });
</script>
@endpush
</x-app-layout>
