<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard | <?= APP_NAME ?></title>
<meta name="description" content="Dashboard monitoring real-time deteksi kecurangan sopir truk BBM Pertamina">
<link rel="stylesheet" href="assets/css/main.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="layout">
  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <div class="logo-icon">P</div>
      <div class="logo-text">
        <div class="app-name">FOL Fraud Detection</div>
        <div class="company">PHR – Pertamina Hulu Riau</div>
      </div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section-label">Monitoring</div>
      <a class="nav-item active" href="index.php"><span class="nav-icon">📊</span> Dashboard</a>
      <a class="nav-item" href="monitoring.php"><span class="nav-icon">📡</span> Monitor Real-time</a>
      <a class="nav-item" href="alerts.php"><span class="nav-icon">🚨</span> Riwayat Alert <span class="nav-badge" id="sb-alert-count">…</span></a>
      <div class="nav-section-label" style="margin-top:12px">Sistem</div>
      <a class="nav-item" href="#" onclick="simulateData();return false"><span class="nav-icon">⚡</span> Simulasi IoT</a>
    </nav>
    <div class="sidebar-footer">
      <div class="version"><span><?= APP_NAME ?></span><span>v<?= APP_VERSION ?></span></div>
      <div style="margin-top:4px;color:#3b82f6;font-size:10px">🟢 Server Online</div>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main">
    <!-- TOPBAR -->
    <header class="topbar">
      <div class="topbar-title">
        <h1>Dashboard Utama</h1>
        <p>Monitoring deteksi kecurangan BBM – Real-time</p>
      </div>
      <div class="topbar-actions">
        <div class="badge-live"><div class="live-dot"></div>LIVE</div>
        <span class="clock" id="clock">--:--:--</span>
        <button class="btn-sim" id="btn-sim" onclick="simulateData()">▶ Simulasi Data IoT</button>
      </div>
    </header>

    <!-- CONTENT -->
    <div class="page-content">

      <!-- STATS -->
      <div class="stats-grid">
        <div class="stat-card blue">
          <div class="stat-icon">🚛</div>
          <div class="stat-label">Total Armada</div>
          <div class="stat-value" id="st-total">–</div>
          <div class="stat-sub">Unit terdaftar</div>
        </div>
        <div class="stat-card red">
          <div class="stat-icon">🚨</div>
          <div class="stat-label">Alert Hari Ini</div>
          <div class="stat-value" id="st-alert-today">–</div>
          <div class="stat-sub">Terdeteksi kecurangan</div>
        </div>
        <div class="stat-card orange">
          <div class="stat-icon">⛽</div>
          <div class="stat-label">Estimasi Volume Hilang</div>
          <div class="stat-value" id="st-vol">–</div>
          <div class="stat-sub" id="st-vol-sub">Liter hari ini</div>
        </div>
        <div class="stat-card green">
          <div class="stat-icon">✅</div>
          <div class="stat-label">Armada Normal</div>
          <div class="stat-value" id="st-normal">–</div>
          <div class="stat-sub">Unit berjalan normal</div>
        </div>
        <div class="stat-card red">
          <div class="stat-icon">⚠️</div>
          <div class="stat-label">Armada Bermasalah</div>
          <div class="stat-value" id="st-alert-trucks">–</div>
          <div class="stat-sub">Butuh tindakan</div>
        </div>
      </div>

      <!-- MAIN GRID -->
      <div class="dashboard-grid">
        <!-- PSI Chart -->
        <div class="card">
          <div class="card-header">
            <span class="card-icon">📈</span>
            <span class="card-title">Tekanan PSI Real-time – Semua Armada</span>
            <select class="filter-select" id="chart-range" onchange="loadPSIChart()">
              <option value="30">30 data terakhir</option>
              <option value="20">20 data terakhir</option>
              <option value="10">10 data terakhir</option>
            </select>
          </div>
          <div class="card-body">
            <div class="chart-wrap"><canvas id="psiChart"></canvas></div>
          </div>
        </div>

        <!-- Recent Alerts -->
        <div class="card">
          <div class="card-header">
            <span class="card-icon">🚨</span>
            <span class="card-title">Alert Terbaru</span>
            <a href="alerts.php" style="font-size:11px;color:var(--primary);text-decoration:none">Lihat semua →</a>
          </div>
          <div class="card-body" id="recent-alerts-list" style="padding:8px 16px;max-height:290px;overflow-y:auto">
            <p style="color:var(--text-3);font-size:12px">Memuat...</p>
          </div>
        </div>
      </div>

      <!-- BOTTOM GRID -->
      <div class="dashboard-grid-bottom">
        <!-- Truck Table -->
        <div class="card">
          <div class="card-header">
            <span class="card-icon">🚛</span>
            <span class="card-title">Status Armada</span>
          </div>
          <div style="overflow-x:auto">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Sopir</th><th>No. Kendaraan</th><th>Rute</th><th>PSI</th><th>Status</th><th>Terakhir</th>
                </tr>
              </thead>
              <tbody id="trucks-tbody">
                <tr><td colspan="6" style="color:var(--text-3);text-align:center">Memuat...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Weekly Alerts Bar Chart -->
        <div class="card">
          <div class="card-header">
            <span class="card-icon">📅</span>
            <span class="card-title">Alert 7 Hari Terakhir</span>
          </div>
          <div class="card-body">
            <div class="chart-wrap"><canvas id="weeklyChart"></canvas></div>
          </div>
        </div>
      </div>

    </div><!-- /page-content -->
  </div><!-- /main -->
