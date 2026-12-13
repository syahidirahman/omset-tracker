@php
    $rangeLabels = [
        '7' => '7 Hari',
        '30' => '30 Hari',
        '90' => '90 Hari',
        'all' => 'Semua',
    ];

    $rangeDescriptions = [
        '7' => '7 hari terakhir',
        '30' => '30 hari terakhir',
        '90' => '90 hari terakhir',
        'all' => 'seluruh catatan',
    ];

    $formatRupiah = static function (float|int|string $amount): string {
        $value = (float) $amount;
        $decimals = abs($value - floor($value)) > 0.0001 ? 2 : 0;

        return 'Rp '.number_format($value, $decimals, ',', '.');
    };

    $formatTrendPercent = static function (float $percent): string {
        $formatted = number_format(abs($percent), 1, ',', '.');

        return ($percent > 0 ? '+' : ($percent < 0 ? '-' : '')).$formatted.'%';
    };

    $latestEntry = $entries->last();
    $chartEntries = $entries->map(fn ($entry): array => [
        'date' => $entry->date->format('Y-m-d'),
        'omset' => (float) $entry->omset,
    ])->values();
    $allEntryIds = $entries->pluck('id')->map(fn ($id): string => (string) $id)->values()->all();
    $dailyGoal = $targetProgress['daily'];
    $monthlyGoal = $targetProgress['monthly'];
    $dailyInputValue = old('daily_target', $target?->daily_target !== null ? (string) (float) $target->daily_target : '');
    $monthlyInputValue = old('monthly_target', $target?->monthly_target !== null ? (string) (float) $target->monthly_target : '');
@endphp

