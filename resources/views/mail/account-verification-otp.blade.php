<x-mail::message :message="$message ?? null">
# Halo {{ $name }},

Gunakan kode berikut untuk memverifikasi akun SIPS Sawit Anda.

<x-mail::otp-box :code="$code" :expires-minutes="$expiresMinutes" />

<x-mail::warning-box>
Jangan berikan kode ini kepada siapa pun, termasuk yang mengaku dari tim SIPS Sawit.
</x-mail::warning-box>

Jika Anda tidak merasa mendaftar akun SIPS Sawit, abaikan email ini.

Hormat kami,
Tim SIPS Sawit
</x-mail::message>
