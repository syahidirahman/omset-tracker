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
    --bg-color: #f8fafc; --text-main: #0f172a; --text-muted: #64748b;
    --card-bg: #ffffff; --border-color: #e2e8f0; --primary: #4f46e5;
    --primary-hover: #4338ca; --danger: #ef4444; --danger-bg: #fef2f2;
    --success-bg: #f0fdf4; --success-text: #166534; --input-bg: #ffffff;
  }
  @media (prefers-color-scheme: dark) {
    :root {
      --bg-color: #0f172a; --text-main: #f8fafc; --text-muted: #94a3b8;
      --card-bg: #1e293b; --border-color: #334155; --primary: #6366f1;
      --primary-hover: #818cf8; --danger: #f87171; --danger-bg: #451a1a;
      --success-bg: #064e3b; --success-text: #6ee7b7; --input-bg: #0f172a;
    }
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background: var(--bg-color); color: var(--text-main); line-height: 1.5; transition: background 0.3s, color 0.3s; }
  .container { max-width: 1100px; margin: 0 auto; padding: 24px 20px; }
  
  .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; padding-bottom: 16px; border-bottom: 1px solid var(--border-color); }
  .header h1 { font-size: 24px; font-weight: 700; letter-spacing: -0.5px; }
  .header-right { display: flex; align-items: center; gap: 20px; font-size: 14px; }
  .header-right a { color: var(--text-muted); text-decoration: none; font-weight: 500; transition: color 0.2s; }
  .header-right a:hover { color: var(--primary); }
  .user-info { color: var(--text-muted); }
  .user-info b { color: var(--text-main); }
  
  .btn { display: inline-flex; justify-content: center; align-items: center; padding: 10px 16px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; border: none; transition: all 0.2s; }
  .btn-primary { background: var(--primary); color: #ffffff; }
  .btn-primary:hover { background: var(--primary-hover); }
  .btn-danger { background: var(--danger-bg); color: var(--danger); padding: 6px 10px; font-size: 12px; }
  .btn-danger:hover { background: var(--danger); color: #fff; }
  .btn-outline { background: transparent; border: 1px solid var(--border-color); color: var(--text-main); }
  .btn-outline:hover { background: var(--bg-color); }
  .btn-sm { padding: 6px 12px; font-size: 12px; }

  .card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
  .mb-6 { margin-bottom: 24px; }
  .grid-3 { display: grid; grid-template-columns: 1fr; gap: 24px; }
  @media (min-width: 900px) { .grid-3 { grid-template-columns: 1fr 1fr 1fr; } }

  .form-row { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end; }
  .form-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 200px; }
  .form-group label { font-size: 13px; font-weight: 600; color: var(--text-muted); }
  input, select { width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; background: var(--input-bg); color: var(--text-main); outline: none; transition: border-color 0.2s; }
  input:focus, select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(99,102,241,0.15); }

  .toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 20px; }
  .toolbar-group { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
  .chart-wrap { position: relative; height: 320px; width: 100%; }
  .stat-text { margin-top: 16px; font-size: 14px; color: var(--text-muted); }
  .stat-text b { color: var(--text-main); }

  .list { display: flex; flex-direction: column; gap: 8px; max-height: 300px; overflow-y: auto; padding-right: 4px; transition: all 0.3s; }
  .list.collapsed { display: none; } /* Class untuk menyembunyikan riwayat */
  .list-item { display: flex; justify-content: space-between; align-items: center; padding: 12px; background: var(--bg-color); border-radius: 8px; font-size: 14px; gap: 8px; }
  .list-date { color: var(--text-muted); font-weight: 500; flex: 1; }
  .list-amount { font-weight: 700; color: var(--text-main); }
  
  .user-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; background: var(--bg-color); border-radius: 8px; font-size: 13px; border: 1px solid var(--border-color); margin-bottom: 8px; }
  .user-item .u-info { display: flex; flex-direction: column; }
  .user-item .u-name { font-weight: 600; color: var(--text-main); }
  .user-item .u-email { color: var(--text-muted); font-size: 12px; }

  .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 24px; font-size: 14px; font-weight: 500; }
  .alert-success { background: var(--success-bg); color: var(--success-text); }
  .alert-error { background: var(--danger-bg); color: var(--danger); }
  
  .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
  .card-header h3 { font-size: 16px; font-weight: 600; margin: 0; }
