<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('app.name', 'Tracker Omset') }}</title>

        <script>
            (() => {
                try {
                    const stored = localStorage.getItem('omset-theme');
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    if (stored === 'dark' || (!stored && prefersDark)) {
                        document.documentElement.classList.add('dark');
                    }
                } catch {}
            })();
        </script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|jetbrains-mono:500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans min-h-screen bg-canvas text-ink">
        <div class="min-h-screen flex flex-col justify-between p-4 sm:p-6 lg:p-8">
            <div class="flex items-center justify-between max-w-md w-full mx-auto">
                <a href="{{ route('omset.index') }}" class="inline-flex items-center gap-2.5 group">
                    <x-application-logo class="w-8 h-8 text-accent" />
                    <div class="flex flex-col">
                        <span class="text-sm font-bold tracking-tight text-ink leading-none">{{ config('app.name', 'Tracker Omset') }}</span>
                        <span class="text-[11px] font-medium text-ink-muted mt-0.5">Buku Kas Harian</span>
                    </div>
                </a>

                <button
                    type="button"
                    onclick="window.toggleTheme()"
                    aria-label="Ubah tema tampilan"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-line bg-surface text-ink-secondary hover:text-ink hover:border-line-strong transition"
                >
                    <svg class="w-4 h-4 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                    </svg>
                    <svg class="w-4 h-4 block dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                    </svg>
                </button>
            </div>

            <div class="w-full max-w-md mx-auto my-8 bg-surface border border-line rounded-xl p-6 sm:p-8 shadow-sm">
                {{ $slot }}
            </div>

            <div class="text-center text-xs text-ink-muted max-w-md w-full mx-auto">
                Akses terbatas untuk tim internal &bull; {{ config('app.name', 'Tracker Omset') }}
            </div>
        </div>
    </body>
</html>
