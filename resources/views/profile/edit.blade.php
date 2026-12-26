<x-app-layout title="Profil Akun" subtitle="Kelola informasi akun, alamat email, dan kata sandi Anda.">
    <x-ui.page-header
        eyebrow="Pengaturan Akun"
        title="Profil Akun"
        subtitle="Perbarui nama, email, nomor telepon, alamat, serta kata sandi akun Anda."
    />

    <div class="space-y-6 max-w-3xl">
        <div class="sips-card">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="sips-card">
            @include('profile.partials.update-password-form')
        </div>

        <div class="sips-card">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