</style>
</head>
<body>

<div class="container">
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
  @if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
  @endif

  <!-- Form Input Omset -->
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

  <!-- Area Grafik & Ekspor -->
  <div class="card mb-6">
    <div class="toolbar">
      <!-- Filter Tampilan Grafik -->
      <form method="GET" action="{{ route('omset.index') }}" class="toolbar-group">
        <label style="font-size: 14px; font-weight: 600; color: var(--text-muted);">Tampilan Grafik:</label>
        <select name="range" onchange="this.form.submit()" style="width: auto; padding: 8px 12px;">
          @foreach(['7'=>'7 Hari Terakhir','30'=>'30 Hari Terakhir','90'=>'90 Hari Terakhir','all'=>'Semua Data'] as $v => $lbl)
            <option value="{{ $v }}" @selected($range == $v)>{{ $lbl }}</option>
          @endforeach
        </select>
      </form>

      <!-- Filter Tanggal untuk PDF -->
      <div class="toolbar-group" style="background: var(--bg-color); padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border-color);">
        <span style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Ekspor PDF:</span>
        <input type="date" id="pdfStartDate" style="width: auto; padding: 6px 10px; font-size: 13px;" title="Dari Tanggal">
        <span style="color: var(--text-muted);">-</span>
        <input type="date" id="pdfEndDate" style="width: auto; padding: 6px 10px; font-size: 13px;" title="Sampai Tanggal">
        <button class="btn btn-outline btn-sm" id="downloadBtn" type="button">⬇️ Download</button>
      </div>
    </div>
    <div class="chart-wrap"><canvas id="myChart"></canvas></div>
    <div class="stat-text" id="stat"></div>
  </div>

  <!-- Grid 3 Kolom -->
  <div class="grid-3">
    <!-- Riwayat Data (Dengan Fitur Hide/Show) -->
    <div class="card">
      <div class="card-header">
        <h3>Riwayat Omset</h3>
        <button type="button" id="toggleHistoryBtn" class="btn btn-outline btn-sm">Sembunyikan</button>
      </div>
      <div class="list" id="historyList">
        @if($entries->isEmpty())
          <div style="text-align: center; color: var(--text-muted); font-size: 14px; padding: 20px;">Belum ada data.</div>
        @else
          @foreach($entries->sortByDesc('date') as $e)
            <div class="list-item">
              <span class="list-date">{{ $e->date->locale('id')->isoFormat('DD MMM YY') }}</span>
              <span class="list-amount">Rp {{ number_format($e->omset, 0, ',', '.') }}</span>
              <form method="POST" action="{{ route('omset.destroy', $e) }}" onsubmit="return confirm('Hapus data ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger">Hapus</button>
              </form>
            </div>
          @endforeach
        @endif
      </div>
    </div>

    <!-- Tambah Akun Baru -->
    <div class="card">
      <div class="card-header"><h3>➕ Tambah Akun</h3></div>
      <form method="POST" action="{{ route('users.store') }}">
        @csrf
        <div class="form-group mb-4">
          <label>Nama</label>
          <input type="text" name="name" placeholder="Nama Lengkap" required style="margin-bottom: 8px;">
        </div>
        <div class="form-group mb-4">
          <label>Email</label>
          <input type="email" name="email" placeholder="email@example.com" required style="margin-bottom: 8px;">
        </div>
        <div class="form-group mb-4">
          <label>Password</label>
          <input type="password" name="password" placeholder="Minimal 8 karakter" required style="margin-bottom: 8px;">
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%;">Daftarkan Akun</button>
      </form>
      @if ($errors->any())
          <div style="color: var(--danger); font-size: 13px; margin-top: 12px;">
              @foreach ($errors->all() as $error)
                  <div>• {{ $error }}</div>
              @endforeach
          </div>
      @endif
    </div>

    <!-- Daftar Akun Terdaftar -->
    <div class="card">
      <div class="card-header"><h3>👥 Akun Terdaftar</h3></div>
      <div class="list" style="max-height: 350px;">
        @foreach($users as $u)
          <div class="user-item">
            <div class="u-info">
              <span class="u-name">{{ $u->name }} @if($u->id === Auth::id()) (Anda) @endif</span>
              <span class="u-email">{{ $u->email }}</span>
            </div>
            @if($u->id !== Auth::id())
              <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Hapus akun ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger">Hapus</button>
              </form>
            @endif
          </div>
        @endforeach
      </div>
    </div>
  </div>

