<nav x-data="{ open: false }" class="bg-surface/95 backdrop-blur border-b border-line sticky top-0 z-30">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center gap-8">
                <a href="{{ route('omset.index') }}" class="shrink-0 flex items-center gap-2.5 group">
                    <x-application-logo class="h-8 w-8 text-accent" />
                    <div class="flex items-baseline gap-2">
                        <span class="text-base font-bold tracking-tight text-ink">Tracker Omset</span>
                        <span class="hidden sm:inline-block text-[11px] font-mono font-medium uppercase tracking-wider px-1.5 py-0.5 rounded border border-line bg-subtle text-ink-muted">Ledger</span>
                    </div>
                </a>

                <div class="hidden sm:flex sm:items-center sm:gap-1 h-16">
                    <x-nav-link :href="route('omset.index')" :active="request()->routeIs('omset.*')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    <x-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">
                        {{ __('Profil & Keamanan') }}
                    </x-nav-link>
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:gap-3">
                <button
                    type="button"
                    onclick="window.toggleTheme()"
                    aria-label="Ubah tema tampilan"
                    title="Ubah mode terang / gelap"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-line bg-subtle text-ink-secondary hover:text-ink hover:border-line-strong transition"
                >
                    <svg class="w-4 h-4 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                    </svg>
                    <svg class="w-4 h-4 block dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                    </svg>
                </button>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2.5 px-2.5 py-1.5 border border-line rounded-lg text-sm font-medium text-ink bg-surface hover:bg-subtle hover:border-line-strong focus:outline-none transition">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-accent-soft text-accent font-mono text-xs font-semibold uppercase">
                                {{ mb_substr(Auth::user()->name, 0, 2) }}
                            </span>
                            <span class="max-w-[140px] truncate">{{ Auth::user()->name }}</span>
                            <svg class="h-4 w-4 text-ink-muted" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-2.5 border-b border-line">
                            <div class="text-xs font-semibold text-ink truncate">{{ Auth::user()->name }}</div>
                            <div class="text-xs text-ink-muted truncate">{{ Auth::user()->email }}</div>
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profil & Keamanan') }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link
                                :href="route('logout')"
                                class="text-danger hover:bg-danger-soft"
                                onclick="event.preventDefault(); this.closest('form').submit();"
                            >
                                {{ __('Keluar') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="flex items-center gap-2 sm:hidden">
                <button
                    type="button"
                    onclick="window.toggleTheme()"
                    aria-label="Ubah tema tampilan"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-line bg-subtle text-ink-secondary"
                >
                    <svg class="w-4 h-4 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                    </svg>
                    <svg class="w-4 h-4 block dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                    </svg>
                </button>

                <button @click="open = ! open" aria-label="Buka menu" class="inline-flex items-center justify-center p-2 rounded-lg border border-line text-ink-secondary hover:text-ink hover:bg-subtle focus:outline-none transition">
                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t border-line bg-surface">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('omset.index')" :active="request()->routeIs('omset.*')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">
                {{ __('Profil & Keamanan') }}
            </x-responsive-nav-link>
        </div>

        <div class="pt-4 pb-3 border-t border-line">
            <div class="px-4">
                <div class="font-semibold text-sm text-ink">{{ Auth::user()->name }}</div>
                <div class="font-normal text-xs text-ink-muted">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link
                        :href="route('logout')"
                        class="text-danger"
                        onclick="event.preventDefault(); this.closest('form').submit();"
                    >
                        {{ __('Keluar') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
