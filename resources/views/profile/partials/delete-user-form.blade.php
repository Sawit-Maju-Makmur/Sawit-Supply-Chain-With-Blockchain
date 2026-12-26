<section class="space-y-5">
    <header>
        <h2 class="text-headline-sm text-deep">
            Hapus Akun
        </h2>

        <p class="mt-1 text-body-md text-ink-muted">
            Setelah akun dihapus, seluruh data yang terhubung dengan akun ini akan dihapus secara permanen. Pastikan Anda sudah menyimpan data penting sebelum melanjutkan.
        </p>
    </header>

    <button
        type="button"
        class="sips-btn sips-btn-danger"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Hapus Akun</button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-headline-sm text-deep">
                Apakah Anda yakin ingin menghapus akun ini?
            </h2>

            <p class="mt-2 text-body-md text-ink-muted">
                Setelah akun dihapus, seluruh data akan hilang permanen. Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun.
            </p>

            <div class="mt-5">
                <x-input-label for="password" value="Kata Sandi" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-full sm:w-3/4"
                    placeholder="Masukkan kata sandi"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" class="sips-btn sips-btn-secondary" x-on:click="$dispatch('close')">
                    Batal
                </button>

                <button type="submit" class="sips-btn sips-btn-danger">
                    Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
