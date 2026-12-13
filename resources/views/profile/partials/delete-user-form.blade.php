<section class="space-y-5">
    <header>
        <h2 class="text-base font-bold text-ink">
            {{ __('Hapus Akun') }}
        </h2>

        <p class="mt-1 text-sm text-ink-secondary">
            {{ __('Setelah akun Anda dihapus, seluruh sesi login akan berakhir secara permanen.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Hapus Akun Saya') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-base font-bold text-ink">
                {{ __('Konfirmasi Penghapusan Akun') }}
            </h2>

            <p class="mt-2 text-sm text-ink-secondary">
                {{ __('Masukkan password Anda untuk mengonfirmasi bahwa Anda ingin menghapus akun ini secara permanen.') }}
            </p>

            <div class="mt-5">
                <x-input-label for="delete_account_password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="delete_account_password"
                    name="password"
                    type="password"
                    class="block w-full text-sm px-3.5 py-2.5"
                    placeholder="{{ __('Masukkan password Anda') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Batal') }}
                </x-secondary-button>

                <x-danger-button>
                    {{ __('Ya, Hapus Akun') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
