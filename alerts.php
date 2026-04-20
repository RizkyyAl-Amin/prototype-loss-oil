<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Riwayat Alert | <?= APP_NAME ?></title>
<link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
<div class="layout">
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
      <a class="nav-item" href="index.php"><span class="nav-icon">📊</span> Dashboard</a>
      <a class="nav-item" href="monitoring.php"><span class="nav-icon">📡</span> Monitor Real-time</a>
      <a class="nav-item active" href="alerts.php"><span class="nav-icon">🚨</span> Riwayat Alert</a>
      <div class="nav-section-label" style="margin-top:12px">Sistem</div>
      <a class="nav-item" href="#" onclick="simulateData();return false"><span class="nav-icon">⚡</span> Simulasi IoT</a>
    </nav>
    <div class="sidebar-footer">
      <div class="version"><span><?= APP_NAME ?></span><span>v<?= APP_VERSION ?></span></div>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div class="topbar-title">
        <h1>Riwayat Alert Kecurangan</h1>
        <p>Semua kejadian penurunan tekanan mencurigakan</p>
      </div>
      <div class="topbar-actions">
        <span class="clock" id="clock">--:--:--</span>
        <button class="btn-sim" id="btn-sim" onclick="simulateData()">▶ Simulasi Data IoT</button>
      </div>
    </header>

    <div class="page-content">
      <!-- Summary Cards -->
      <div class="stats-grid" style="margin-bottom:20px">
        <div class="stat-card red">
          <div class="stat-icon">🚨</div>
          <div class="stat-label">Total Alert</div>
          <div class="stat-value" id="sc-total" style="font-size:28px">–</div>
        </div>
        <div class="stat-card orange">
          <div class="stat-icon">⏳</div>
          <div class="stat-label">Belum Diproses</div>
          <div class="stat-value" id="sc-baru" style="font-size:28px">–</div>
        </div>
        <div class="stat-card blue">
          <div class="stat-icon">🔧</div>
          <div class="stat-label">Sedang Diproses</div>
          <div class="stat-value" id="sc-diproses" style="font-size:28px">–</div>
        </div>
        <div class="stat-card green">
          <div class="stat-icon">✅</div>
          <div class="stat-label">Selesai</div>
          <div class="stat-value" id="sc-selesai" style="font-size:28px">–</div>
        </div>
      </div>

      <!-- Alerts Table -->
      <div class="card">
        <div class="table-toolbar">
          <span style="font-size:13px;font-weight:600;color:var(--text-1)">Daftar Alert</span>
          <select class="filter-select" id="filter-status" onchange="loadAlerts(1)">
            <option value="">Semua Status</option>
            <option value="baru">Baru</option>
            <option value="diproses">Diproses</option>
            <option value="selesai">Selesai</option>
          </select>
          <button class="btn btn-primary btn-sm" onclick="loadAlerts(currentPage)">🔄 Refresh</button>
        </div>
        <div style="overflow-x:auto">
          <table class="data-table">
            <thead>
              <tr>
                <th>#</th><th>Waktu</th><th>Sopir</th><th>Kendaraan</th>
                <th>PSI Sebelum</th><th>PSI Sesudah</th><th>Selisih</th>
                <th>Vol. Hilang</th><th>Status</th><th>Aksi</th>
              </tr>
            </thead>
            <tbody id="alerts-tbody">
              <tr><td colspan="10" style="text-align:center;color:var(--text-3)">Memuat...</td></tr>
            </tbody>
          </table>
        </div>
        <div class="pagination" id="pagination"></div>
      </div>
    </div>
  </div>
</div>
<div id="toast-container"></div>
<script src="assets/js/app.js"></script>
<script>
let currentPage = 1;

async function loadAlerts(page = 1) {
  currentPage = page;
  const status = document.getElementById('filter-status').value;
  const url = `api/alerts_data.php?page=${page}&status=${status}`;
  try {
    const r = await fetch(url);
    const d = await r.json();
    renderAlerts(d.alerts);
    renderPagination(d.total, d.limit, d.page);
    updateSummary(d.alerts);
  } catch(e) { showToast('Gagal memuat alert','error'); }
}

async function loadStats() {
  try {
    const r = await fetch('api/alerts_data.php');
    const d = await r.json();
    const all = d.alerts;
    document.getElementById('sc-total').textContent   = d.total;
    document.getElementById('sc-baru').textContent    = all.filter(a=>a.status==='baru').length;
    document.getElementById('sc-diproses').textContent= all.filter(a=>a.status==='diproses').length;
    document.getElementById('sc-selesai').textContent = all.filter(a=>a.status==='selesai').length;
  } catch(e) {}
}

function renderAlerts(alerts) {
  const tbody = document.getElementById('alerts-tbody');
  if (!alerts.length) {
    tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;color:var(--text-3)">Tidak ada alert</td></tr>';
    return;
  }
  tbody.innerHTML = alerts.map((a, i) => `
    <tr>
      <td style="color:var(--text-3)">${a.id}</td>
      <td style="font-size:11px">${new Date(a.created_at+'Z').toLocaleString('id-ID')}</td>
      <td style="font-weight:600;color:var(--text-1)">${a.driver_name}</td>
      <td><span class="truck-number">${a.truck_number}</span></td>
      <td style="color:var(--text-2)">${parseFloat(a.psi_before).toFixed(2)}</td>
      <td style="color:var(--danger);font-weight:600">${parseFloat(a.psi_after).toFixed(2)}</td>
      <td style="color:var(--danger);font-weight:700">▼ ${parseFloat(a.psi_drop).toFixed(2)}</td>
      <td style="color:var(--accent);font-weight:700">${parseFloat(a.volume_estimate).toFixed(1)} L</td>
      <td>${alertStatusBadge(a.status)}</td>
      <td>
        ${a.status==='baru' ? `<button class="btn btn-warning btn-sm" onclick="ackAlert(${a.id},'diproses')">Proses</button>` : ''}
        ${a.status==='diproses' ? `<button class="btn btn-success btn-sm" onclick="ackAlert(${a.id},'selesai')">Selesai</button>` : ''}
        ${a.status==='selesai' ? `<span style="color:var(--text-3);font-size:11px">–</span>` : ''}
      </td>
    </tr>`).join('');
}

function renderPagination(total, limit, page) {
  const pages = Math.ceil(total / limit);
  const el = document.getElementById('pagination');
  el.innerHTML = '';
  if (pages <= 1) return;
  for (let i = 1; i <= pages; i++) {
    const btn = document.createElement('button');
    btn.className = 'page-btn' + (i === page ? ' active' : '');
    btn.textContent = i;
    btn.onclick = () => loadAlerts(i);
    el.appendChild(btn);
  }
}

function updateSummary(alerts) {
  document.getElementById('sc-baru').textContent    = alerts.filter(a=>a.status==='baru').length;
  document.getElementById('sc-diproses').textContent= alerts.filter(a=>a.status==='diproses').length;
  document.getElementById('sc-selesai').textContent = alerts.filter(a=>a.status==='selesai').length;
}

async function ackAlert(id, action) {
  try {
    const r = await fetch('api/alerts_data.php', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({ alert_id: id, action })
    });
    const d = await r.json();
    if (d.success) {
      showToast(action==='selesai' ? 'Alert ditandai selesai ✅' : 'Alert sedang diproses', action==='selesai'?'success':'info');
      loadAlerts(currentPage);
      loadStats();
    }
  } catch(e) { showToast('Gagal update alert','error'); }
}

loadAlerts(1);
loadStats();
setInterval(() => loadAlerts(currentPage), 10000);
</script>
</body>
</html>
