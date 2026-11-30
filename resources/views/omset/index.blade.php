<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Tracker Omset - Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<style>
  :root {
    --bg-color: #f8fafc;
    --text-main: #0f172a;
    --text-muted: #64748b;
    --card-bg: #ffffff;
    --border-color: #e2e8f0;
    --primary: #4f46e5;
    --primary-hover: #4338ca;
    --danger: #ef4444;
    --danger-bg: #fef2f2;
    --success-bg: #f0fdf4;
    --success-text: #166534;
    --input-bg: #ffffff;
  }

  @media (prefers-color-scheme: dark) {
    :root {
      --bg-color: #0f172a;
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
      --card-bg: #1e293b;
      --border-color: #334155;
      --primary: #6366f1;
      --primary-hover: #818cf8;
      --danger: #f87171;
      --danger-bg: #451a1a;
      --success-bg: #064e3b;
      --success-text: #6ee7b7;
      --input-bg: #0f172a;
    }
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background: var(--bg-color); color: var(--text-main); line-height: 1.5; transition: background 0.3s, color 0.3s; }
  
  .container { max-width: 1100px; margin: 0 auto; padding: 24px 20px; }
  
  /* Header */
  .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; padding-bottom: 16px; border-bottom: 1px solid var(--border-color); }
  .header h1 { font-size: 24px; font-weight: 700; letter-spacing: -0.5px; }
  .header-right { display: flex; align-items: center; gap: 20px; font-size: 14px; }
  .header-right a { color: var(--text-muted); text-decoration: none; font-weight: 500; transition: color 0.2s; }
  .header-right a:hover { color: var(--primary); }
  .user-info { color: var(--text-muted); }
  .user-info b { color: var(--text-main); }
  
  /* Buttons */
  .btn { display: inline-flex; justify-content: center; align-items: center; padding: 10px 16px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; border: none; transition: all 0.2s; }
  .btn-primary { background: var(--primary); color: #ffffff; }
  .btn-primary:hover { background: var(--primary-hover); }
  .btn-danger { background: var(--danger-bg); color: var(--danger); }
  .btn-danger:hover { background: var(--danger); color: #fff; }
  .btn-outline { background: transparent; border: 1px solid var(--border-color); color: var(--text-main); }
  .btn-outline:hover { background: var(--bg-color); }

  /* Cards & Layout */
  .card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .mb-6 { margin-bottom: 24px; }
  .grid-2 { display: grid; grid-template-columns: 1fr; gap: 24px; }
  @media (min-width: 768px) { .grid-2 { grid-template-columns: 1fr 1fr; } }

  /* Forms */
  .form-row { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end; }
  .form-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 200px; }
  .form-group label { font-size: 13px; font-weight: 600; color: var(--text-muted); }
  input, select { width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; background: var(--input-bg); color: var(--text-main); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
  input:focus, select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(99,102,241,0.15); }

  /* Chart Area */
  .toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 20px; }
  .chart-wrap { position: relative; height: 320px; width: 100%; }
  .stat-text { margin-top: 16px; font-size: 14px; color: var(--text-muted); }
  .stat-text b { color: var(--text-main); }

  /* History List */
  .list { display: flex; flex-direction: column; gap: 8px; max-height: 300px; overflow-y: auto; padding-right: 4px; }
  .list-item { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; background: var(--bg-color); border-radius: 8px; font-size: 14px; }
  .list-date { color: var(--text-muted); font-weight: 500; }
  .list-amount { font-weight: 700; color: var(--text-main); }
  .empty-state { text-align: center; padding: 32px; color: var(--text-muted); font-size: 14px; }

  /* Alerts */
  .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
  .alert-success { background: var(--success-bg); color: var(--success-text); }
</style>
</head>
<body>

