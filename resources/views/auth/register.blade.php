<x-auth.split-shell
    page-title="Daftar - SIPS Sawit (Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan)"
    hero-title="Bergabung sebagai pemasok sawit berkelanjutan"
    hero-subtitle="Buat akun pemasok untuk mengelola data kebun, dokumen legalitas, self-assessment, dan pencatatan panen TBS secara terintegrasi."
    :top-link-href="route('login')"
    top-link-text="Masuk"
    top-link-icon="login"
    top-link-dusk="register-top-login"
>
    <!-- Judul Formulir -->
    <div class="space-y-1.5">
        <h2 class="text-3xl font-bold text-on-surface tracking-tight" dusk="register-heading">Daftar</h2>
        <p class="text-sm text-on-surface-variant">
            Lengkapi data di bawah ini untuk membuat akun pemasok. Verifikasi 6 digit kode diperlukan sebelum akun diaktifkan.
        </p>
    </div>

    <!-- Banner Status (jika ada) -->
    @if (session('status'))
        <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 text-xs flex items-center gap-3" role="status" dusk="register-status">
            <span class="material-symbols-outlined text-green-600 text-xl shrink-0" aria-hidden="true">check_circle</span>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <!-- Banner Error Umum -->
    @if ($errors->any())
        <div aria-live="assertive" class="p-4 rounded-xl bg-[#FBE4E4] border border-[#F5C6C6] text-[#B83232] flex items-start gap-3 shadow-sm" role="alert" dusk="register-error-banner">
            <span class="material-symbols-outlined text-[#B83232] text-xl shrink-0 mt-0.5" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">error</span>
            <div class="flex-1">
                <h3 class="text-xs font-bold text-[#B83232] uppercase tracking-wider">Pendaftaran Gagal</h3>
                <p class="text-xs text-[#B83232] mt-0.5 leading-snug">
                    {{ $errors->first('register') ?: $errors->first() }}
                </p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-5" novalidate dusk="register-form">
        @csrf

        <!-- Nama Lengkap -->
        <div class="space-y-1.5">
            <label class="block text-sm font-semibold text-on-surface" for="name">
                Nama Lengkap <span class="text-red-500" aria-hidden="true">*</span>
            </label>
            <div class="relative rounded-xl shadow-sm">
                <input class="w-full h-11 px-3.5 pr-11 bg-surface-container-lowest border @error('name') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                       id="name"
                       name="name"
                       type="text"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       placeholder="Nama lengkap pemilik atau perusahaan"
                       aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                       @error('name') aria-describedby="name-error" @enderror
                       dusk="register-name"/>
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-outline" aria-hidden="true">
                    <span class="material-symbols-outlined text-lg">person</span>
                </div>
            </div>
            @error('name')
                <p id="name-error" class="text-xs text-[#B83232] font-medium" dusk="error-name">{{ $message }}</p>
            @enderror
        </div>

        <!-- Alamat Email -->
        <div class="space-y-1.5">
            <label class="block text-sm font-semibold text-on-surface" for="email">
                Alamat Email <span class="text-red-500" aria-hidden="true">*</span>
            </label>
            <div class="relative rounded-xl shadow-sm">
                <input class="w-full h-11 px-3.5 pr-11 bg-surface-container-lowest border @error('email') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                       id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="email"
                       placeholder="nama@perusahaan.co.id"
                       aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                       @error('email') aria-describedby="email-error" @enderror
                       dusk="register-email"/>
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-outline" aria-hidden="true">
                    <span class="material-symbols-outlined text-lg">mail</span>
                </div>
            </div>
            @error('email')
                <p id="email-error" class="text-xs text-[#B83232] font-medium" dusk="error-email">{{ $message }}</p>
            @enderror
        </div>

        <!-- Nomor Telepon & Alamat (2 kolom desktop, 1 kolom HP) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-on-surface" for="phone">
                    Nomor Telepon <span class="text-red-500" aria-hidden="true">*</span>
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <input class="w-full h-11 px-3.5 pr-10 bg-surface-container-lowest border @error('phone') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                           id="phone"
                           name="phone"
                           type="tel"
                           inputmode="tel"
                           value="{{ old('phone') }}"
                           required
                           autocomplete="tel"
                           placeholder="081234567890"
                           aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                           aria-describedby="{{ $errors->has('phone') ? 'phone-error' : 'phone-hint' }}"
                           dusk="register-phone"/>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-outline" aria-hidden="true">
                        <span class="material-symbols-outlined text-lg">call</span>
                    </div>
                </div>
                @error('phone')
                    <p id="phone-error" class="text-xs text-[#B83232] font-medium" dusk="error-phone">{{ $message }}</p>
                @else
                    <p id="phone-hint" class="text-[11px] text-tertiary">Otomatis diformat ke +62</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-on-surface" for="address">
                    Alamat <span class="text-xs font-normal text-tertiary">(Opsional)</span>
                </label>
                <div class="relative rounded-xl shadow-sm">
                    <input class="w-full h-11 px-3.5 pr-10 bg-surface-container-lowest border @error('address') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                           id="address"
                           name="address"
                           type="text"
                           value="{{ old('address') }}"
                           autocomplete="street-address"
                           placeholder="Jl. Raya Kebun No. 10"
                           aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"
                           @error('address') aria-describedby="address-error" @enderror
                           dusk="register-address"/>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-outline" aria-hidden="true">
                        <span class="material-symbols-outlined text-lg">home_pin</span>
                    </div>
                </div>
                @error('address')
                    <p id="address-error" class="text-xs text-[#B83232] font-medium" dusk="error-address">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Kata Sandi -->
        <div class="space-y-1.5">
            <label class="block text-sm font-semibold text-on-surface" for="password">
                Kata Sandi <span class="text-red-500" aria-hidden="true">*</span>
            </label>
            <div class="relative rounded-xl shadow-sm">
                <input class="w-full h-11 px-3.5 pr-11 bg-surface-container-lowest border @error('password') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                       id="password"
                       name="password"
                       type="password"
                       required
                       minlength="8"
                       autocomplete="new-password"
                       placeholder="Minimal 8 karakter"
                       aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                       aria-describedby="{{ $errors->has('password') ? 'password-error password-length-hint' : 'password-length-hint' }}"
                       dusk="register-password"/>
                <button aria-label="Tampilkan atau sembunyikan kata sandi"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-outline hover:text-on-surface focus:outline-none focus:text-primary-container cursor-pointer transition-colors"
                        id="togglePassword"
                        type="button"
                        dusk="toggle-password">
                    <span class="material-symbols-outlined text-xl" id="passwordIcon" aria-hidden="true">visibility</span>
                </button>
            </div>
            <p id="password-length-hint" class="text-[11px] text-tertiary flex items-center gap-1" dusk="password-length-hint">
                <span class="material-symbols-outlined text-sm" id="passwordLengthIcon" aria-hidden="true">radio_button_unchecked</span>
                <span>Minimal 8 karakter</span>
            </p>
            @error('password')
                <p id="password-error" class="text-xs text-[#B83232] font-medium" dusk="error-password">{{ $message }}</p>
            @enderror
        </div>

        <!-- Konfirmasi Kata Sandi -->
        <div class="space-y-1.5">
            <label class="block text-sm font-semibold text-on-surface" for="password_confirmation">
                Konfirmasi Kata Sandi <span class="text-red-500" aria-hidden="true">*</span>
            </label>
            <div class="relative rounded-xl shadow-sm">
                <input class="w-full h-11 px-3.5 pr-11 bg-surface-container-lowest border @error('password_confirmation') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                       id="password_confirmation"
                       name="password_confirmation"
                       type="password"
                       required
                       minlength="8"
                       autocomplete="new-password"
                       placeholder="Ulangi kata sandi"
                       aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                       dusk="register-password-confirmation"/>
                <button aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-outline hover:text-on-surface focus:outline-none focus:text-primary-container cursor-pointer transition-colors"
                        id="toggleConfirmPassword"
                        type="button"
                        dusk="toggle-password-confirmation">
                    <span class="material-symbols-outlined text-xl" id="confirmPasswordIcon" aria-hidden="true">visibility</span>
                </button>
            </div>
        </div>

        <!-- Tombol Daftar -->
        <div class="pt-2">
            <button class="w-full h-12 bg-primary-container hover:bg-[#186340] active:scale-[0.99] text-white font-semibold text-sm rounded-xl flex items-center justify-center gap-2 shadow-sm transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-primary-container focus:ring-offset-2 cursor-pointer"
                    type="submit"
                    dusk="register-submit">
                <span>Daftar Sekarang</span>
                <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_forward</span>
            </button>
        </div>
    </form>

    <!-- Tautan Masuk -->
    <div class="text-center pt-2">
        <p class="text-xs text-tertiary">
            Sudah punya akun?
            <a class="text-primary-container font-semibold hover:underline" href="{{ route('login') }}" dusk="register-login-link">
                Masuk di sini
            </a>
        </p>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            function bindToggle(btnId, inputId, iconId) {
                const btn = document.getElementById(btnId);
                const input = document.getElementById(inputId);
                const icon = document.getElementById(iconId);
                if (!btn || !input || !icon) return;

                btn.addEventListener('click', () => {
                    const isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';
                    icon.textContent = isPassword ? 'visibility_off' : 'visibility';
                    btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                });
            }

            bindToggle('togglePassword', 'password', 'passwordIcon');
            bindToggle('toggleConfirmPassword', 'password_confirmation', 'confirmPasswordIcon');

            const passwordInput = document.getElementById('password');
            const lengthHint = document.getElementById('password-length-hint');
            const lengthIcon = document.getElementById('passwordLengthIcon');

            if (passwordInput && lengthHint && lengthIcon) {
                const updateHint = () => {
                    const valid = passwordInput.value.length >= 8;
                    lengthHint.classList.toggle('text-primary-container', valid);
                    lengthHint.classList.toggle('font-medium', valid);
                    lengthHint.classList.toggle('text-tertiary', !valid);
                    lengthIcon.textContent = valid ? 'check_circle' : 'radio_button_unchecked';
                };
                passwordInput.addEventListener('input', updateHint);
                updateHint();
            }
        });
    </script>
    @endpush
</x-auth.split-shell>
