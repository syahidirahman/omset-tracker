<x-guest-layout title="Masuk">
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-tight text-ink">Masuk ke Buku Kas</h1>
        <p class="mt-1 text-sm text-ink-secondary">
            Gunakan akun tim Anda untuk mencatat dan memantau omset harian.
        </p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input
                id="email"
                class="block mt-1.5 w-full text-sm px-3.5 py-2.5"
                type="email"
                name="email"
                :value="old('email')"
                placeholder="nama@perusahaan.com"
                required
                autofocus
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div x-data="{ showPassword: false }">
            <x-input-label for="password" value="Password" />
            <div class="relative mt-1.5">
                <x-text-input
                    id="password"
                    class="block w-full text-sm px-3.5 py-2.5 pr-11"
                    x-bind:type="showPassword ? 'text' : 'password'"
                    name="password"
                    placeholder="Masukkan password"
                    required
                    autocomplete="current-password"
                />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                    class="absolute inset-y-0 right-0 px-3 flex items-center text-ink-muted hover:text-ink transition"
                >
                    <svg x-show="!showPassword" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <svg x-show="showPassword" style="display: none;" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path>
                        <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path>
                        <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path>
                        <path d="m2 2 20 20"></path>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="pt-1">
            <label for="remember_me" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="rounded border-line-strong bg-surface text-accent focus:ring-accent/40"
                    name="remember"
                >
                <span class="text-sm text-ink-secondary">Ingat sesi login saya</span>
            </label>
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full">
                Masuk ke Dashboard
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