</div>

<script>
  const entries = @json($entries->map(fn($e) => ['date' => $e->date->format('Y-m-d'), 'omset' => (float) $e->omset])->values());
  const rupiah = n => 'Rp ' + n.toLocaleString('id-ID');
  const chartEl = document.getElementById('myChart');
  const statEl = document.getElementById('stat');
  
  // --- 1. LOGIKA UNTUK RIWAYAT SEMBUNYI/TAMPIL ---
  const toggleBtn = document.getElementById('toggleHistoryBtn');
  const historyList = document.getElementById('historyList');
  
  toggleBtn.addEventListener('click', () => {
      historyList.classList.toggle('collapsed');
      if (historyList.classList.contains('collapsed')) {
          toggleBtn.textContent = 'Tampilkan';
      } else {
          toggleBtn.textContent = 'Sembunyikan';
      }
  });

  // --- 2. LOGIKA UNTUK SET DEFAULT TANGGAL PDF ---
  const pdfStartInput = document.getElementById('pdfStartDate');
  const pdfEndInput = document.getElementById('pdfEndDate');
  
  if (entries.length > 0) {
      // Set default tanggal mulai dari data paling awal, dan tanggal akhir dari data paling akhir
      pdfStartInput.value = entries[0].date;
      pdfEndInput.value = entries[entries.length - 1].date;
  } else {
      // Jika belum ada data, set ke hari ini
      const today = new Date().toISOString().split('T')[0];
      pdfStartInput.value = today;
      pdfEndInput.value = today;
  }

  // --- 3. LOGIKA CHART UTAMA ---
  const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
  const textColor = isDark ? '#94a3b8' : '#64748b';
  const gridColor = isDark ? '#334155' : '#e2e8f0';

  const labels = entries.map(e => new Date(e.date + 'T00:00:00').toLocaleDateString('id-ID', { day:'2-digit', month:'short' }));
  const values = entries.map(e => e.omset);
  const total = values.reduce((a,b) => a+b, 0);
  const avg = values.length ? total / values.length : 0;

  statEl.innerHTML = values.length
    ? `Total: <b>${rupiah(total)}</b> | Rata-rata: <b>${rupiah(Math.round(avg))}</b> | ${values.length} hari`
    : 'Belum ada data.';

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
      plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => rupiah(c.parsed.y) } } },
      scales: { 
        x: { ticks: { color: textColor }, grid: { display: false } },
        y: { beginAtZero: true, ticks: { color: textColor, callback: v => v >= 1e6 ? (v/1e6)+'jt' : v >= 1e3 ? (v/1e3)+'rb' : v }, grid: { color: gridColor } }
      }
    }
  });

  // --- 4. LOGIKA DOWNLOAD PDF DENGAN FILTER TANGGAL KUSTOM ---
  document.getElementById('downloadBtn').onclick = () => {
    const startDateStr = pdfStartInput.value;
    const endDateStr = pdfEndInput.value;

    if (!startDateStr || !endDateStr) {
        alert('Silakan pilih rentang tanggal mulai dan sampai.'); return;
    }

    // Filter data berdasarkan input tanggal
    const filteredEntries = entries.filter(e => e.date >= startDateStr && e.date <= endDateStr);

    if (!filteredEntries.length) { 
        alert('Tidak ada data pada rentang tanggal tersebut.'); return; 
    }

    // Hitung ulang total dan rata-rata berdasarkan filter
    const fValues = filteredEntries.map(e => e.omset);
    const fTotal = fValues.reduce((a,b) => a+b, 0);
    const fAvg = fValues.length ? fTotal / fValues.length : 0;

    // Format tanggal untuk teks PDF
    const formatDate = (dateStr) => {
        const d = new Date(dateStr + 'T00:00:00');
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    };
    const dateRangeStr = startDateStr === endDateStr ? formatDate(startDateStr) : `${formatDate(startDateStr)} s/d ${formatDate(endDateStr)}`;

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('p', 'mm', 'a4');
    const pageWidth = doc.internal.pageSize.getWidth();

    // 1. Header Laporan
    doc.setFillColor(79, 70, 229);
    doc.rect(0, 0, pageWidth, 35, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFontSize(20); doc.setFont('helvetica', 'bold');
    doc.text('Laporan Omset Harian', 14, 18);
    doc.setFontSize(10); doc.setFont('helvetica', 'normal');
    doc.text('Tracker Omset - ' + '{{ Auth::user()->name }}', 14, 26);

    // 2. Info Periode Kustom & Waktu
    doc.setTextColor(100, 100, 100);
    doc.setFontSize(10);
    doc.text(`Periode Laporan: ${dateRangeStr}`, 14, 45);
    doc.text(`Dicetak pada: ${new Date().toLocaleString('id-ID')}`, pageWidth - 14, 45, { align: 'right' });

    // 3. Ringkasan (Summary Boxes)
    doc.setDrawColor(200, 200, 200);
    doc.setFillColor(248, 250, 252);
    doc.roundedRect(14, 52, pageWidth - 28, 20, 3, 3, 'FD');
    doc.setTextColor(0, 0, 0);
    doc.setFontSize(10);
    
    doc.text('Total Pendapatan:', 20, 60);
    doc.setFont('helvetica', 'bold'); doc.text(rupiah(fTotal), 20, 66);
    doc.setFont('helvetica', 'normal');

    doc.text('Rata-rata Harian:', 85, 60);
    doc.setFont('helvetica', 'bold'); doc.text(rupiah(Math.round(fAvg)), 85, 66);
    doc.setFont('helvetica', 'normal');

    doc.text('Jumlah Hari:', 150, 60);
    doc.setFont('helvetica', 'bold'); doc.text(`${filteredEntries.length} Hari`, 150, 66);

    // 4. Gambar Grafik (Membuat chart sementara untuk PDF agar sesuai filter)
    const tempCanvas = document.createElement('canvas');
    new Chart(tempCanvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: filteredEntries.map(e => new Date(e.date + 'T00:00:00').toLocaleDateString('id-ID', { day:'2-digit', month:'short' })),
            datasets: [{ label: 'Omset', data: fValues, backgroundColor: '#4f46e5', borderRadius: 6, maxBarThickness: 40 }]
        },
        options: { responsive: false, animation: false, plugins: { legend: { display: false } } }
    });
    const imgData = tempCanvas.toDataURL('image/png');
    const imgW = pageWidth - 28;
    const imgH = imgW * (tempCanvas.height / tempCanvas.width);
    doc.addImage(imgData, 'PNG', 14, 80, imgW, imgH);

    // 5. Tabel Data
    const body = filteredEntries.map(e => [
      new Date(e.date + 'T00:00:00').toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' }),
      rupiah(e.omset)
    ]);

    doc.autoTable({
      startY: 80 + imgH + 10,
      head: [['Tanggal', 'Omset']],
      body: body,
      foot: [['TOTAL', rupiah(fTotal)]],
      theme: 'grid',
      headStyles: { fillColor: [79, 70, 229], textColor: 255, fontStyle: 'bold', halign: 'center' },
      footStyles: { fillColor: [235, 235, 250], textColor: [0,0,0], fontStyle: 'bold' },
      columnStyles: { 0: { halign: 'center' }, 1: { halign: 'right' } },
      styles: { fontSize: 10, cellPadding: 4 },
      margin: { left: 14, right: 14 },
      didDrawPage: function (data) {
        doc.setFontSize(8);
        doc.setTextColor(150);
        doc.text('Dibuat otomatis oleh Aplikasi Tracker Omset', 14, doc.internal.pageSize.getHeight() - 10);
      }
    });

    doc.save(`Laporan-Omset_${startDateStr}_sd_${endDateStr}.pdf`);
  };
</script>
</body>
</html>