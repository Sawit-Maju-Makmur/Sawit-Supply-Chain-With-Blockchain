<x-landing-layout>
    <x-slot name="title">
        SIPS Sawit - Evaluasi Pemasok Kelapa Sawit Berkelanjutan
    </x-slot>

    <!-- 1. Hero Section -->
    @include('components.landing.hero')

    <!-- 2. Proof Points / Stats Strip -->
    @include('components.landing.stats')

    <!-- 3. Tentang Kami -->
    @include('components.landing.about')

    <!-- 4. Fitur Utama -->
    @include('components.landing.features')

    <!-- 5. Cara Kerja -->
    @include('components.landing.how-it-works')

    <!-- 6. Kerangka Keberlanjutan -->
    @include('components.landing.sustainability')

    <!-- 7. Target Pengguna (AC5) -->
    @include('components.landing.target-users')

    <!-- 8. FAQ Interaktif -->
    @include('components.landing.faq')

    <!-- 9. Kontak / Bantuan -->
    @include('components.landing.contact')
</x-landing-layout>