<div class="container">
  <!-- Header -->
  <div class="header">
    <h1>📊 Tracker Omset</h1>
    <div class="header-right">
      <a href="{{ route('profile.edit') }}">⚙️ Profil</a>
      <span class="user-info">Halo, <b>{{ Auth::user()->name }}</b></span>
      <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
        @csrf
        <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 13px;">Logout</button>
      </form>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  <!-- Form Input -->
  <div class="card mb-6">
    <form method="POST" action="{{ route('omset.store') }}" class="form-row">
      @csrf
      <input type="hidden" name="range" value="{{ $range }}">
      <div class="form-group">
        <label>Tanggal</label>
        <input type="date" name="date" value="{{ date('Y-m-d') }}" required>
      </div>
      <div class="form-group">
        <label>Omset (Rp)</label>
        <input type="number" name="omset" placeholder="cth: 1500000" min="0" required>
      </div>
      <div class="form-group" style="flex: 0; min-width: 120px;">
        <button type="submit" class="btn btn-primary" style="width: 100%;">Simpan Data</button>
      </div>
    </form>
  </div>

  <!-- Chart Area -->
  <div class="card mb-6">
    <div class="toolbar">
      <form method="GET" action="{{ route('omset.index') }}" style="display: flex; align-items: center; gap: 8px;">
        <label style="font-size: 14px; font-weight: 600; color: var(--text-muted);">Periode:</label>
        <select name="range" onchange="this.form.submit()" style="width: auto; padding: 8px 12px;">
          @foreach(['7'=>'7 Hari Terakhir','30'=>'30 Hari Terakhir','90'=>'90 Hari Terakhir','all'=>'Semua Data'] as $v => $lbl)
            <option value="{{ $v }}" @selected($range == $v)>{{ $lbl }}</option>
          @endforeach
        </select>
      </form>
      <button class="btn btn-outline" id="downloadBtn" type="button">⬇️ Download PDF</button>
    </div>
    <div class="chart-wrap"><canvas id="myChart"></canvas></div>
    <div class="stat-text" id="stat"></div>
  </div>

  <!-- Bottom Grid (History & Add Account) -->
  <div class="grid-2">
    <!-- Riwayat Data -->
    <div class="card">
      <h3 style="font-size: 16px; font-weight: 600; margin-bottom: 16px;">Riwayat Data</h3>
      <div class="list">
        @if($entries->isEmpty())
          <div class="empty-state">Belum ada data pada periode ini.</div>
        @else
          @foreach($entries->sortByDesc('date') as $e)
            <div class="list-item">
              <span class="list-date">{{ $e->date->locale('id')->isoFormat('DD MMM YYYY') }}</span>
              <span class="list-amount">Rp {{ number_format($e->omset, 0, ',', '.') }}</span>
              <form method="POST" action="{{ route('omset.destroy', $e) }}" onsubmit="return confirm('Hapus data ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger" style="padding: 4px 8px; font-size: 12px;">Hapus</button>
              </form>
            </div>
          @endforeach
        @endif
      </div>
    </div>

    <!-- Tambah Akun Baru -->
    <div class="card">
      <h3 style="font-size: 16px; font-weight: 600; margin-bottom: 16px;">➕ Tambah Akun Baru</h3>
      <form method="POST" action="{{ route('users.store') }}" class="form-row">
        @csrf
        <div class="form-group" style="width: 100%;">
          <label>Nama</label>
          <input type="text" name="name" placeholder="Nama Lengkap" required>
        </div>
        <div class="form-group" style="width: 100%;">
          <label>Email</label>
          <input type="email" name="email" placeholder="email@example.com" required>
        </div>
        <div class="form-group" style="width: 100%;">
          <label>Password</label>
          <input type="password" name="password" placeholder="Minimal 8 karakter" required>
        </div>
        <div class="form-group" style="width: 100%;">
          <button type="submit" class="btn btn-primary" style="width: 100%;">Daftarkan Akun</button>
        </div>
      </form>
      @if ($errors->any())
          <div style="color: var(--danger); font-size: 13px; margin-top: 12px;">
              @foreach ($errors->all() as $error)
                  <div>• {{ $error }}</div>
              @endforeach
          </div>
      @endif
    </div>
  </div>

</div> <!-- End Container -->

<script>
  const entries = @json($entries->map(fn($e) => ['date' => $e->date->format('Y-m-d'), 'omset' => (float) $e->omset])->values());
  const rupiah = n => 'Rp ' + n.toLocaleString('id-ID');
  const chartEl = document.getElementById('myChart');
  const statEl = document.getElementById('stat');
  
  // Deteksi Dark Mode untuk Chart
  const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
  const textColor = isDark ? '#94a3b8' : '#64748b';
  const gridColor = isDark ? '#334155' : '#e2e8f0';

  const labels = entries.map(e => new Date(e.date + 'T00:00:00').toLocaleDateString('id-ID', { day:'2-digit', month:'short' }));
  const values = entries.map(e => e.omset);
  const total = values.reduce((a,b) => a+b, 0);
  const avg = values.length ? total / values.length : 0;

  statEl.innerHTML = values.length
    ? `Total Pendapatan: <b>${rupiah(total)}</b> &nbsp;|&nbsp; Rata-rata Harian: <b>${rupiah(Math.round(avg))}</b> &nbsp;|&nbsp; Dari ${values.length} hari kerja`
    : 'Belum ada data untuk ditampilkan.';

  const chart = new Chart(chartEl.getContext('2d'), {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Omset', data: values,
        backgroundColor: isDark ? '#6366f1' : '#4f46e5',
        borderRadius: 6, maxBarThickness: 40
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { 
        legend: { display: false },
        tooltip: { 
          backgroundColor: isDark ? '#1e293b' : '#ffffff',
          titleColor: isDark ? '#f8fafc' : '#0f172a',
          bodyColor: isDark ? '#f8fafc' : '#0f172a',
          borderColor: gridColor, borderWidth: 1,
          callbacks: { label: c => rupiah(c.parsed.y) } 
        } 
      },
      scales: { 
        x: { ticks: { color: textColor }, grid: { display: false } },
        y: { 
          beginAtZero: true, 
          ticks: { 
            color: textColor,
            callback: v => v >= 1e9 ? (v/1e9)+'M' : v >= 1e6 ? (v/1e6)+'jt' : v >= 1e3 ? (v/1e3)+'rb' : v
          },
          grid: { color: gridColor, drawBorder: false }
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
      headStyles: { fillColor: [79, 70, 229] },
      footStyles: { fillColor: [241, 245, 249], textColor: [15, 23, 42], fontStyle: 'bold' },
      columnStyles: { 1: { halign: 'right' } },
      styles: { fontSize: 9, cellPadding: 3 },
      margin: { left: 14, right: 14 }
    });

    doc.save('laporan-omset-' + new Date().toISOString().slice(0,10) + '.pdf');
  };
</script>
</body>
</html>