<x-app-layout title="Dashboard">
    @push('head')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" defer></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js" defer></script>
    @endpush

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink">Ringkasan Omset</h1>
                <p class="mt-1 text-sm text-ink-secondary">
                    {{ now()->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    <span class="mx-1.5 text-line-strong">&bull;</span>
                    Menampilkan {{ $rangeDescriptions[$range] }}
                </p>
            </div>

            <nav aria-label="Filter rentang waktu" class="inline-flex items-center p-1 rounded-xl border border-line bg-subtle self-start sm:self-auto">
                @foreach ($rangeLabels as $value => $label)
                    <a
                        href="{{ route('omset.index', ['range' => $value]) }}"
                        @class([
                            'px-3 py-1.5 text-xs font-semibold rounded-lg transition whitespace-nowrap',
                            'bg-surface text-ink shadow-sm border border-line' => $range === $value,
                            'text-ink-secondary hover:text-ink border border-transparent' => $range !== $value,
                        ])
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </div>
    </x-slot>

    <div
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6"
        x-data="{
            entryDate: @js(old('date', now()->toDateString())),
            entryAmount: @js(old('omset', '')),
            knownDates: @js($chartEntries->pluck('date')->all()),
            formatPreview(val) {
                const n = Number(val);
                if (val === '' || Number.isNaN(n) || n < 0) {
                    return '';
                }
                const hasDecimals = Math.abs(n - Math.floor(n)) > 0.0001;
                return 'Rp ' + n.toLocaleString('id-ID', {
                    minimumFractionDigits: hasDecimals ? 2 : 0,
                    maximumFractionDigits: 2,
                });
            },
            editEntry(date, amount) {
                this.entryDate = date;
                this.entryAmount = Number.isInteger(Number(amount)) ? String(Number(amount)) : String(amount);
                this.$refs.entryForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                this.$nextTick(() => this.$refs.amountInput.focus());
            },
            get dateExists() {
                return this.knownDates.includes(this.entryDate);
            },
        }"
    >
        @if (session('success'))
            <div
                x-data="{ show: true }"
                x-show="show"
                x-transition
                class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border border-accent/30 bg-accent-soft text-accent text-sm font-medium"
                role="status"
            >
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <path d="m9 11 3 3L22 4"></path>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="show = false" aria-label="Tutup notifikasi" class="text-accent/70 hover:text-accent transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div
                x-data="{ show: true }"
                x-show="show"
                x-transition
                class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border border-danger/30 bg-danger-soft text-danger text-sm font-medium"
                role="alert"
            >
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="m15 9-6 6M9 9l6 6"></path>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="show = false" aria-label="Tutup notifikasi" class="text-danger/70 hover:text-danger transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        @endif

        @if ($errors->omsetBulk->any())
            <div class="px-4 py-3 rounded-xl border border-danger/30 bg-danger-soft text-danger text-sm font-medium" role="alert">
                @foreach ($errors->omsetBulk->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section aria-label="Ringkasan statistik omset" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-surface border border-line rounded-xl p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Total Omset</span>
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-accent-soft text-accent">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"></path>
                            <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"></path>
                        </svg>
                    </span>
                </div>
                <div>
                    <p class="font-mono tabular-nums text-xl sm:text-2xl font-semibold text-ink tracking-tight">{{ $formatRupiah($summary['total']) }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                        @if ($comparison !== null)
                            @php $trend = $comparison['total']; @endphp
                            @if ($trend['direction'] === 'up')
                                <span class="inline-flex items-center gap-1 font-mono font-semibold px-1.5 py-0.5 rounded bg-accent-soft text-accent">
                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
                                    {{ $formatTrendPercent($trend['percent']) }}
                                </span>
                                <span class="text-ink-muted">vs {{ $comparison['days'] }} hari lalu</span>
                            @elseif ($trend['direction'] === 'down')
                                <span class="inline-flex items-center gap-1 font-mono font-semibold px-1.5 py-0.5 rounded bg-danger-soft text-danger">
                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                    {{ $formatTrendPercent($trend['percent']) }}
                                </span>
                                <span class="text-ink-muted">vs {{ $comparison['days'] }} hari lalu</span>
                            @elseif ($trend['direction'] === 'flat')
                                <span class="inline-flex items-center font-mono font-semibold px-1.5 py-0.5 rounded bg-subtle text-ink-secondary border border-line">0%</span>
                                <span class="text-ink-muted">vs {{ $comparison['days'] }} hari lalu</span>
                            @elseif ($trend['direction'] === 'new')
                                <span class="inline-flex items-center font-semibold px-1.5 py-0.5 rounded bg-accent-soft text-accent">Baru</span>
                                <span class="text-ink-muted">periode lalu Rp 0</span>
                            @else
                                <span class="text-ink-muted">Tidak ada pembanding</span>
                            @endif
                        @else
                            <span class="text-ink-muted">Seluruh histori tercatat</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="bg-surface border border-line rounded-xl p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Rata-rata Harian</span>
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-subtle text-ink-secondary">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 3v18h18"></path>
                            <path d="m19 9-5 5-4-4-3 3"></path>
                        </svg>
                    </span>
                </div>
                <div>
                    <p class="font-mono tabular-nums text-xl sm:text-2xl font-semibold text-ink tracking-tight">{{ $formatRupiah(round($summary['average'])) }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                        @if ($comparison !== null)
                            @php $avgTrend = $comparison['average']; @endphp
                            @if ($avgTrend['direction'] === 'up')
                                <span class="inline-flex items-center gap-1 font-mono font-semibold px-1.5 py-0.5 rounded bg-accent-soft text-accent">
                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
                                    {{ $formatTrendPercent($avgTrend['percent']) }}
                                </span>
                                <span class="text-ink-muted">({{ $summary['count'] }} hari)</span>
                            @elseif ($avgTrend['direction'] === 'down')
                                <span class="inline-flex items-center gap-1 font-mono font-semibold px-1.5 py-0.5 rounded bg-danger-soft text-danger">
                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                    {{ $formatTrendPercent($avgTrend['percent']) }}
                                </span>
                                <span class="text-ink-muted">({{ $summary['count'] }} hari)</span>
                            @elseif ($avgTrend['direction'] === 'flat')
                                <span class="inline-flex items-center font-mono font-semibold px-1.5 py-0.5 rounded bg-subtle text-ink-secondary border border-line">0%</span>
                                <span class="text-ink-muted">({{ $summary['count'] }} hari)</span>
                            @elseif ($avgTrend['direction'] === 'new')
                                <span class="inline-flex items-center font-semibold px-1.5 py-0.5 rounded bg-accent-soft text-accent">Baru</span>
                                <span class="text-ink-muted">({{ $summary['count'] }} hari)</span>
                            @else
                                <span class="text-ink-muted">Dari {{ $summary['count'] }} hari tercatat</span>
                            @endif
                        @else
                            <span class="text-ink-muted">Dari {{ $summary['count'] }} hari tercatat</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="bg-surface border border-line rounded-xl p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Omset Tertinggi</span>
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-warning-soft text-warning">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                            <path d="M4 22h16"></path>
                            <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"></path>
                            <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"></path>
                            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                        </svg>
                    </span>
                </div>
                <div>
                    @if ($summary['peak_omset'] !== null)
                        <p class="font-mono tabular-nums text-xl sm:text-2xl font-semibold text-ink tracking-tight">{{ $formatRupiah($summary['peak_omset']) }}</p>
                        <p class="mt-2 text-xs text-ink-muted">{{ \Illuminate\Support\Carbon::parse($summary['peak_date'])->locale('id')->isoFormat('D MMM Y') }}</p>
                    @else
                        <p class="font-mono text-xl sm:text-2xl font-semibold text-ink-muted">&mdash;</p>
                        <p class="mt-2 text-xs text-ink-muted">Belum ada catatan</p>
                    @endif
                </div>
            </div>

            <div class="bg-surface border border-line rounded-xl p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Catatan Terakhir</span>
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-subtle text-ink-secondary">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="18" x="3" y="4" rx="2" ry="2"></rect>
                            <line x1="16" x2="16" y1="2" y2="6"></line>
                            <line x1="8" x2="8" y1="2" y2="6"></line>
                            <line x1="3" x2="21" y1="10" y2="10"></line>
                        </svg>
                    </span>
                </div>
                <div>
                    @if ($latestEntry !== null)
                        <p class="font-mono tabular-nums text-xl sm:text-2xl font-semibold text-ink tracking-tight">{{ $formatRupiah($latestEntry->omset) }}</p>
                        <p class="mt-2 text-xs text-ink-muted">{{ $latestEntry->date->locale('id')->isoFormat('D MMM Y') }}</p>
                    @else
                        <p class="font-mono text-xl sm:text-2xl font-semibold text-ink-muted">&mdash;</p>
                        <p class="mt-2 text-xs text-ink-muted">Belum ada catatan</p>
                    @endif
                </div>
            </div>
        </section>

        <section
            aria-label="Target omset harian dan bulanan"
            x-data="{ editingTargets: @js($errors->targets->any()) }"
            class="bg-surface border border-line rounded-xl p-5 sm:p-6"
        >
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-base font-bold text-ink">Target Omset</h2>
                    <p class="text-xs text-ink-secondary mt-0.5">
                        Pantau progres pencapaian omset hari ini dan bulan {{ now()->locale('id')->isoFormat('MMMM Y') }}.
                    </p>
                </div>

                <button
                    type="button"
                    @click="editingTargets = !editingTargets"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-line bg-subtle hover:border-line-strong text-xs font-semibold text-ink transition self-start sm:self-auto"
                >
                    <svg class="w-3.5 h-3.5 text-ink-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                    </svg>
                    <span x-text="editingTargets ? 'Tutup Pengaturan' : 'Atur Target'">Atur Target</span>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-ink-secondary">Target Harian (Hari Ini)</span>
                        @if ($dailyGoal['target'] !== null)
                            <span @class([
                                'font-mono text-xs font-semibold px-2 py-0.5 rounded',
                                'bg-accent-soft text-accent' => $dailyGoal['achieved'],
                                'bg-subtle text-ink-secondary border border-line' => ! $dailyGoal['achieved'],
                            ])>
                                {{ number_format($dailyGoal['percent'], 1, ',', '.') }}%
                            </span>
                        @else
                            <span class="text-[11px] font-medium text-ink-muted">Belum diatur</span>
                        @endif
                    </div>

                    <div class="h-2.5 w-full rounded-full bg-subtle border border-line overflow-hidden">
                        <div
                            class="h-full rounded-full bg-accent transition-all duration-300"
                            style="width: {{ $dailyGoal['bar_percent'] }}%;"
                        ></div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-mono tabular-nums text-ink">
                            {{ $formatRupiah($dailyGoal['actual']) }}
                            @if ($dailyGoal['target'] !== null)
                                <span class="text-ink-muted">/ {{ $formatRupiah($dailyGoal['target']) }}</span>
                            @endif
                        </span>

                        @if ($dailyGoal['target'] !== null)
                            @if ($dailyGoal['achieved'])
                                <span class="font-semibold text-accent">
                                    Tercapai{{ $dailyGoal['surplus'] > 0 ? ' (+'.$formatRupiah($dailyGoal['surplus']).')' : '' }}
                                </span>
                            @else
                                <span class="font-medium text-ink-secondary">
                                    Kurang <span class="font-mono tabular-nums font-semibold text-ink">{{ $formatRupiah($dailyGoal['remaining']) }}</span>
                                </span>
                            @endif
                        @else
                            <span class="text-ink-muted">Klik Atur Target untuk menambahkan</span>
                        @endif
                    </div>
                </div>

                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-ink-secondary">Target Bulanan ({{ now()->locale('id')->isoFormat('MMM Y') }})</span>
                        @if ($monthlyGoal['target'] !== null)
                            <span @class([
                                'font-mono text-xs font-semibold px-2 py-0.5 rounded',
                                'bg-accent-soft text-accent' => $monthlyGoal['achieved'],
                                'bg-subtle text-ink-secondary border border-line' => ! $monthlyGoal['achieved'],
                            ])>
                                {{ number_format($monthlyGoal['percent'], 1, ',', '.') }}%
                            </span>
                        @else
                            <span class="text-[11px] font-medium text-ink-muted">Belum diatur</span>
                        @endif
                    </div>

                    <div class="h-2.5 w-full rounded-full bg-subtle border border-line overflow-hidden">
                        <div
                            class="h-full rounded-full bg-accent transition-all duration-300"
                            style="width: {{ $monthlyGoal['bar_percent'] }}%;"
                        ></div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-mono tabular-nums text-ink">
                            {{ $formatRupiah($monthlyGoal['actual']) }}
                            @if ($monthlyGoal['target'] !== null)
                                <span class="text-ink-muted">/ {{ $formatRupiah($monthlyGoal['target']) }}</span>
                            @endif
                        </span>

                        @if ($monthlyGoal['target'] !== null)
                            @if ($monthlyGoal['achieved'])
                                <span class="font-semibold text-accent">
                                    Tercapai{{ $monthlyGoal['surplus'] > 0 ? ' (+'.$formatRupiah($monthlyGoal['surplus']).')' : '' }}
                                </span>
                            @else
                                <span class="font-medium text-ink-secondary">
                                    Kurang <span class="font-mono tabular-nums font-semibold text-ink">{{ $formatRupiah($monthlyGoal['remaining']) }}</span>
                                </span>
                            @endif
                        @else
                            <span class="text-ink-muted">Klik Atur Target untuk menambahkan</span>
                        @endif
                    </div>
                </div>
            </div>

            <form
                x-show="editingTargets"
                x-transition
                method="POST"
                action="{{ route('omset.targets.update') }}"
                class="mt-5 pt-5 border-t border-line grid grid-cols-1 md:grid-cols-12 gap-4 items-start"
                style="{{ $errors->targets->any() ? '' : 'display: none;' }}"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="range" value="{{ $range }}">

                <div class="md:col-span-4">
                    <x-input-label for="daily_target" value="Target Harian (Rp)" />
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-xs font-mono font-semibold text-ink-muted">Rp</span>
                        <x-text-input
                            id="daily_target"
                            type="number"
                            name="daily_target"
                            :value="$dailyInputValue"
                            min="0"
                            max="9999999999999.99"
                            step="0.01"
                            placeholder="Kosongkan untuk menghapus"
                            class="block w-full text-sm pl-10 pr-3.5 py-2 font-mono tabular-nums"
                        />
                    </div>
                    <x-input-error :messages="$errors->targets->get('daily_target')" class="mt-1" />
                </div>

                <div class="md:col-span-4">
                    <x-input-label for="monthly_target" value="Target Bulanan (Rp)" />
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-xs font-mono font-semibold text-ink-muted">Rp</span>
                        <x-text-input
                            id="monthly_target"
                            type="number"
                            name="monthly_target"
                            :value="$monthlyInputValue"
                            min="0"
                            max="9999999999999.99"
                            step="0.01"
                            placeholder="Kosongkan untuk menghapus"
                            class="block w-full text-sm pl-10 pr-3.5 py-2 font-mono tabular-nums"
                        />
                    </div>
                    <x-input-error :messages="$errors->targets->get('monthly_target')" class="mt-1" />
                </div>

                <div class="md:col-span-4 md:pt-[22px] flex items-center gap-2">
                    <x-primary-button class="flex-1 py-2 text-xs">
                        Simpan Target
                    </x-primary-button>
                    <x-secondary-button @click="editingTargets = false" class="py-2 text-xs">
                        Batal
                    </x-secondary-button>
                </div>
            </form>
        </section>

        <section x-ref="entryForm" aria-label="Form pencatatan omset" class="bg-surface border border-line rounded-xl p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-ink">Catat Omset Harian</h2>
                    <p class="text-xs text-ink-secondary mt-0.5">
                        Memilih tanggal yang sudah tercatat akan memperbarui nominal sebelumnya.
                    </p>
                </div>
                <span
                    x-show="dateExists"
                    style="display: none;"
                    class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full bg-warning-soft text-warning border border-warning/20 self-start sm:self-auto"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                    </svg>
                    <span>Mode perbarui tanggal</span>
                </span>
            </div>

            <form method="POST" action="{{ route('omset.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                @csrf
                <input type="hidden" name="range" value="{{ $range }}">

                <div class="md:col-span-4">
                    <x-input-label for="omset_date" value="Tanggal" />
                    <x-text-input
                        id="omset_date"
                        x-ref="dateInput"
                        x-model="entryDate"
                        type="date"
                        name="date"
                        class="mt-1.5 block w-full text-sm px-3.5 py-2.5 font-mono"
                        required
                    />
                    <x-input-error :messages="$errors->omset->get('date')" class="mt-1.5" />
                </div>

                <div class="md:col-span-5">
                    <div class="flex items-center justify-between gap-2">
                        <x-input-label for="omset_amount" value="Nominal Omset" />
                        <span
                            x-show="formatPreview(entryAmount) !== ''"
                            x-text="formatPreview(entryAmount)"
                            style="display: none;"
                            class="text-xs font-mono tabular-nums font-medium text-accent"
                        ></span>
                    </div>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-mono font-semibold text-ink-muted">
                            Rp
                        </span>
                        <x-text-input
                            id="omset_amount"
                            x-ref="amountInput"
                            x-model="entryAmount"
                            type="number"
                            name="omset"
                            placeholder="1500000"
                            min="0"
                            max="9999999999999.99"
                            step="0.01"
                            class="block w-full text-sm pl-11 pr-3.5 py-2.5 font-mono tabular-nums"
                            required
                        />
                    </div>
                    <x-input-error :messages="$errors->omset->get('omset')" class="mt-1.5" />
                </div>

                <div class="md:col-span-3 md:pt-[22px] flex items-center gap-2">
                    <x-primary-button class="w-full">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        <span x-text="dateExists ? 'Perbarui' : 'Simpan'">Simpan</span>
                    </x-primary-button>
                </div>
            </form>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 space-y-6">
                <section aria-label="Grafik performa omset" class="bg-surface border border-line rounded-xl overflow-hidden">
                    <div class="p-5 sm:p-6 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-line">
                        <div>
                            <h2 class="text-base font-bold text-ink">Performa Omset Harian</h2>
                            <p class="text-xs text-ink-secondary mt-0.5">
                                Distribusi pendapatan tercatat untuk {{ $rangeDescriptions[$range] }}.
                            </p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-md border border-line bg-subtle font-mono text-xs font-medium text-ink-secondary self-start sm:self-auto">
                            {{ $entries->count() }} entri
                        </span>
                    </div>

                    <div class="p-5 sm:p-6">
                        <div class="relative h-72 sm:h-80 w-full">
                            <canvas id="omsetChart" class="{{ $entries->isEmpty() ? 'hidden' : '' }}"></canvas>

                            @if ($entries->isEmpty())
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-center px-6">
                                    <div class="w-11 h-11 rounded-xl border border-line bg-subtle flex items-center justify-center text-ink-muted mb-3">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 3v18h18"></path>
                                            <path d="M7 16v-4"></path>
                                            <path d="M12 16V8"></path>
                                            <path d="M17 16v-6"></path>
                                        </svg>
                                    </div>
                                    <p class="text-sm font-semibold text-ink">Belum ada data pada rentang ini</p>
                                    <p class="mt-1 text-xs text-ink-secondary max-w-xs">
                                        Tambahkan catatan omset pada formulir di atas atau ubah filter periode ke rentang yang lebih panjang.
                                    </p>
                                </div>
                            @endif

                            <div id="chartFallback" class="hidden absolute inset-0 flex flex-col items-center justify-center text-center px-6">
                                <p class="text-sm font-semibold text-ink">Grafik tidak dapat dimuat</p>
                                <p class="mt-1 text-xs text-ink-secondary max-w-xs">
                                    Periksa koneksi internet Anda untuk memuat pustaka grafik. Data omset tetap tersedia pada panel Riwayat Catatan.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-line bg-subtle/60 px-5 sm:px-6 py-4 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-0.5">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-ink-secondary">Ekspor Laporan PDF</h3>
                                <p class="text-xs text-ink-muted">
                                    Pilih periode cepat atau atur rentang tanggal kustom.
                                </p>
                            </div>

                            <div id="pdfPresetGroup" class="inline-flex flex-wrap items-center p-1 rounded-lg border border-line bg-surface gap-0.5 self-start sm:self-auto">
                                <button type="button" data-pdf-preset="7" class="pdf-preset-btn px-2.5 py-1 text-[11px] font-semibold rounded-md transition">7 Hari</button>
                                <button type="button" data-pdf-preset="30" class="pdf-preset-btn px-2.5 py-1 text-[11px] font-semibold rounded-md transition">30 Hari</button>
                                <button type="button" data-pdf-preset="90" class="pdf-preset-btn px-2.5 py-1 text-[11px] font-semibold rounded-md transition">90 Hari</button>
                                <button type="button" data-pdf-preset="all" class="pdf-preset-btn px-2.5 py-1 text-[11px] font-semibold rounded-md transition">Semua</button>
                                <button type="button" data-pdf-preset="custom" class="pdf-preset-btn px-2.5 py-1 text-[11px] font-semibold rounded-md transition">Kustom</button>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                            <div id="pdfCustomDates" class="flex flex-col sm:flex-row sm:items-end gap-2.5">
                                <div>
                                    <label for="pdfStartDate" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted mb-1">Dari</label>
                                    <input
                                        type="date"
                                        id="pdfStartDate"
                                        class="block w-full sm:w-auto rounded-lg border border-line bg-surface text-ink text-xs font-mono px-3 py-2 focus:border-accent focus:ring-2 focus:ring-accent/20"
                                    >
                                </div>
                                <div>
                                    <label for="pdfEndDate" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted mb-1">Sampai</label>
                                    <input
                                        type="date"
                                        id="pdfEndDate"
                                        class="block w-full sm:w-auto rounded-lg border border-line bg-surface text-ink text-xs font-mono px-3 py-2 focus:border-accent focus:ring-2 focus:ring-accent/20"
                                    >
                                </div>
                            </div>

                            <div id="pdfPresetNote" class="hidden text-xs text-ink-secondary py-2"></div>

                            <button
                                type="button"
                                id="downloadPdfBtn"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-line-strong bg-surface hover:bg-canvas text-ink text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-accent/30 disabled:opacity-50 transition whitespace-nowrap sm:ml-auto"
                            >
                                <svg id="pdfBtnIcon" class="w-4 h-4 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" x2="12" y1="15" y2="3"></line>
                                </svg>
                                <span id="pdfBtnLabel">Unduh PDF</span>
                            </button>
                        </div>

                        <p id="pdfFeedback" class="hidden text-xs font-medium rounded-lg px-3 py-2 border"></p>
                    </div>
                </section>
            </div>

            <div class="lg:col-span-4 space-y-6">
                <section
                    x-data="{
                        collapsed: false,
                        allIds: @js($allEntryIds),
                        selectedIds: [],
                        confirmMode: null,
                        get allSelected() {
                            return this.allIds.length > 0 && this.selectedIds.length === this.allIds.length;
                        },
                        toggleAll() {
                            if (this.allSelected) {
                                this.selectedIds = [];
                            } else {
                                this.selectedIds = [...this.allIds];
                            }
                            this.confirmMode = null;
                        },
                    }"
                    aria-label="Riwayat catatan omset"
                    class="bg-surface border border-line rounded-xl overflow-hidden"
                >
                    <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h2 class="text-sm font-bold text-ink">Riwayat Catatan</h2>
                            <span class="font-mono text-[11px] font-medium px-1.5 py-0.5 rounded bg-subtle border border-line text-ink-muted">
                                {{ $entries->count() }}
                            </span>
                        </div>
                        <button
                            type="button"
                            @click="collapsed = !collapsed"
                            class="text-xs font-semibold text-ink-secondary hover:text-ink transition"
                            x-text="collapsed ? 'Tampilkan' : 'Sembunyikan'"
                        >
                            Sembunyikan
                        </button>
                    </div>

                    @if ($entries->isNotEmpty())
                        <div x-show="!collapsed" class="px-5 py-2.5 border-b border-line bg-subtle/60 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <label class="inline-flex items-center gap-2 cursor-pointer select-none text-xs font-medium text-ink-secondary hover:text-ink">
                                    <input
                                        type="checkbox"
                                        :checked="allSelected"
                                        @change="toggleAll()"
                                        class="rounded border-line-strong bg-surface text-accent focus:ring-accent/40 w-3.5 h-3.5"
                                    >
                                    <span x-text="selectedIds.length > 0 ? selectedIds.length + ' dipilih' : 'Pilih semua'">Pilih semua</span>
                                </label>

                                <div class="flex items-center gap-1.5">
                                    <button
                                        x-show="selectedIds.length > 0"
                                        style="display: none;"
                                        type="button"
                                        @click="confirmMode = 'selected'"
                                        class="px-2 py-1 text-[11px] font-semibold rounded-md bg-danger-soft text-danger border border-danger/20 hover:bg-danger hover:text-white transition whitespace-nowrap"
                                    >
                                        Hapus Terpilih
                                    </button>
                                    <button
                                        type="button"
                                        @click="confirmMode = 'range'"
                                        class="px-2 py-1 text-[11px] font-semibold rounded-md border border-line text-ink-secondary hover:border-danger/40 hover:text-danger hover:bg-danger-soft transition whitespace-nowrap"
                                    >
                                        Bersihkan {{ $range === 'all' ? 'Semua' : $range.'H' }}
                                    </button>
                                </div>
                            </div>

                            <div
                                x-show="confirmMode !== null"
                                style="display: none;"
                                class="flex items-center justify-between gap-2 p-2.5 rounded-lg bg-danger-soft border border-danger/25 text-xs text-danger"
                            >
                                <span
                                    class="font-medium leading-snug"
                                    x-text="confirmMode === 'selected'
                                        ? 'Hapus ' + selectedIds.length + ' catatan yang dipilih?'
                                        : 'Bersihkan seluruh {{ $entries->count() }} catatan pada tampilan ini?'"
                                ></span>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button
                                        type="button"
                                        @click="confirmMode = null"
                                        class="px-2 py-1 text-[11px] font-semibold rounded-md bg-surface border border-line text-ink-secondary hover:text-ink transition"
                                    >
                                        Batal
                                    </button>
                                    <form method="POST" action="{{ route('omset.bulk-destroy') }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="range" value="{{ $range }}">
                                        <input type="hidden" name="mode" :value="confirmMode ?? 'selected'">
                                        <template x-for="id in selectedIds" :key="id">
                                            <input type="hidden" name="ids[]" :value="id">
                                        </template>
                                        <button
                                            type="submit"
                                            class="px-2 py-1 text-[11px] font-semibold rounded-md bg-danger text-white hover:opacity-90 transition"
                                        >
                                            Ya, Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div x-show="!collapsed" class="max-h-[360px] overflow-y-auto ledger-scroll divide-y divide-line">
                        @forelse ($entries->sortByDesc('date') as $entry)
                            <div
                                x-data="{ confirming: false }"
                                class="px-5 py-3 flex items-center justify-between gap-2.5 hover:bg-subtle/70 transition"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <input
                                        type="checkbox"
                                        value="{{ $entry->id }}"
                                        x-model="selectedIds"
                                        @change="confirmMode = null"
                                        aria-label="Pilih omset {{ $entry->date->format('Y-m-d') }}"
                                        class="rounded border-line-strong bg-surface text-accent focus:ring-accent/40 w-3.5 h-3.5 shrink-0"
                                    >
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-ink font-mono">
                                            {{ $entry->date->locale('id')->isoFormat('D MMM YYYY') }}
                                        </div>
                                        <div class="text-[11px] text-ink-muted">
                                            {{ $entry->date->locale('id')->isoFormat('dddd') }}
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span x-show="!confirming" class="font-mono tabular-nums text-xs sm:text-sm font-semibold text-ink">
                                        {{ $formatRupiah($entry->omset) }}
                                    </span>

                                    <button
                                        x-show="!confirming"
                                        type="button"
                                        @click="editEntry(@js($entry->date->format('Y-m-d')), @js((float) $entry->omset))"
                                        title="Ubah catatan tanggal ini"
                                        aria-label="Ubah omset {{ $entry->date->format('Y-m-d') }}"
                                        class="p-1.5 rounded-md text-ink-muted hover:text-accent hover:bg-accent-soft transition"
                                    >
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                        </svg>
                                    </button>

                                    <button
                                        x-show="!confirming"
                                        type="button"
                                        @click="confirming = true"
                                        title="Hapus catatan"
                                        aria-label="Hapus omset {{ $entry->date->format('Y-m-d') }}"
                                        class="p-1.5 rounded-md text-ink-muted hover:text-danger hover:bg-danger-soft transition"
                                    >
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 6h18"></path>
                                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                        </svg>
                                    </button>

                                    <div x-show="confirming" style="display: none;" class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="confirming = false"
                                            class="px-2 py-1 text-[11px] font-semibold rounded-md border border-line text-ink-secondary hover:text-ink transition"
                                        >
                                            Batal
                                        </button>
                                        <form method="POST" action="{{ route('omset.destroy', $entry) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="range" value="{{ $range }}">
                                            <button
                                                type="submit"
                                                class="px-2 py-1 text-[11px] font-semibold rounded-md bg-danger text-white hover:opacity-90 transition"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="px-5 py-8 text-center text-xs text-ink-muted">
                                Belum ada catatan omset yang tersimpan.
                            </div>
                        @endforelse
                    </div>
                </section>

                <section aria-label="Manajemen akun tim" class="bg-surface border border-line rounded-xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-ink">Tim &amp; Akses Akun</h2>
                        <span class="font-mono text-[11px] font-medium px-1.5 py-0.5 rounded bg-subtle border border-line text-ink-muted">
                            {{ $users->count() }}
                        </span>
                    </div>

                    <div class="divide-y divide-line max-h-56 overflow-y-auto ledger-scroll">
                        @foreach ($users as $account)
                            <div
                                x-data="{ confirming: false }"
                                class="px-5 py-3 flex items-center justify-between gap-3"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-subtle border border-line font-mono text-xs font-semibold text-ink-secondary uppercase shrink-0">
                                        {{ mb_substr($account->name, 0, 2) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs font-semibold text-ink truncate">{{ $account->name }}</span>
                                            @if ($account->id === Auth::id())
                                                <span class="shrink-0 text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded bg-accent-soft text-accent">Anda</span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-ink-muted truncate">{{ $account->email }}</p>
                                    </div>
                                </div>

                                @if ($account->id !== Auth::id())
                                    <div class="shrink-0">
                                        <button
                                            x-show="!confirming"
                                            type="button"
                                            @click="confirming = true"
                                            aria-label="Hapus akun {{ $account->email }}"
                                            class="p-1.5 rounded-md text-ink-muted hover:text-danger hover:bg-danger-soft transition"
                                        >
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18"></path>
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                            </svg>
                                        </button>

                                        <div x-show="confirming" style="display: none;" class="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                @click="confirming = false"
                                                class="px-2 py-1 text-[11px] font-semibold rounded-md border border-line text-ink-secondary hover:text-ink transition"
                                            >
                                                Batal
                                            </button>
                                            <form method="POST" action="{{ route('users.destroy', $account) }}">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="range" value="{{ $range }}">
                                                <button
                                                    type="submit"
                                                    class="px-2 py-1 text-[11px] font-semibold rounded-md bg-danger text-white hover:opacity-90 transition"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-line bg-subtle/50 p-5" x-data="{ open: @js($errors->userCreation->any()), showPassword: false }">
                        <button
                            type="button"
                            @click="open = !open"
                            class="w-full flex items-center justify-between text-xs font-bold text-ink hover:text-accent transition"
                        >
                            <span>Tambah Akun Baru</span>
                            <svg
                                class="w-4 h-4 text-ink-muted transition-transform duration-150"
                                :class="{ 'rotate-180': open }"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="m6 9 6 6 6-6"></path>
                            </svg>
                        </button>

                        <form
                            x-show="open"
                            x-transition
                            method="POST"
                            action="{{ route('users.store') }}"
                            class="mt-4 space-y-3"
                            style="{{ $errors->userCreation->any() ? '' : 'display: none;' }}"
                        >
                            @csrf
                            <input type="hidden" name="range" value="{{ $range }}">

                            <div>
                                <x-input-label for="new_user_name" value="Nama Lengkap" />
                                <x-text-input
                                    id="new_user_name"
                                    type="text"
                                    name="name"
                                    :value="old('name')"
                                    placeholder="Nama anggota tim"
                                    class="mt-1 block w-full text-xs px-3 py-2"
                                    required
                                />
                                <x-input-error :messages="$errors->userCreation->get('name')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="new_user_email" value="Alamat Email" />
                                <x-text-input
                                    id="new_user_email"
                                    type="email"
                                    name="email"
                                    :value="old('email')"
                                    placeholder="email@perusahaan.com"
                                    class="mt-1 block w-full text-xs px-3 py-2"
                                    required
                                />
                                <x-input-error :messages="$errors->userCreation->get('email')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="new_user_password" value="Password" />
                                <div class="relative mt-1">
                                    <x-text-input
                                        id="new_user_password"
                                        x-bind:type="showPassword ? 'text' : 'password'"
                                        name="password"
                                        placeholder="Minimal 8 karakter"
                                        class="block w-full text-xs px-3 py-2 pr-9"
                                        required
                                    />
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                                        class="absolute inset-y-0 right-0 px-2.5 flex items-center text-ink-muted hover:text-ink transition"
                                    >
                                        <svg x-show="!showPassword" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <svg x-show="showPassword" style="display: none;" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="m2 2 20 20"></path>
                                            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"></path>
                                            <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"></path>
                                            <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"></path>
                                        </svg>
                                    </button>
                                </div>
                                <x-input-error :messages="$errors->userCreation->get('password')" class="mt-1" />
                            </div>

                            <x-primary-button class="w-full py-2 text-xs">
                                Daftarkan Akun
                            </x-primary-button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const entries = {{ Js::from($chartEntries) }};
                const exportEndpoint = {{ Js::from(route('omset.export')) }};
                const appUserName = {{ Js::from(Auth::user()->name) }};
                const defaultToday = {{ Js::from(now()->toDateString()) }};
                const initialRange = {{ Js::from($range) }};

                const formatRupiah = (amount) => {
                    const value = Number(amount);
                    const hasDecimals = Math.abs(value - Math.floor(value)) > 0.0001;
                    return 'Rp ' + value.toLocaleString('id-ID', {
                        minimumFractionDigits: hasDecimals ? 2 : 0,
                        maximumFractionDigits: 2,
                    });
                };

                const formatCompactAxis = (value) => {
                    if (value >= 1e9) return (value / 1e9).toFixed(value % 1e9 === 0 ? 0 : 1) + 'M';
                    if (value >= 1e6) return (value / 1e6).toFixed(value % 1e6 === 0 ? 0 : 1) + 'jt';
                    if (value >= 1e3) return (value / 1e3).toFixed(0) + 'rb';
                    return String(value);
                };

                const formatLongDate = (dateStr) => {
                    return new Date(dateStr + 'T00:00:00').toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                    });
                };

                const subtractDaysIso = (isoDate, days) => {
                    const d = new Date(isoDate + 'T00:00:00');
                    d.setDate(d.getDate() - days);
                    const y = d.getFullYear();
                    const m = String(d.getMonth() + 1).padStart(2, '0');
                    const day = String(d.getDate()).padStart(2, '0');
                    return `${y}-${m}-${day}`;
                };

                const getPalette = (isDark) => ({
                    bar: isDark ? '#14b8a6' : '#0f766e',
                    barHover: isDark ? '#2dd4bf' : '#0d5e58',
                    tick: isDark ? '#a8a49b' : '#57534e',
                    grid: isDark ? 'rgba(59, 66, 61, 0.7)' : 'rgba(228, 224, 216, 0.9)',
                    tooltipBg: isDark ? '#181b19' : '#18181b',
                    tooltipBorder: isDark ? '#3b423d' : '#18181b',
                });

                const pdfStartInput = document.getElementById('pdfStartDate');
                const pdfEndInput = document.getElementById('pdfEndDate');
                const pdfCustomDates = document.getElementById('pdfCustomDates');
                const pdfPresetNote = document.getElementById('pdfPresetNote');
                const pdfPresetButtons = Array.from(document.querySelectorAll('.pdf-preset-btn'));
                const downloadPdfBtn = document.getElementById('downloadPdfBtn');
                const pdfBtnLabel = document.getElementById('pdfBtnLabel');
                const pdfFeedback = document.getElementById('pdfFeedback');

                let activePdfPreset = ['7', '30', '90', 'all'].includes(initialRange) ? initialRange : '30';

                const presetLabels = {
                    '7': '7 hari terakhir',
                    '30': '30 hari terakhir',
                    '90': '90 hari terakhir',
                    'all': 'seluruh data tersimpan di database',
                };

                const applyPdfPreset = (preset) => {
                    activePdfPreset = preset;
                    clearFeedback();

                    pdfPresetButtons.forEach((btn) => {
                        const isActive = btn.dataset.pdfPreset === preset;
                        btn.classList.toggle('bg-accent', isActive);
                        btn.classList.toggle('text-white', isActive);
                        btn.classList.toggle('text-ink-secondary', !isActive);
                        btn.classList.toggle('hover:text-ink', !isActive);
                    });

                    if (preset === 'custom') {
                        pdfCustomDates.classList.remove('hidden');
                        pdfPresetNote.classList.add('hidden');
                        if (!pdfStartInput.value) {
                            pdfStartInput.value = entries.length > 0 ? entries[0].date : defaultToday;
                        }
                        if (!pdfEndInput.value) {
                            pdfEndInput.value = entries.length > 0 ? entries[entries.length - 1].date : defaultToday;
                        }
                    } else if (preset === 'all') {
                        pdfCustomDates.classList.add('hidden');
                        pdfPresetNote.classList.remove('hidden');
                        pdfPresetNote.textContent = 'Mencakup seluruh riwayat omset yang ada di database.';
                    } else {
                        const days = Number(preset);
                        const startIso = subtractDaysIso(defaultToday, days - 1);
                        pdfStartInput.value = startIso;
                        pdfEndInput.value = defaultToday;
                        pdfCustomDates.classList.add('hidden');
                        pdfPresetNote.classList.remove('hidden');
                        pdfPresetNote.textContent = `Periode: ${formatLongDate(startIso)} s/d ${formatLongDate(defaultToday)}.`;
                    }
                };

                const showFeedback = (message, tone = 'error') => {
                    pdfFeedback.textContent = message;
                    pdfFeedback.classList.remove(
                        'hidden',
                        'bg-danger-soft',
                        'text-danger',
                        'border-danger/30',
                        'bg-accent-soft',
                        'text-accent',
                        'border-accent/30'
                    );

                    if (tone === 'success') {
                        pdfFeedback.classList.add('bg-accent-soft', 'text-accent', 'border-accent/30');
                    } else {
                        pdfFeedback.classList.add('bg-danger-soft', 'text-danger', 'border-danger/30');
                    }
                };

                const clearFeedback = () => {
                    pdfFeedback.classList.add('hidden');
                    pdfFeedback.textContent = '';
                };

                pdfPresetButtons.forEach((btn) => {
                    btn.addEventListener('click', () => applyPdfPreset(btn.dataset.pdfPreset));
                });
                applyPdfPreset(activePdfPreset);

                let omsetChart = null;
                const chartCanvas = document.getElementById('omsetChart');
                const chartFallback = document.getElementById('chartFallback');

                if (entries.length > 0) {
                    if (typeof window.Chart === 'undefined') {
                        chartCanvas.classList.add('hidden');
                        chartFallback.classList.remove('hidden');
                    } else {
                        const initialPalette = getPalette(document.documentElement.classList.contains('dark'));
                        const labels = entries.map((entry) =>
                            new Date(entry.date + 'T00:00:00').toLocaleDateString('id-ID', {
                                day: '2-digit',
                                month: 'short',
                            })
                        );
                        const values = entries.map((entry) => entry.omset);

                        omsetChart = new Chart(chartCanvas.getContext('2d'), {
                            type: 'bar',
                            data: {
                                labels,
                                datasets: [{
                                    label: 'Omset',
                                    data: values,
                                    backgroundColor: initialPalette.bar,
                                    hoverBackgroundColor: initialPalette.barHover,
                                    borderRadius: { topLeft: 5, topRight: 5, bottomLeft: 0, bottomRight: 0 },
                                    maxBarThickness: 36,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                interaction: {
                                    mode: 'index',
                                    intersect: false,
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: initialPalette.tooltipBg,
                                        borderColor: initialPalette.tooltipBorder,
                                        borderWidth: 1,
                                        padding: 10,
                                        cornerRadius: 8,
                                        titleColor: '#f3f2ee',
                                        bodyColor: '#f3f2ee',
                                        displayColors: false,
                                        callbacks: {
                                            title: (items) => {
                                                const idx = items[0]?.dataIndex ?? 0;
                                                return entries[idx] ? formatLongDate(entries[idx].date) : '';
                                            },
                                            label: (ctx) => formatRupiah(ctx.parsed.y),
                                        },
                                    },
                                },
                                scales: {
                                    x: {
                                        ticks: {
                                            color: initialPalette.tick,
                                            font: { family: '"JetBrains Mono", monospace', size: 11 },
                                            maxRotation: 0,
                                            autoSkip: true,
                                            maxTicksLimit: 10,
                                        },
                                        grid: { display: false },
                                        border: { color: initialPalette.grid },
                                    },
                                    y: {
                                        beginAtZero: true,
                                        ticks: {
                                            color: initialPalette.tick,
                                            font: { family: '"JetBrains Mono", monospace', size: 11 },
                                            callback: formatCompactAxis,
                                        },
                                        grid: { color: initialPalette.grid },
                                        border: { display: false, dash: [4, 4] },
                                    },
                                },
                            },
                        });
                    }
                }

                window.addEventListener('theme-changed', (event) => {
                    if (!omsetChart) {
                        return;
                    }
                    const palette = getPalette(Boolean(event.detail?.isDark));
                    omsetChart.data.datasets[0].backgroundColor = palette.bar;
                    omsetChart.data.datasets[0].hoverBackgroundColor = palette.barHover;
                    omsetChart.options.scales.x.ticks.color = palette.tick;
                    omsetChart.options.scales.x.border.color = palette.grid;
                    omsetChart.options.scales.y.ticks.color = palette.tick;
                    omsetChart.options.scales.y.grid.color = palette.grid;
                    omsetChart.options.plugins.tooltip.backgroundColor = palette.tooltipBg;
                    omsetChart.options.plugins.tooltip.borderColor = palette.tooltipBorder;
                    omsetChart.update();
                });

                downloadPdfBtn.addEventListener('click', async () => {
                    clearFeedback();

                    const url = new URL(exportEndpoint, window.location.origin);

                    if (activePdfPreset === 'custom') {
                        const startDate = pdfStartInput.value;
                        const endDate = pdfEndInput.value;

                        if (!startDate || !endDate) {
                            showFeedback('Silakan pilih tanggal mulai dan tanggal akhir terlebih dahulu.');
                            return;
                        }

                        if (endDate < startDate) {
                            showFeedback('Tanggal akhir harus sama atau setelah tanggal mulai.');
                            return;
                        }

                        url.searchParams.set('start_date', startDate);
                        url.searchParams.set('end_date', endDate);
                    } else {
                        url.searchParams.set('range', activePdfPreset);
                    }

                    if (!window.jspdf || !window.jspdf.jsPDF || typeof window.Chart === 'undefined') {
                        showFeedback('Pustaka pembuat PDF belum termuat. Periksa koneksi internet Anda lalu muat ulang halaman.');
                        return;
                    }

                    downloadPdfBtn.disabled = true;
                    pdfBtnLabel.textContent = 'Menyiapkan...';

                    try {
                        const response = await fetch(url.toString(), {
                            headers: { Accept: 'application/json' },
                        });

                        const payload = await response.json();

                        if (!response.ok) {
                            const firstError = payload?.errors
                                ? Object.values(payload.errors)[0]?.[0]
                                : null;
                            showFeedback(firstError || 'Gagal mengambil data laporan dari server.');
                            return;
                        }

                        const filteredEntries = payload.entries || [];
                        if (filteredEntries.length === 0) {
                            const emptyMsg = activePdfPreset === 'all'
                                ? 'Belum ada data omset yang tersimpan di database.'
                                : `Tidak ada data omset pada ${presetLabels[activePdfPreset] || 'rentang tanggal tersebut'}.`;
                            showFeedback(emptyMsg);
                            return;
                        }

                        const resolvedStart = payload.start_date;
                        const resolvedEnd = payload.end_date;
                        const summary = payload.summary;
                        const dateRangeText = resolvedStart === resolvedEnd
                            ? formatLongDate(resolvedStart)
                            : `${formatLongDate(resolvedStart)} s/d ${formatLongDate(resolvedEnd)}`;

                        const { jsPDF } = window.jspdf;
                        const doc = new jsPDF('p', 'mm', 'a4');
                        const pageWidth = doc.internal.pageSize.getWidth();

                        doc.setFillColor(15, 118, 110);
                        doc.rect(0, 0, pageWidth, 34, 'F');
                        doc.setTextColor(255, 255, 255);
                        doc.setFontSize(18);
                        doc.setFont('helvetica', 'bold');
                        doc.text('Laporan Omset Harian', 14, 17);
                        doc.setFontSize(10);
                        doc.setFont('helvetica', 'normal');
                        doc.text(`Tracker Omset  |  Dicetak oleh: ${appUserName}`, 14, 25);

                        doc.setTextColor(87, 83, 78);
                        doc.setFontSize(9.5);
                        doc.text(`Periode: ${dateRangeText}`, 14, 44);
                        doc.text(`Dicetak: ${new Date().toLocaleString('id-ID')}`, pageWidth - 14, 44, { align: 'right' });

                        doc.setDrawColor(228, 224, 216);
                        doc.setFillColor(250, 249, 246);
                        doc.roundedRect(14, 50, pageWidth - 28, 22, 2.5, 2.5, 'FD');

                        doc.setTextColor(133, 128, 121);
                        doc.setFontSize(8);
                        doc.setFont('helvetica', 'bold');
                        doc.text('TOTAL OMSET', 20, 58);
                        doc.text('RATA-RATA HARIAN', 82, 58);
                        doc.text('HARI TERCATAT', 144, 58);

                        doc.setTextColor(24, 24, 27);
                        doc.setFontSize(11);
                        doc.text(formatRupiah(summary.total), 20, 66);
                        doc.text(formatRupiah(Math.round(summary.average)), 82, 66);
                        doc.text(`${summary.count} hari`, 144, 66);

                        const tempCanvas = document.createElement('canvas');
                        tempCanvas.width = 960;
                        tempCanvas.height = 340;
                        const pdfChart = new Chart(tempCanvas.getContext('2d'), {
                            type: 'bar',
                            data: {
                                labels: filteredEntries.map((entry) =>
                                    new Date(entry.date + 'T00:00:00').toLocaleDateString('id-ID', {
                                        day: '2-digit',
                                        month: 'short',
                                    })
                                ),
                                datasets: [{
                                    label: 'Omset',
                                    data: filteredEntries.map((entry) => entry.omset),
                                    backgroundColor: '#0f766e',
                                    borderRadius: 4,
                                    maxBarThickness: 38,
                                }],
                            },
                            options: {
                                responsive: false,
                                animation: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { grid: { display: false }, ticks: { color: '#57534e', font: { size: 14 } } },
                                    y: {
                                        beginAtZero: true,
                                        grid: { color: '#e4e0d8' },
                                        ticks: { color: '#57534e', font: { size: 14 }, callback: formatCompactAxis },
                                    },
                                },
                            },
                        });

                        const imgData = tempCanvas.toDataURL('image/png');
                        pdfChart.destroy();

                        const imgWidth = pageWidth - 28;
                        const imgHeight = imgWidth * (tempCanvas.height / tempCanvas.width);
                        doc.addImage(imgData, 'PNG', 14, 79, imgWidth, imgHeight);

                        const tableBody = filteredEntries.map((entry) => [
                            new Date(entry.date + 'T00:00:00').toLocaleDateString('id-ID', {
                                day: '2-digit',
                                month: 'long',
                                year: 'numeric',
                            }),
                            formatRupiah(entry.omset),
                        ]);

                        doc.autoTable({
                            startY: 79 + imgHeight + 8,
                            head: [['Tanggal', 'Nominal Omset']],
                            body: tableBody,
                            foot: [['TOTAL', formatRupiah(summary.total)]],
                            theme: 'grid',
                            headStyles: { fillColor: [15, 118, 110], textColor: 255, fontStyle: 'bold', halign: 'left' },
                            footStyles: { fillColor: [244, 242, 237], textColor: [24, 24, 27], fontStyle: 'bold' },
                            columnStyles: { 0: { halign: 'left' }, 1: { halign: 'right' } },
                            styles: { fontSize: 9.5, cellPadding: 3.5, lineColor: [228, 224, 216] },
                            margin: { left: 14, right: 14 },
                            didDrawPage: () => {
                                doc.setFontSize(8);
                                doc.setTextColor(133, 128, 121);
                                doc.text(
                                    'Dibuat otomatis oleh Tracker Omset',
                                    14,
                                    doc.internal.pageSize.getHeight() - 10
                                );
                            },
                        });

                        const fileSuffix = activePdfPreset === 'all'
                            ? 'semua-data'
                            : (activePdfPreset === 'custom'
                                ? `${resolvedStart}_sd_${resolvedEnd}`
                                : `${activePdfPreset}-hari-terakhir`);

                        doc.save(`Laporan-Omset_${fileSuffix}.pdf`);
                        showFeedback(`Laporan PDF (${summary.count} hari tercatat) berhasil diunduh.`, 'success');
                    } catch {
                        showFeedback('Terjadi kesalahan saat membuat laporan PDF. Silakan coba lagi.');
                    } finally {
                        downloadPdfBtn.disabled = false;
                        pdfBtnLabel.textContent = 'Unduh PDF';
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
