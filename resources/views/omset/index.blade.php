<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Tracker Omset</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<style>
  * { box-sizing: border-box; }
  body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
         background: #f4f6fb; margin: 0; padding: 24px; color: #1f2937; }
  .container { max-width: 900px; margin: 0 auto; }
  h1 { font-size: 22px; margin: 0 0 16px; }
  .card { background: #fff; border-radius: 12px; padding: 20px;
          box-shadow: 0 2px 8px rgba(0,0,0,.06); margin-bottom: 16px; }
  .row { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; }
  .field { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 140px; }
  label { font-size: 13px; font-weight: 600; color: #4b5563; }
  input, select { padding: 9px 12px; border: 1px solid #d1d5db;
                  border-radius: 8px; font-size: 14px; width: 100%; outline: none; }
  input:focus, select:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.15); }
  button { padding: 9px 16px; border: none; border-radius: 8px;
           font-size: 14px; font-weight: 600; cursor: pointer; }
  .btn-primary { background: #6366f1; color: #fff; }
  .btn-primary:hover { background: #4f46e5; }
  .btn-secondary { background: #eef2ff; color: #4338ca; }
  .btn-danger { background: #fee2e2; color: #b91c1c; padding: 4px 10px; font-size: 12px; }
  .toolbar { display: flex; justify-content: space-between; align-items: center;
             gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
  .chart-wrap { position: relative; height: 340px; }
  .list { max-height: 280px; overflow-y: auto; margin-top: 12px; }
  .item { display: flex; justify-content: space-between; align-items: center;
          padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 14px; gap: 8px; }
  .item:last-child { border-bottom: none; }
  .item .date { color: #6b7280; flex: 1; }
  .item .amount { font-weight: 600; }
  .empty { color: #9ca3af; font-size: 14px; text-align: center; padding: 20px; }
  .stat { font-size: 13px; color: #6b7280; margin-top: 8px; }
  .stat b { color: #111827; }
  .alert { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
  .alert-success { background: #d1fae5; color: #065f46; }
</style>
</head>
<body>
   <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
       <h1 style="margin: 0;">📊 Tracker Omset Harian</h1>
       <div style="display: flex; align-items: center; gap: 16px;">
           <a href="{{ route('profile.edit') }}" style="font-size: 14px; color: #4b5563; text-decoration: none; font-weight: 600;">⚙️ Profil & Password</a>
           <span style="font-size: 14px; color: #4b5563;">Halo, <b>{{ Auth::user()->name }}</b></span>
           <form method="POST" action="{{ route('logout') }}">
               @csrf
               <button type="submit" class="btn-danger" style="padding: 6px 12px; font-size: 13px;">Logout</button>
           </form>
       </div>
   </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  <div class="card">
    <form method="POST" action="{{ route('omset.store') }}" class="row">
      @csrf
      <input type="hidden" name="range" value="{{ $range }}">
      <div class="field">
        <label>Tanggal</label>
        <input type="date" name="date" value="{{ date('Y-m-d') }}" required>
      </div>
      <div class="field">
        <label>Omset (Rp)</label>
        <input type="number" name="omset" placeholder="cth: 1500000" min="0" required>
      </div>
      <div class="field" style="flex:0">
        <label>&nbsp;</label>
        <button type="submit" class="btn-primary">Simpan</button>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="toolbar">
      <form method="GET" action="{{ route('omset.index') }}" class="row" style="gap:8px; align-items:center">
        <label>Tampilkan:</label>
        <select name="range" onchange="this.form.submit()" style="width:auto">
          @foreach(['7'=>'7 hari terakhir','30'=>'30 hari terakhir','90'=>'90 hari terakhir','all'=>'Semua data'] as $v => $lbl)
            <option value="{{ $v }}" @selected($range == $v)>{{ $lbl }}</option>
          @endforeach
        </select>
      </form>
      <button class="btn-secondary" id="downloadBtn" type="button">⬇️ Download PDF</button>
    </div>
    <div class="chart-wrap"><canvas id="myChart"></canvas></div>
    <div class="stat" id="stat"></div>
  </div>

  <div class="card">
    <label>Riwayat Data</label>
    <div class="list">
      @if($entries->isEmpty())
        <div class="empty">Belum ada data pada periode ini.</div>
      @else
        @foreach($entries->sortByDesc('date') as $e)
          <div class="item">
            <span class="date">{{ $e->date->locale('id')->isoFormat('DD MMM YYYY') }}</span>
            <span class="amount">Rp {{ number_format($e->omset, 0, ',', '.') }}</span>
            <form method="POST" action="{{ route('omset.destroy', $e) }}"
                  onsubmit="return confirm('Hapus data ini?')">
              @csrf @method('DELETE')
              <button type="submit" class="btn-danger">Hapus</button>
            </form>
          </div>
        @endforeach
      @endif
    </div>
  </div>
</div>
w
  <!-- Card Tambah Akun -->
  <div class="card">
    <label style="font-size: 16px; margin-bottom: 10px; display: block;">➕ Tambah Akun Baru</label>
    <form method="POST" action="{{ route('users.store') }}" class="row">
      @csrf
      <div class="field">
        <label>Nama</label>
        <input type="text" name="name" placeholder="Nama Lengkap" required>
      </div>
      <div class="field">
        <label>Email</label>
        <input type="email" name="email" placeholder="email@example.com" required>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" placeholder="Minimal 8 karakter" required>
      </div>
      <div class="field" style="flex:0">
        <label>&nbsp;</label>
        <button type="submit" class="btn-primary">Simpan Akun</button>
      </div>
    </form>
    @if ($errors->any())
        <div style="color: red; font-size: 13px; margin-top: 10px;">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
  </div>

<script>
const entries = @json($entries->map(fn($e) => [
  'date'  => $e->date->format('Y-m-d'),
  'omset' => (float) $e->omset,
])->values());

const rupiah = n => 'Rp ' + n.toLocaleString('id-ID');
const chartEl = document.getElementById('myChart');
const statEl = document.getElementById('stat');

const labels = entries.map(e =>
  new Date(e.date + 'T00:00:00').toLocaleDateString('id-ID', { day:'2-digit', month:'short' })
);
const values = entries.map(e => e.omset);
const total = values.reduce((a,b) => a+b, 0);
const avg = values.length ? total / values.length : 0;

statEl.innerHTML = values.length
  ? `Total: <b>${rupiah(total)}</b> &nbsp;|&nbsp; Rata-rata: <b>${rupiah(Math.round(avg))}</b> &nbsp;|&nbsp; ${values.length} hari`
  : 'Belum ada data.';

const chart = new Chart(chartEl.getContext('2d'), {
  type: 'bar',
  data: {
    labels,
    datasets: [{
      label: 'Omset', data: values,
      backgroundColor: 'rgba(99,102,241,.75)',
      borderColor: 'rgba(99,102,241,1)',
      borderWidth: 1, borderRadius: 4, maxBarThickness: 42
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false },
               tooltip: { callbacks: { label: c => rupiah(c.parsed.y) } } },
    scales: { y: { beginAtZero: true, ticks: {
      callback: v => v >= 1e9 ? (v/1e9)+'M' : v >= 1e6 ? (v/1e6)+'jt' : v >= 1e3 ? (v/1e3)+'rb' : v
    }}}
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
</body>
</html>