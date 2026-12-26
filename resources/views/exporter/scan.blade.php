<x-app-layout title="Pindai QR – Eksportir" subtitle="Pindai kode QR panen atau masukkan token untuk membuka detail batch TBS.">
    <x-ui.page-header
        eyebrow="Portal Ekspor"
        title="Pindai QR Panen"
        subtitle="Pindai kode QR muatan panen menggunakan kamera, foto, atau token manual untuk mencatat penerimaan di mill."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('eksportir.dashboard')" icon="arrow_back">
                Kembali ke Dashboard
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->any())
        <x-ui.alert tone="danger" class="mb-5 max-w-2xl mx-auto" dusk="qr-validation-error">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <span>{{ $errors->first('token') ?: $errors->first() }}</span>
                <button
                    type="button"
                    data-qr-rescan
                    dusk="qr-rescan-button"
                    class="sips-btn sips-btn-secondary sips-btn-sm shrink-0"
                >
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">refresh</span>
                    <span>Pindai Ulang</span>
                </button>
            </div>
        </x-ui.alert>
    @endif

    <x-qr-scanner :form-action="route('eksportir.scan.form')" />
</x-app-layout>
