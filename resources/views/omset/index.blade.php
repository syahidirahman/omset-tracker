<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Tracker Omset Harian') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Form Input -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('omset.store') }}" class="flex flex-col md:flex-row gap-4 items-end">
                    @csrf
                    <input type="hidden" name="range" value="{{ $range }}">
                    <div class="flex-1 w-full">
                        <label class="block font-medium text-sm text-gray-700 dark:text-gray-300">Tanggal</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    </div>
                    <div class="flex-1 w-full">
                        <label class="block font-medium text-sm text-gray-700 dark:text-gray-300">Omset (Rp)</label>
                        <input type="number" name="omset" placeholder="cth: 1500000" min="0" required class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                    </div>
                    <div class="w-full md:w-auto">
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700 dark:hover:bg-white focus:bg-gray-700 dark:focus:bg-white active:bg-gray-900 dark:active:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150 w-full justify-center">
                            Simpan
                        </button>
                    </div>
                </form>
                @if(session('success'))
                    <div class="mt-4 p-4 bg-green-100 text-green-700 rounded-md">
                        {{ session('success') }}
                    </div>
                @endif
            </div>

            <!-- Chart -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                    <form method="GET" action="{{ route('omset.index') }}" class="flex items-center gap-2">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Tampilkan:</label>
                        <select name="range" onchange="this.form.submit()" class="border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">
                            @foreach(['7'=>'7 hari terakhir','30'=>'30 hari terakhir','90'=>'90 hari terakhir','all'=>'Semua data'] as $v => $lbl)
                                <option value="{{ $v }}" @selected($range == $v)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </form>
                    <button id="downloadBtn" type="button" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        ⬇️ Download PDF
                    </button>
                </div>
                <div class="relative h-96 w-full">
                    <canvas id="myChart"></canvas>
                </div>
                <div class="mt-4 text-sm text-gray-600 dark:text-gray-400" id="stat"></div>
            </div>

            <!-- Riwayat -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Riwayat Data</h3>
                <div class="overflow-y-auto max-h-64 space-y-2">
                    @if($entries->isEmpty())
                        <p class="text-gray-500 dark:text-gray-400 text-center py-4">Belum ada data pada periode ini.</p>
                    @else
                        @foreach($entries->sortByDesc('date') as $e)
                            <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                <span class="text-gray-600 dark:text-gray-300">{{ $e->date->locale('id')->isoFormat('DD MMM YYYY') }}</span>
                                <span class="font-bold text-gray-900 dark:text-white">Rp {{ number_format($e->omset, 0, ',', '.') }}</span>
                                <form method="POST" action="{{ route('omset.destroy', $e) }}" onsubmit="return confirm('Hapus data ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300 text-sm font-semibold">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

        </div>
    </div>

    <!-- Scripts untuk Chart & PDF -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    
    <script>
        const entries = @json($entries->map(fn($e) => ['date' => $e->date->format('Y-m-d'), 'omset' => (float) $e->omset])->values());
        const rupiah = n => 'Rp ' + n.toLocaleString('id-ID');
        const chartEl = document.getElementById('myChart');
        const statEl = document.getElementById('stat');
        const isDark = document.documentElement.classList.contains('dark');

        const labels = entries.map(e => new Date(e.date + 'T00:00:00').toLocaleDateString('id-ID', { day:'2-digit', month:'short' }));
        const values = entries.map(e => e.omset);
        const total = values.reduce((a,b) => a+b, 0);
        const avg = values.length ? total / values.length : 0;

        statEl.innerHTML = values.length
            ? `Total: <b>${rupiah(total)}</b> &nbsp;|&nbsp; Rata-rata: <b>${rupiah(Math.round(avg))}</b> &nbsp;|&nbsp; ${values.length} hari`
            : 'Belum ada data.';

        // Warna Chart menyesuaikan Dark Mode
        const textColor = isDark ? '#9ca3af' : '#4b5563';
        const gridColor = isDark ? '#374151' : '#e5e7eb';

        const chart = new Chart(chartEl.getContext('2d'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Omset', data: values,
                    backgroundColor: 'rgba(99,102,241,.8)',
                    borderColor: 'rgba(99,102,241,1)',
                    borderWidth: 1, borderRadius: 4, maxBarThickness: 42
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { 
                    legend: { display: false },
                    tooltip: { callbacks: { label: c => rupiah(c.parsed.y) } } 
                },
                scales: { 
                    x: { ticks: { color: textColor }, grid: { display: false } },
                    y: { 
                        beginAtZero: true, 
                        ticks: { 
                            color: textColor,
                            callback: v => v >= 1e9 ? (v/1e9)+'M' : v >= 1e6 ? (v/1e6)+'jt' : v >= 1e3 ? (v/1e3)+'rb' : v
                        },
                        grid: { color: gridColor }
                    }
                }
            }
        });

        document.getElementById('downloadBtn').onclick = () => {
            if (!entries.length) { alert('Tidak ada data untuk diunduh.'); return; }
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('p', 'mm', 'a4');

            doc.setFontSize(16);
            doc.text('Laporan Omset Harian', 14, 18);
            doc.setFontSize(10); doc.setTextColor(110);
            doc.text('Dibuat: ' + new Date().toLocaleString('id-ID'), 14, 25);
            doc.setTextColor(0);

            const imgData = chart.toBase64Image();
            const imgW = 182;
            const imgH = imgW * (chart.canvas.height / chart.canvas.width);
            doc.addImage(imgData, 'PNG', 14, 32, imgW, imgH);

            const body = entries.map(e => [
                new Date(e.date + 'T00:00:00').toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' }),
                rupiah(e.omset)
            ]);

            doc.autoTable({
                startY: 32 + imgH + 8,
                head: [['Tanggal', 'Omset']],
                body,
                foot: [['TOTAL', rupiah(total)]],
                theme: 'striped',
                headStyles: { fillColor: [99,102,241] },
                footStyles: { fillColor: [235,235,250], textColor: [30,30,60], fontStyle: 'bold' },
                columnStyles: { 1: { halign: 'right' } },
                styles: { fontSize: 9, cellPadding: 2.5 },
                margin: { left: 14, right: 14 }
            });

            doc.save('laporan-omset-' + new Date().toISOString().slice(0,10) + '.pdf');
        };
    </script>
</x-app-layout>