</div><!-- /layout -->
<div id="toast-container"></div>
<script src="assets/js/app.js"></script>
<script>
let psiChart, weeklyChart;
const COLORS = ['#3b82f6','#10b981','#f97316','#a855f7','#f59e0b'];
const DAYS   = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];

async function refreshDashboard() {
  try {
    const r = await fetch('api/dashboard_data.php');
    const d = await r.json();
    updateStats(d.stats);
    updateTrucks(d.trucks);
    updateRecentAlerts(d.recent_alerts);
    updatePSIChart(d.chart_data);
    updateWeeklyChart(d.weekly_alerts);
    document.getElementById('sb-alert-count').textContent = d.stats.total_alerts;
  } catch(e) { showToast('Gagal memuat data', 'error'); }
}

function updateStats(s) {
  animateNumber(document.getElementById('st-total'),        s.total_trucks,  500);
  animateNumber(document.getElementById('st-alert-today'),  s.alert_today,   500);
  animateNumber(document.getElementById('st-vol'),          s.vol_hilang,    500, 1);
  animateNumber(document.getElementById('st-normal'),       s.normal_trucks, 500);
  animateNumber(document.getElementById('st-alert-trucks'), s.alert_trucks,  500);
}

function updateTrucks(trucks) {
  const tbody = document.getElementById('trucks-tbody');
  if (!trucks.length) { tbody.innerHTML = '<tr><td colspan="6" style="color:var(--text-3);text-align:center">Tidak ada data</td></tr>'; return; }
  tbody.innerHTML = trucks.map(t => {
    const psi = t.last_psi ? parseFloat(t.last_psi).toFixed(1) : '–';
    const cls = t.last_psi ? psiStatusClass(parseFloat(t.last_psi)) : '';
    return `<tr>
      <td style="font-weight:600;color:var(--text-1)">${t.driver_name}</td>
      <td><span class="truck-number">${t.truck_number}</span></td>
      <td style="font-size:11px">${t.route}</td>
      <td><span class="psi-value ${cls}" style="font-size:15px">${psi}</span> <small style="color:var(--text-3)">PSI</small></td>
      <td>${statusBadge(t.status)}</td>
      <td style="font-size:11px;color:var(--text-3)">${t.last_reading_time ? relTime(t.last_reading_time) : '–'}</td>
    </tr>`;
  }).join('');
}

function updateRecentAlerts(alerts) {
  const el = document.getElementById('recent-alerts-list');
  if (!alerts.length) { el.innerHTML = '<p style="color:var(--text-3);font-size:12px">Belum ada alert</p>'; return; }
  el.innerHTML = alerts.map(a => `
    <div class="alert-item">
      <div class="alert-icon-wrap">⚠️</div>
      <div class="alert-info">
        <div class="alert-name">${a.driver_name} – <span class="truck-number">${a.truck_number}</span></div>
        <div class="alert-desc">${a.description}</div>
      </div>
      <div class="alert-meta">
        <div class="alert-vol">~${a.volume_estimate} L</div>
        <div class="alert-time">${relTime(a.created_at)}</div>
      </div>
    </div>`).join('');
}

function updatePSIChart(chartData) {
  const datasets = []; let labels = [];
  Object.entries(chartData).forEach(([spotId, rows], i) => {
    if (rows.length > labels.length) labels = rows.map(r => r.t ? r.t.slice(0,5) : '');
    datasets.push({
      label: spotId,
      data: rows.map(r => parseFloat(r.psi_value).toFixed(2)),
      borderColor: COLORS[i % COLORS.length],
      backgroundColor: COLORS[i % COLORS.length] + '18',
      borderWidth: 2, tension: 0.4, pointRadius: 2, fill: true,
    });
  });
  if (!psiChart) {
    const ctx = document.getElementById('psiChart').getContext('2d');
    const opts = defaultChartOptions();
    opts.plugins.legend = { display: true, labels: { color:'#94a3b8', font:{size:11}, boxWidth:12, padding:12 } };
    opts.scales.y.title = { display:true, text:'Tekanan (PSI)', color:'#64748b', font:{size:11} };
    psiChart = new Chart(ctx, { type:'line', data:{ labels, datasets }, options:opts });
  } else {
    psiChart.data.labels = labels;
    psiChart.data.datasets = datasets;
    psiChart.update();
  }
}

function updateWeeklyChart(data) {
  const counts = Array(7).fill(0);
  data.forEach(d => { counts[parseInt(d.dow)] = parseInt(d.cnt); });
  if (!weeklyChart) {
    const ctx = document.getElementById('weeklyChart').getContext('2d');
    const opts = defaultChartOptions();
    opts.scales.y.ticks.stepSize = 1;
    weeklyChart = new Chart(ctx, {
      type:'bar',
      data: {
        labels: DAYS,
        datasets: [{ label:'Alert', data: counts, backgroundColor: counts.map(v => v>0?'rgba(239,68,68,.7)':'rgba(255,255,255,.06)'), borderColor: counts.map(v=>v>0?'#ef4444':'rgba(255,255,255,.1)'), borderWidth:1, borderRadius:6 }]
      },
      options: opts
    });
  } else {
    weeklyChart.data.datasets[0].data = counts;
    weeklyChart.data.datasets[0].backgroundColor = counts.map(v => v>0?'rgba(239,68,68,.7)':'rgba(255,255,255,.06)');
    weeklyChart.update();
  }
}

function loadPSIChart() { refreshDashboard(); }

refreshDashboard();
setInterval(refreshDashboard, 5000);
</script>
</body>
</html>
