# FOL Fraud Detection System
## PHR – Pertamina Hulu Riau

Dashboard monitoring deteksi kecurangan sopir truk BBM Pertamina berbasis sensor IoT.

### 🔗 Live Demo
> Deploy ke GitHub Pages untuk mendapatkan link publik.

---

### 📋 Fitur
- **Dashboard Utama** – Statistik real-time, grafik PSI semua armada, alert terbaru
- **Monitor Real-time** – Kartu per armada dengan gauge tekanan & mini chart
- **Riwayat Alert** – Tabel semua kejadian kecurangan + filter status + aksi proses/selesai
- **Simulasi IoT** – Tombol untuk generate data sensor baru (termasuk kecurangan acak)

### 🛠️ Teknologi
- HTML5 + Vanilla CSS + Vanilla JavaScript
- [Chart.js](https://www.chartjs.org/) untuk visualisasi data
- Data dummy (client-side) – tidak butuh server/database

### 🚀 Deploy ke GitHub Pages
1. Upload semua file ke repository GitHub
2. Masuk ke **Settings → Pages**
3. Pilih branch `main`, folder `/ (root)`
4. Klik **Save** → link otomatis tersedia

### 📁 Struktur
```
├── index.html          ← Dashboard utama
├── monitoring.html     ← Monitor real-time per armada  
├── alerts.html         ← Riwayat alert kecurangan
└── assets/
    ├── css/main.css    ← Desain (dark theme)
    └── js/
        ├── data.js     ← Engine data dummy & simulasi
        └── app.js      ← Utilitas bersama
```

### 📡 Integrasi IoT (referensi)
Alat IoT mengirim data ke endpoint (untuk produksi):
```
POST /api/store
{ "psi": 28.5, "field_id": "rtu", "spot_id": "rtu1" }
```

### 🔍 Logika Deteksi Kecurangan
- Sensor membaca tekanan (PSI) tangki BBM setiap beberapa detik
- Jika terjadi penurunan PSI ≥ **5 PSI** dalam waktu singkat → **Alert Kecurangan**
- Estimasi volume hilang: `psi_drop × 15 liter`
