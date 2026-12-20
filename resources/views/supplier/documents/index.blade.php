<x-app-layout>
    <div class="page-shell">
        <div class="page-card">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold">Dokumen Legalitas</h1>
                    <p class="mt-1 text-sm text-slate-600">Unggah berkas sertifikasi untuk diperiksa Sustainability Officer. Berkas hanya dapat diakses oleh Anda dan petugas berwenang.</p>
                </div>
                <a href="{{ route('pemasok.dashboard') }}" class="rounded-full bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Kembali ke dashboard</a>
            </div>

            @if (session('success'))
                <div class="alert mt-5" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert mt-5" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert mt-5" role="alert">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php $lahanList = $lahans ?? $plots ?? []; @endphp
            @forelse ($lahanList as $lahan)
                <section class="mt-6 rounded-2xl border border-slate-200 p-5">
                    <h2 class="text-lg font-semibold">{{ $lahan->nama_kebun ?? $lahan->name }}</h2>
                    <p class="text-sm text-slate-600">{{ $lahan->lokasi ?? $lahan->regency ?? 'Lokasi belum diisi' }}</p>

                    @php
                        $visibleDocuments = $lahan->documents
                            ->sortByDesc('id')
                            ->unique(fn ($document) => strtolower(trim($document->type)))
                            ->values();
                    @endphp
                    @if ($visibleDocuments->isNotEmpty())
                        <p class="mt-4 text-sm text-slate-500">Yang ditampilkan adalah pengajuan terbaru untuk setiap jenis dokumen.</p>
                        <div class="mt-4 space-y-3">
                            @foreach ($visibleDocuments as $document)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-3">
                                    <div>
                                        <p class="font-medium">{{ $document->type }}</p>
                                        <p class="text-sm text-slate-600">
                                             Status: {{ \App\Models\Document::STATUSES[$document->status] ?? ucfirst($document->status) }}
                                             · Kedaluwarsa: {{ $document->expires_at?->format('d/m/Y') ?? 'Tidak dicantumkan' }}
                                        </p>
                                        @if ($document->review_notes)
                                            <p class="mt-1 text-sm text-rose-700">Catatan officer: {{ $document->review_notes }}</p>
                                        @endif
                                    </div>
                                    @if ($document->file_path)
                                        <a href="{{ route('pemasok.documents.download', $document) }}" class="text-sm font-semibold text-emerald-800 underline">Unduh {{ $document->original_filename ?: 'berkas' }}</a>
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
                                <div data-document-entry class="grid gap-4 rounded-xl border border-slate-200 p-4 md:grid-cols-2">
                                    <label class="text-sm font-medium">
                                        Jenis dokumen
                                        <select name="documents[{{ $index }}][type]" required class="mt-1 w-full rounded-xl border-slate-300">
                                            <option value="" disabled @selected(empty($oldDocument['type']))>Pilih jenis dokumen</option>
                                            @foreach (\App\Models\Document::TYPES as $type => $label)
                                                <option value="{{ $type }}" @selected(($oldDocument['type'] ?? '') === $type)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="text-sm font-medium">
                                        Tanggal kedaluwarsa (opsional)
                                        <input type="date" name="documents[{{ $index }}][expires_at]" value="{{ $oldDocument['expires_at'] ?? '' }}" class="mt-1 w-full rounded-xl border-slate-300">
                                    </label>
                                    <label class="text-sm font-medium md:col-span-2">
                                        Berkas legalitas (PDF/JPG/PNG, maks. 10 MB per berkas)
                                        <input type="file" name="documents[{{ $index }}][file]" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full rounded-xl border border-slate-300 p-2">
                                    </label>
                                    <button type="button" data-remove-document style="{{ count($oldDocuments) < 2 ? 'display:none;' : '' }}" class="justify-self-start text-sm font-semibold text-rose-700 underline">Hapus sertifikat ini</button>
                                </div>
                            @endforeach
                        </div>
                        <template id="document-template-{{ $lahan->id }}">
                            <div data-document-entry class="grid gap-4 rounded-xl border border-slate-200 p-4 md:grid-cols-2">
                                <label class="text-sm font-medium">
                                    Jenis dokumen
                                    <select name="documents[__INDEX__][type]" required class="mt-1 w-full rounded-xl border-slate-300">
                                        <option value="" disabled selected>Pilih jenis dokumen</option>
                                        @foreach (\App\Models\Document::TYPES as $type => $label)
                                            <option value="{{ $type }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="text-sm font-medium">
                                    Tanggal kedaluwarsa (opsional)
                                    <input type="date" name="documents[__INDEX__][expires_at]" class="mt-1 w-full rounded-xl border-slate-300">
                                </label>
                                <label class="text-sm font-medium md:col-span-2">
                                    Berkas legalitas (PDF/JPG/PNG, maks. 10 MB per berkas)
                                    <input type="file" name="documents[__INDEX__][file]" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full rounded-xl border border-slate-300 p-2">
                                </label>
                                <button type="button" data-remove-document class="justify-self-start text-sm font-semibold text-rose-700 underline">Hapus sertifikat ini</button>
                            </div>
                        </template>
                        <div class="flex flex-wrap gap-3">
                            <button type="button" data-add-document data-list="document-entries-{{ $lahan->id }}" data-template="document-template-{{ $lahan->id }}" class="rounded-full border border-emerald-700 px-5 py-2.5 font-semibold text-emerald-800">+ Tambah sertifikat</button>
                            <button type="submit" class="rounded-full bg-emerald-700 px-5 py-2.5 font-semibold text-white">Kirim untuk diperiksa</button>
                        </div>
                    </form>
                </section>
            @empty
                <p class="mt-6 rounded-xl bg-amber-50 p-4 text-amber-900">Belum ada lahan yang terhubung dengan akun pemasok ini. Silakan <a href="{{ route('lahan.create') }}" class="font-semibold underline">tambah data lahan</a> sebelum mengirim dokumen legalitas.</p>
            @endforelse
        </div>
    </div>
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
