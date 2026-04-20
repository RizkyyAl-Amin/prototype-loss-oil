<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Monitor Real-time | <?= APP_NAME ?></title>
<link rel="stylesheet" href="assets/css/main.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
      <a class="nav-item active" href="monitoring.php"><span class="nav-icon">📡</span> Monitor Real-time</a>
      <a class="nav-item" href="alerts.php"><span class="nav-icon">🚨</span> Riwayat Alert <span class="nav-badge" id="sb-alert-count">…</span></a>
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
        <h1>Monitor Real-time</h1>
        <p>Pantau tekanan sensor setiap armada secara langsung</p>
      </div>
      <div class="topbar-actions">
        <div class="badge-live"><div class="live-dot"></div>LIVE</div>
        <span class="clock" id="clock">--:--:--</span>
        <button class="btn-sim" id="btn-sim" onclick="simulateData()">▶ Simulasi Data IoT</button>
      </div>
    </header>

    <div class="page-content">
      <p class="page-subtitle" style="margin-top:0">Data diperbarui setiap 5 detik. Warna <span style="color:var(--danger)">merah</span> = kecurangan terdeteksi.</p>
      <div class="monitor-grid" id="monitor-grid">
        <div style="color:var(--text-3);font-size:13px">Memuat data armada...</div>
      </div>
    </div>
  </div>
</div>
<div id="toast-container"></div>
<script src="assets/js/app.js"></script>
<script>
const charts = {};

async function refreshMonitor() {
  try {
    const r = await fetch('api/dashboard_data.php');
    const d = await r.json();
    document.getElementById('sb-alert-count').textContent = d.stats.total_alerts;
    renderCards(d.trucks, d.chart_data);
  } catch(e) {}
}

function renderCards(trucks, chartData) {
  const grid = document.getElementById('monitor-grid');
  trucks.forEach(t => {
    const psi = t.last_psi ? parseFloat(t.last_psi) : 0;
    const pct = Math.min(100, (psi / 40) * 100).toFixed(1);
    const barCls = psiClass(psi);
    const psiCls = psiStatusClass(psi);
    const rows = chartData[t.spot_id] || [];
    const lastTime = t.last_reading_time ? relTime(t.last_reading_time) : '–';

    let card = document.getElementById('mc-' + t.spot_id);
    if (!card) {
      card = document.createElement('div');
      card.className = 'monitor-card';
      card.id = 'mc-' + t.spot_id;
      card.innerHTML = `
        <div class="monitor-card-header">
          <div style="flex:1">
            <div style="font-size:13px;font-weight:700;color:var(--text-1)">${t.driver_name}</div>
            <div style="font-size:11px;color:var(--text-3);margin-top:2px"><span class="truck-number">${t.truck_number}</span> · ${t.route}</div>
          </div>
          <div id="mc-badge-${t.spot_id}">${statusBadge(t.status)}</div>
        </div>
        <div class="monitor-card-body">
          <div style="display:flex;align-items:baseline;gap:6px">
            <span class="psi-value ${psiCls}" id="mc-psi-${t.spot_id}" style="font-size:36px">${psi.toFixed(1)}</span>
            <span style="color:var(--text-3);font-size:13px">PSI</span>
            <span style="margin-left:auto;font-size:11px;color:var(--text-3)" id="mc-time-${t.spot_id}">${lastTime}</span>
          </div>
          <div class="psi-bar-track">
            <div class="psi-bar-fill ${barCls}" id="mc-bar-${t.spot_id}" style="width:${pct}%"></div>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--text-3)">
            <span>0 PSI</span><span id="mc-spot-${t.spot_id}">${t.spot_id}</span><span>40 PSI</span>
          </div>
          <div class="mini-chart" style="margin-top:12px">
            <canvas id="mc-chart-${t.spot_id}"></canvas>
          </div>
        </div>`;
      grid.innerHTML = '';
      grid.appendChild(card);
    }

    // Update card
    card.className = 'monitor-card' + (t.status === 'alert' ? ' is-alert' : '');
    document.getElementById('mc-badge-' + t.spot_id).innerHTML = statusBadge(t.status);
    const psiEl = document.getElementById('mc-psi-' + t.spot_id);
    psiEl.textContent = psi.toFixed(1);
    psiEl.className = 'psi-value ' + psiStatusClass(psi);
    document.getElementById('mc-bar-' + t.spot_id).style.width = pct + '%';
    document.getElementById('mc-bar-' + t.spot_id).className = 'psi-bar-fill ' + barCls;
    document.getElementById('mc-time-' + t.spot_id).textContent = lastTime;

    // Mini chart
    const vals = rows.map(r => parseFloat(r.psi_value));
    const labels = rows.map((_, i) => '');
    if (!charts[t.spot_id]) {
      const ctx = document.getElementById('mc-chart-' + t.spot_id);
      if (ctx) {
        charts[t.spot_id] = new Chart(ctx.getContext('2d'), {
          type: 'line',
          data: { labels, datasets: [{ data: vals, borderColor: psi < 10 ? '#ef4444' : '#3b82f6', backgroundColor: (psi<10?'rgba(239,68,68,':'rgba(59,130,246,')+'.1)', borderWidth:1.5, tension:.4, pointRadius:0, fill:true }] },
          options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false},tooltip:{enabled:false}}, scales:{x:{display:false},y:{display:false}} }
        });
      }
    } else {
      charts[t.spot_id].data.labels = labels;
      charts[t.spot_id].data.datasets[0].data = vals;
      charts[t.spot_id].data.datasets[0].borderColor = psi < 10 ? '#ef4444' : '#3b82f6';
      charts[t.spot_id].data.datasets[0].backgroundColor = (psi<10?'rgba(239,68,68,':'rgba(59,130,246,')+'.1)';
      charts[t.spot_id].update('none');
    }
  });
  // Re-render all after first load
  if (grid.children.length < trucks.length) {
    grid.innerHTML = '';
    trucks.forEach(t => { const c = document.getElementById('mc-' + t.spot_id); if(c) grid.appendChild(c); });
  }
}

refreshMonitor();
setInterval(refreshMonitor, 5000);
</script>
</body>
</html>
