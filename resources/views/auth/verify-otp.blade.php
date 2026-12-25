<x-auth.split-shell
    page-title="Verifikasi Kode - SIPS Sawit"
    hero-title="Satu langkah lagi untuk mengaktifkan akun Anda"
    hero-subtitle="Verifikasi 6 digit kode memastikan keamanan pendaftaran sebelum akun pemasok Anda resmi dibuat."
    :top-link-href="route('register.otp.edit')"
    top-link-text="Ubah data"
    top-link-icon="edit"
    top-link-dusk="otp-top-edit"
>
    <!-- Header Verifikasi -->
    <div class="space-y-2">
        <h2 class="text-3xl font-bold text-on-surface tracking-tight" dusk="otp-heading">Verifikasi kode</h2>
        <p class="text-sm text-on-surface-variant leading-relaxed">
            Masukkan 6 digit kode verifikasi untuk menyelesaikan pendaftaran akun Anda.
        </p>

        <!-- Ringkasan Email & Nomor Tersamar -->
        <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/60 space-y-1 text-xs text-on-surface">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-base text-primary-container" aria-hidden="true">mail</span>
                <span class="text-on-surface-variant">Email:</span>
                <strong class="font-semibold text-on-surface" dusk="otp-masked-email">{{ $maskedEmail }}</strong>
            </div>
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-base text-primary-container" aria-hidden="true">call</span>
                <span class="text-on-surface-variant">Nomor:</span>
                <strong class="font-semibold text-on-surface" dusk="otp-masked-phone">{{ $maskedPhone }}</strong>
            </div>
        </div>

        @if ($showDemoHint && $demoCode !== '')
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-secondary-container/70 border border-primary-container/20 text-xs text-on-secondary-fixed font-medium"
                 role="note"
                 dusk="otp-demo-hint">
                <span class="material-symbols-outlined text-base text-primary-container" aria-hidden="true">info</span>
                <span>Mode demo: gunakan kode <strong class="font-bold tracking-wider">{{ $demoCode }}</strong></span>
            </div>
        @endif
    </div>

    <!-- Banner Status (mis. kirim ulang kode berhasil) -->
    @if (session('status'))
        <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 text-xs flex items-center gap-3" role="status" dusk="otp-status">
            <span class="material-symbols-outlined text-green-600 text-xl shrink-0" aria-hidden="true">check_circle</span>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <!-- Banner Error Verifikasi -->
    @if ($errors->any())
        <div aria-live="assertive" class="p-4 rounded-xl bg-[#FBE4E4] border border-[#F5C6C6] text-[#B83232] flex items-start gap-3 shadow-sm" role="alert" dusk="otp-error">
            <span class="material-symbols-outlined text-[#B83232] text-xl shrink-0 mt-0.5" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">error</span>
            <div class="flex-1">
                <h3 class="text-xs font-bold text-[#B83232] uppercase tracking-wider">Verifikasi Gagal</h3>
                <p class="text-xs text-[#B83232] mt-0.5 leading-snug" id="otp-error-text">
                    {{ $errors->first('code') ?: $errors->first() }}
                </p>
            </div>
        </div>
    @endif

    <!-- Form Verifikasi 6 Digit OTP -->
    <form method="POST" action="{{ route('register.otp.verify') }}" class="space-y-5" id="otpForm" dusk="otp-form">
        @csrf

        <div class="space-y-2">
            <label for="otp-digit-1" class="block text-sm font-semibold text-on-surface">
                Kode Verifikasi (6 Digit) <span class="text-red-500" aria-hidden="true">*</span>
            </label>

            <!-- Input Tersembunyi Penggabung 6 Digit -->
            <input type="hidden" name="code" id="otp-code" value="{{ old('code', '') }}" dusk="otp-code-input"/>

            <!-- 6 Kotak Input Digit OTP (mendukung paste & pindah otomatis) -->
            <div class="grid grid-cols-6 gap-2 sm:gap-3" role="group" aria-label="Masukkan 6 digit kode verifikasi" dusk="otp-boxes">
                @for ($i = 1; $i <= 6; $i++)
                    <input type="text"
                           inputmode="numeric"
                           pattern="[0-9]*"
                           maxlength="1"
                           autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}"
                           id="otp-digit-{{ $i }}"
                           aria-label="Digit kode ke-{{ $i }}"
                           aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                           @error('code') aria-describedby="otp-error-text" @enderror
                           value="{{ substr((string) old('code', ''), $i - 1, 1) }}"
                           class="otp-digit w-full h-12 sm:h-14 text-center text-lg sm:text-xl font-bold bg-surface-container-lowest border @error('code') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/25 transition-all"
                           dusk="otp-digit-{{ $i }}"
                           @if ($i === 1) autofocus @endif />
                @endfor
            </div>

            <p class="text-[11px] text-tertiary">
                Kode berlaku 5 menit. Anda dapat menempel (paste) langsung 6 digit kode ke kotak pertama.
            </p>
        </div>

        <div class="pt-1">
            <button type="submit"
                    class="w-full h-12 bg-primary-container hover:bg-[#186340] active:scale-[0.99] text-white font-semibold text-sm rounded-xl flex items-center justify-center gap-2 shadow-sm transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-primary-container focus:ring-offset-2 cursor-pointer"
                    dusk="otp-submit">
                <span>Verifikasi</span>
                <span class="material-symbols-outlined text-lg" aria-hidden="true">verified_user</span>
            </button>
        </div>
    </form>

    <!-- Kirim Ulang Kode + Hitung Mundur -->
    <div class="pt-2 border-t border-outline-variant/40 flex flex-col sm:flex-row items-center justify-between gap-3">
        <form method="POST" action="{{ route('register.otp.resend') }}" id="resendOtpForm" dusk="otp-resend-form">
            @csrf
            <button type="submit"
                    id="resendOtpBtn"
                    data-cooldown="{{ $cooldownRemaining }}"
                    @if ($cooldownRemaining > 0) disabled @endif
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary-container hover:text-primary disabled:text-tertiary disabled:cursor-not-allowed transition-colors focus:outline-none focus:ring-2 focus:ring-primary-container/40 rounded-md px-1.5 py-1"
                    dusk="otp-resend">
                <span class="material-symbols-outlined text-base" aria-hidden="true">refresh</span>
                <span id="resendOtpText">
                    @if ($cooldownRemaining > 0)
                        Kirim ulang kode ({{ $cooldownRemaining }}d)
                    @else
                        Kirim ulang kode
                    @endif
                </span>
            </button>
        </form>

        <a href="{{ route('register.otp.edit') }}"
           class="text-xs font-semibold text-tertiary hover:text-primary-container hover:underline transition-colors"
           dusk="otp-edit-data">
            Ubah data pendaftaran
        </a>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const digits = Array.from(document.querySelectorAll('.otp-digit'));
            const hiddenCode = document.getElementById('otp-code');
            const form = document.getElementById('otpForm');

            function syncCode() {
                if (hiddenCode) {
                    hiddenCode.value = digits.map((el) => el.value.replace(/\D/g, '')).join('');
                }
            }

            digits.forEach((input, idx) => {
                input.addEventListener('input', (e) => {
                    const clean = (e.target.value || '').replace(/\D/g, '');
                    if (clean.length > 1) {
                        // Menangani autofill atau tempel multi-digit
                        for (let i = 0; i < digits.length; i++) {
                            digits[i].value = clean[i] || '';
                        }
                        const focusIndex = Math.min(clean.length, digits.length - 1);
                        digits[focusIndex].focus();
                    } else {
                        e.target.value = clean;
                        if (clean && idx < digits.length - 1) {
                            digits[idx + 1].focus();
                        }
                    }
                    syncCode();
                });

                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !input.value && idx > 0) {
                        digits[idx - 1].focus();
                        digits[idx - 1].value = '';
                        syncCode();
                    } else if (e.key === 'ArrowLeft' && idx > 0) {
                        digits[idx - 1].focus();
                    } else if (e.key === 'ArrowRight' && idx < digits.length - 1) {
                        digits[idx + 1].focus();
                    }
                });

                input.addEventListener('paste', (e) => {
                    const text = (e.clipboardData || window.clipboardData)?.getData('text') || '';
                    const clean = text.replace(/\D/g, '').slice(0, digits.length);
                    if (!clean) return;
                    e.preventDefault();
                    for (let i = 0; i < digits.length; i++) {
                        digits[i].value = clean[i] || '';
                    }
                    const nextIdx = Math.min(clean.length, digits.length - 1);
                    digits[nextIdx].focus();
                    syncCode();
                });
            });

            form?.addEventListener('submit', syncCode);
            syncCode();

            // Hitung mundur tombol kirim ulang
            const resendBtn = document.getElementById('resendOtpBtn');
            const resendText = document.getElementById('resendOtpText');
            if (resendBtn && resendText) {
                let remaining = parseInt(resendBtn.dataset.cooldown || '0', 10);
                if (remaining > 0) {
                    const timer = setInterval(() => {
                        remaining--;
                        if (remaining > 0) {
                            resendText.textContent = `Kirim ulang kode (${remaining}d)`;
                        } else {
                            clearInterval(timer);
                            resendBtn.disabled = false;
                            resendText.textContent = 'Kirim ulang kode';
                        }
                    }, 1000);
                }
            }
        });
    </script>
    @endpush
</x-auth.split-shell>
