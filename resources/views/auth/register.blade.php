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
            Lengkapi data di bawah ini untuk membuat akun pemasok baru.
        </p>
    </div>

    <!-- Banner Status (misal: pendaftaran dibatalkan) -->
    @if (session('status'))
        <div aria-live="polite" class="p-4 rounded-xl bg-status-success-bg border border-status-success/25 text-status-success flex items-center gap-3 text-xs font-medium" role="status" dusk="register-status-banner">
            <span class="material-symbols-outlined text-lg shrink-0" aria-hidden="true">info</span>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <!-- Banner Error Umum -->
    @if ($errors->any())
        <div aria-live="assertive" class="p-4 rounded-xl bg-[#FBE4E4] border border-[#F5C6C6] text-[#B83232] flex items-start gap-3 shadow-sm" role="alert" dusk="register-error-banner">
            <span class="material-symbols-outlined text-[#B83232] text-xl shrink-0 mt-0.5" data-icon="error" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">error</span>
            <div class="flex-1">
                <h5 class="text-xs font-bold text-[#B83232] uppercase tracking-wider">Pendaftaran Gagal</h5>
                <ul class="mt-1 list-inside list-disc space-y-1 text-xs leading-snug">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-5" dusk="register-form">
        @csrf

        <!-- Nama Lengkap -->
        <div class="space-y-1.5">
            <label class="block text-sm font-semibold text-on-surface" for="name">
                Nama Lengkap <span class="text-red-500" aria-hidden="true">*</span>
            </label>
            <input class="w-full h-11 px-3.5 bg-surface-container-lowest border @error('name') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                   id="name"
                   name="name"
                   type="text"
                   value="{{ old('name', $pendingRegistration?->name) }}"
                   required
                   autofocus
                   autocomplete="name"
                   placeholder="Nama lengkap perusahaan atau pemilik"
                   dusk="register-name"/>
            @error('name')
                <p id="name-error" class="text-xs text-[#B83232] font-medium" dusk="error-name">{{ $message }}</p>
            @enderror
        </div>

        <!-- Alamat Email -->
        <div class="space-y-1.5">
            <label class="block text-sm font-semibold text-on-surface" for="email">
                Alamat Email <span class="text-red-500" aria-hidden="true">*</span>
            </label>
            <input class="w-full h-11 px-3.5 bg-surface-container-lowest border @error('email') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                   id="email"
                   name="email"
                   type="email"
                   value="{{ old('email', $pendingRegistration?->email) }}"
                   required
                   autocomplete="username"
                   placeholder="nama@perusahaan.co.id"
                   dusk="register-email"/>
            @error('email')
                <p id="email-error" class="text-xs text-[#B83232] font-medium" dusk="error-email">{{ $message }}</p>
            @enderror
        </div>

        <!-- Nomor Telepon & Alamat (Opsional) -->
        <div class="grid sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-on-surface" for="phone">Nomor Telepon</label>
                <input class="w-full h-11 px-3.5 bg-surface-container-lowest border @error('phone') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                       id="phone"
                       name="phone"
                       type="text"
                       value="{{ old('phone', $pendingRegistration?->verificationPhone()) }}"
                       autocomplete="tel"
                       placeholder="0812xxxxxx"
                       dusk="register-phone"/>
                @error('phone')
                    <p id="phone-error" class="text-xs text-[#B83232] font-medium" dusk="error-phone">{{ $message }}</p>
                @enderror
            </div>
            <div class="space-y-1.5">
                <label class="block text-sm font-semibold text-on-surface" for="address">Alamat</label>
                <input class="w-full h-11 px-3.5 bg-surface-container-lowest border @error('address') border-[#B83232] ring-1 ring-[#B83232] @else border-outline-variant @enderror rounded-xl text-on-surface text-sm placeholder:text-outline focus:outline-none focus:border-primary-container focus:ring-2 focus:ring-primary-container/20 transition-all duration-150"
                       id="address"
                       name="address"
                       type="text"
                       value="{{ old('address', $pendingRegistration?->address()) }}"
                       autocomplete="street-address"
                       placeholder="Alamat usaha atau kebun"
                       dusk="register-address"/>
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
                       autocomplete="new-password"
                       placeholder="Minimal 8 karakter"
                       dusk="register-password"/>
                <button aria-label="Tampilkan kata sandi"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-0 px-3 flex items-center text-xs font-semibold text-primary-container hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-r-xl cursor-pointer transition-colors"
                        id="togglePassword"
                        type="button"
                        dusk="toggle-password">
                    <span class="material-symbols-outlined text-xl" data-icon="visibility" id="passwordIcon" aria-hidden="true">visibility</span>
                </button>
            </div>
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
                       autocomplete="new-password"
                       placeholder="Ulangi kata sandi"
                       dusk="register-password-confirmation"/>
                <button aria-label="Tampilkan konfirmasi kata sandi"
                        aria-pressed="false"
                        class="absolute inset-y-0 right-0 px-3 flex items-center text-xs font-semibold text-primary-container hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-r-xl cursor-pointer transition-colors"
                        id="toggleConfirmPassword"
                        type="button"
                        dusk="toggle-password-confirmation">
                    <span class="material-symbols-outlined text-xl" data-icon="visibility" id="confirmPasswordIcon" aria-hidden="true">visibility</span>
                </button>
            </div>
        </div>

        <!-- Tombol Daftar -->
        <div class="pt-2">
            <button class="w-full h-12 bg-primary-container hover:bg-[#186340] active:scale-[0.99] text-white font-semibold text-sm rounded-xl flex items-center justify-center gap-2 shadow-sm transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-primary-container focus:ring-offset-2 cursor-pointer"
                    type="submit"
                    dusk="register-submit">
                <span>Daftar Sekarang</span>
                <span class="material-symbols-outlined text-lg" data-icon="arrow_forward" aria-hidden="true">arrow_forward</span>
            </button>
        </div>
    </form>

    <!-- Tautan Masuk -->
    <div class="text-center pt-2">
        <p class="text-xs text-tertiary">
            Sudah punya akun?
            <a class="text-primary-container font-semibold hover:underline" href="{{ route('login') }}" dusk="register-login-link">Masuk di sini</a>
        </p>
    </div>

    @push('scripts')
    <script>
        function togglePasswordVisibility(button, inputId, iconId, label) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input || !icon) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            icon.textContent = isPassword ? 'visibility_off' : 'visibility';
            button.setAttribute('aria-pressed', String(isPassword));
            button.setAttribute('aria-label', `${isPassword ? 'Sembunyikan' : 'Tampilkan'} ${label}`);
        }

        document.getElementById('togglePassword')?.addEventListener('click', function () {
            togglePasswordVisibility(this, 'password', 'passwordIcon', 'kata sandi');
        });

        document.getElementById('toggleConfirmPassword')?.addEventListener('click', function () {
            togglePasswordVisibility(this, 'password_confirmation', 'confirmPasswordIcon', 'konfirmasi kata sandi');
        });
    </script>
    @endpush
</x-auth.split-shell>
