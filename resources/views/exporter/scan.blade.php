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
            {{ $errors->first('token') ?: $errors->first() }}
        </x-ui.alert>
    @endif

    <x-qr-scanner :form-action="route('eksportir.scan.form')" />
</x-app-layout>
