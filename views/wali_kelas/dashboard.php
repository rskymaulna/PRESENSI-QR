<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'wali_kelas') {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
require_once '../../config/database.php';
$id_user = $_SESSION['id_user'];
$kelas_query = mysqli_query($conn, "SELECT nama_kelas FROM kelas WHERE id_wali_kelas = '$id_user'");
$kelas_info = mysqli_fetch_assoc($kelas_query);
$nama_kelas = $kelas_info ? $kelas_info['nama_kelas'] : 'Belum Ada Kelas';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Wali Kelas — SIAP QR</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%234F46E5'><rect x='3' y='3' width='7' height='7' rx='1.5'/><rect x='14' y='3' width='7' height='7' rx='1.5'/><rect x='3' y='14' width='7' height='7' rx='1.5'/><rect x='14' y='14' width='7' height='7' rx='1.5' fill='%232DD4BF'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#F7F8FB; --surface:#FFFFFF; --surface-alt:#F1F3F9; --border:#E4E7F0;
    --text:#1B2140; --text-muted:#6B7280; --text-faint:#9CA3AF;
    --primary:#4F46E5; --primary-light:#EEF0FF; --accent:#14B8A6; --accent-light:#E6FBF6;
    --izin:#0EA5E9; --izin-light:#E0F2FE;
    --hadir:#16A34A; --hadir-light:#DCFCE7; --terlambat:#F59E0B; --terlambat-light:#FEF3C7;
    --alpha:#DC2626; --alpha-light:#FEE2E2; --sakit:#8B5CF6; --sakit-light:#EDE9FE;
    --radius:14px; --radius-sm:10px; --shadow-md:0 8px 24px rgba(27,33,64,.08);
    --font-display:'Plus Jakarta Sans', sans-serif; --font-body:'Inter', sans-serif; --font-mono:'JetBrains Mono', monospace;
    --sidebar-w:248px;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{ font-family:var(--font-body); background:var(--bg); color:var(--text); }
  .sidebar{ position:fixed; top:0; left:0; bottom:0; width:var(--sidebar-w); background:var(--surface); border-right:1px solid var(--border); display:flex; flex-direction:column; padding:22px 16px; z-index:20; }
  .side-brand{ display:flex; align-items:center; gap:10px; padding:0 8px 22px; }
  .side-brand .mark{ width:34px; height:34px; border-radius:9px; background:var(--izin); display:flex; align-items:center; justify-content:center; }
  .side-brand span{ font-family:var(--font-display); font-weight:800; font-size:15.5px; } .side-brand span em{ color:var(--izin); font-style:normal; }
  .nav-group{ margin-bottom:18px; } .nav-group .label{ font-size:10.5px; text-transform:uppercase; letter-spacing:.08em; color:var(--text-faint); padding:0 12px; margin-bottom:8px; font-weight:600; }
  .nav-item{ display:flex; align-items:center; gap:11px; padding:10px 12px; border-radius:var(--radius-sm); color:var(--text-muted); text-decoration:none; font-size:13.8px; font-weight:500; margin-bottom:2px; }
  .nav-item:hover{ background:var(--surface-alt); color:var(--text); } .nav-item.active{ background:var(--izin-light); color:var(--izin); font-weight:700; }
  .nav-footer{ margin-top:auto; padding:14px 12px; border-top:1px solid var(--border); }
  .nav-user{ display:flex; align-items:center; gap:10px; } .nav-user img{ width:36px; height:36px; border-radius:10px; object-fit:cover; background:var(--surface-alt); }
  .nav-user .nu-name{ font-size:13px; font-weight:700; } .nav-user .nu-role{ font-size:11px; color:var(--text-faint); }
  .btn-logout{ margin-top:12px; width:100%; padding:9px; border-radius:var(--radius-sm); border:1px solid var(--border); background:var(--surface); color:var(--text-muted); font-size:12.5px; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:7px; }
  .btn-logout:hover{ background:var(--alpha-light); color:var(--alpha); border-color:#FCA5A5; }

  .main{ margin-left:var(--sidebar-w); min-height:100vh; }
  .topbar{ position:sticky; top:0; z-index:10; background:rgba(247,248,251,.85); backdrop-filter:blur(8px); border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; padding:16px 32px; }
  .topbar h1{ font-family:var(--font-display); font-size:19px; font-weight:800; } .topbar .sub{ font-size:12.5px; color:var(--text-faint); margin-top:2px; }
  .btn-icon{ position:relative; width:38px; height:38px; border-radius:10px; background:var(--surface); border:1px solid var(--border); display:flex; align-items:center; justify-content:center; cursor:pointer; color:var(--text-muted); }
  .badge-dot{ position:absolute; top:-4px; right:-4px; min-width:16px; height:16px; padding:0 3px; border-radius:99px; background:var(--alpha); color:#fff; font-size:9.5px; font-weight:700; display:flex; align-items:center; justify-content:center; border:2px solid var(--surface); }
  .notif-dropdown{ position:absolute; top:56px; right:32px; width:360px; max-height:420px; overflow-y:auto; background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); box-shadow:var(--shadow-md); display:none; z-index:30; }
  .notif-dropdown.show{ display:block; }
  .notif-dropdown .nd-head{ padding:14px 16px; border-bottom:1px solid var(--border); font-family:var(--font-display); font-weight:700; font-size:13.5px; display:flex; justify-content:space-between; }
  .notif-dropdown .nd-head button{ background:none; border:none; color:var(--primary); font-size:12px; font-weight:600; cursor:pointer; }
  .notif-item{ display:flex; gap:11px; padding:12px 16px; border-bottom:1px solid var(--border); cursor:pointer; }
  .notif-item:hover{ background:var(--surface-alt); } .notif-item.unread{ background:var(--primary-light); }
  .notif-item .ni-ic{ width:32px; height:32px; border-radius:9px; background:var(--accent-light); color:var(--accent); display:flex; align-items:center; justify-content:center; flex:none; }
  .notif-item .ni-title{ font-size:13px; font-weight:700; } .notif-item .ni-msg{ font-size:12px; color:var(--text-muted); margin-top:2px; }
  .notif-item .ni-time{ font-size:10.5px; color:var(--text-faint); margin-top:4px; font-family:var(--font-mono); }
  .nd-empty{ padding:36px 16px; text-align:center; color:var(--text-faint); font-size:12.5px; }

  .content{ padding:26px 32px 48px; }
  .stats-grid{ display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:22px; }
  .stat-card{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:16px 18px; }
  .stat-card .sc-ic{ width:34px; height:34px; border-radius:9px; display:flex; align-items:center; justify-content:center; margin-bottom:12px; }
  .stat-card b{ display:block; font-family:var(--font-display); font-size:23px; font-weight:800; } .stat-card span{ font-size:12px; color:var(--text-muted); }

  .grid-2{ display:grid; grid-template-columns:1.4fr 1fr; gap:20px; margin-bottom:20px; }
  .panel{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:22px; }
  .panel-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:18px; }
  .panel-head h3{ font-family:var(--font-display); font-size:15px; font-weight:700; }

  /* ===== Grafik batang mingguan (CSS bar chart, data dari server) ===== */
  .bar-chart{ display:flex; align-items:flex-end; gap:14px; height:180px; padding-top:10px; }
  .bar-chart .bc-col{ flex:1; display:flex; flex-direction:column; align-items:center; gap:8px; height:100%; justify-content:flex-end; }
  .bar-chart .bc-bar-wrap{ width:100%; max-width:34px; height:100%; display:flex; align-items:flex-end; }
  .bar-chart .bc-bar{ width:100%; border-radius:7px 7px 0 0; background:linear-gradient(180deg, var(--izin), #0284C7); position:relative; transition:height .5s ease; min-height:4px; }
  .bar-chart .bc-bar span{ position:absolute; top:-20px; left:50%; transform:translateX(-50%); font-size:10.5px; font-weight:700; color:var(--text-muted); white-space:nowrap; }
  .bar-chart .bc-label{ font-size:11px; color:var(--text-faint); font-weight:600; }

  /* ===== Donut chart (conic-gradient) ===== */
  .donut-wrap{ display:flex; flex-direction:column; align-items:center; gap:18px; }
  .donut{ width:150px; height:150px; border-radius:50%; display:flex; align-items:center; justify-content:center; }
  .donut .donut-hole{ width:96px; height:96px; border-radius:50%; background:var(--surface); display:flex; flex-direction:column; align-items:center; justify-content:center; }
  .donut .donut-hole b{ font-family:var(--font-display); font-size:22px; font-weight:800; } .donut .donut-hole span{ font-size:10px; color:var(--text-faint); }
  .donut-legend{ display:flex; flex-wrap:wrap; gap:10px; justify-content:center; width:100%; }
  .donut-legend .dl-item{ display:flex; align-items:center; gap:6px; font-size:11.5px; color:var(--text-muted); }
  .donut-legend .dl-dot{ width:9px; height:9px; border-radius:3px; flex:none; }

  table{ width:100%; border-collapse:collapse; font-size:13px; }
  th{ text-align:left; padding:9px 10px; color:var(--text-faint); font-weight:600; font-size:11px; text-transform:uppercase; border-bottom:1px solid var(--border); }
  td{ padding:10px; border-bottom:1px solid var(--border); } tr:last-child td{ border-bottom:none; }
  .stu-cell{ display:flex; align-items:center; gap:10px; } .stu-cell img{ width:30px; height:30px; border-radius:8px; object-fit:cover; background:var(--surface-alt); }
  .stu-cell .name{ font-weight:600; font-size:12.8px; }
  .pill{ font-size:10.5px; font-weight:700; padding:3px 9px; border-radius:99px; display:inline-block; }
  .pill.hadir{ background:var(--hadir-light); color:var(--hadir); } .pill.terlambat{ background:var(--terlambat-light); color:var(--terlambat); }
  .pill.izin{ background:var(--izin-light); color:var(--izin); } .pill.sakit{ background:var(--sakit-light); color:var(--sakit); } .pill.alpha{ background:var(--alpha-light); color:var(--alpha); }
  .progress-bar{ width:70px; height:6px; border-radius:99px; background:var(--surface-alt); overflow:hidden; }
  .progress-bar > div{ height:100%; background:var(--izin); border-radius:99px; }

  .toast-wrap{ position:fixed; top:20px; right:20px; z-index:100; display:flex; flex-direction:column; gap:10px; }
  .toast{ min-width:300px; background:var(--surface); border:1px solid var(--border); border-left:4px solid var(--izin); border-radius:10px; box-shadow:var(--shadow-md); padding:13px 15px; display:flex; gap:11px; animation:slideIn .3s ease; }
  @keyframes slideIn{ from{ transform:translateX(30px); opacity:0;} to{ transform:translateX(0); opacity:1;} }
  .toast .t-ic{ width:30px; height:30px; border-radius:8px; background:var(--izin-light); color:var(--izin); display:flex; align-items:center; justify-content:center; flex:none; }
  .toast .t-title{ font-size:13px; font-weight:700; } .toast .t-msg{ font-size:12px; color:var(--text-muted); margin-top:2px; }
  /* Menu Toggle button style */
  .menu-toggle {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    color: var(--text);
    align-items: center;
    justify-content: center;
    padding: 8px;
    border-radius: var(--radius-sm);
    transition: background 0.15s;
  }
  .menu-toggle:hover {
    background: var(--surface-alt);
  }

  /* Overlay for sliding sidebar */
  .sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.4);
    z-index: 90;
    backdrop-filter: blur(2px);
  }

  @media (max-width: 991px) {
    .menu-toggle {
      display: flex;
    }
    .sidebar {
      position: fixed !important;
      top: 0;
      left: 0;
      bottom: 0;
      width: var(--sidebar-w) !important;
      transform: translateX(-100%);
      transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      z-index: 100 !important;
      box-shadow: var(--shadow-lg);
    }
    .sidebar.show {
      transform: translateX(0);
    }
    .sidebar-overlay.show {
      display: block;
    }
    .main {
      margin-left: 0 !important;
    }
    .topbar {
      padding: 16px 20px !important;
    }
    .content {
      padding: 20px 16px !important;
    }
    .stats-grid {
      grid-template-columns: repeat(2, 1fr) !important;
      gap: 12px !important;
    }
    .grid-2 {
      grid-template-columns: 1fr !important;
      gap: 20px !important;
    }
  }

  @media (max-width: 576px) {
    .stats-grid {
      grid-template-columns: 1fr !important;
    }
  }

  /* Responsive Table cards for screens below 576px */
  @media (max-width: 576px) {
    table, thead, tbody, th, td, tr {
      display: block;
    }
    thead {
      display: none;
    }
    tr {
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
      padding: 12px;
      margin-bottom: 12px;
      background: var(--surface);
      box-shadow: var(--shadow-sm);
    }
    td {
      border: none;
      padding: 8px 0;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 13px;
    }
    td::before {
      content: attr(data-label);
      font-weight: 700;
      color: var(--text-faint);
      font-size: 11.5px;
      text-transform: uppercase;
      margin-right: 12px;
    }
    td:first-child {
      display: flex;
      justify-content: flex-start;
      border-bottom: 1px solid var(--border);
      padding-bottom: 10px;
      margin-bottom: 6px;
    }
    td:first-child::before {
      display: none;
    }
  }

  /* Extra adjustments for tiny screens (e.g. 360 x 740 and below) */
  @media (max-width: 360px) {
    .topbar h1 {
      font-size: 17px !important;
    }
    .content {
      padding: 16px 12px !important;
    }
    td {
      font-size: 12px;
    }
    .stat-card b {
      font-size: 22px !important;
    }
  }
</style>
</head>
<body>
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <aside class="sidebar">
    <div class="side-brand"><div class="mark"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 4v16"/></svg></div><span>SIAP<em>QR</em></span></div>
    <nav class="nav-group">
      <div class="label">Menu Wali Kelas</div>
      <a href="dashboard.php" class="nav-item active"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg> Dashboard Kelas</a>
      <a href="../admin/scan_qr.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4" rx=".5"/><rect x="13" y="7" width="4" height="4" rx=".5"/><rect x="7" y="13" width="4" height="4" rx=".5"/><path d="M13 13h4v4h-4z"/></svg> Scan QR Absensi</a>
    </nav>
    <div class="nav-footer">
      <div class="nav-user"><img src="../../assets/img/siswa/default.png" alt=""><div><div class="nu-name"><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></div><div class="nu-role">Wali Kelas <?= htmlspecialchars($nama_kelas); ?></div></div></div>
      <button class="btn-logout" onclick="SIAPModal.confirmLogout('../../actions/logout.php')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg> Keluar</button>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div style="display:flex; align-items:center; gap:8px;">
        <button class="menu-toggle" id="menuToggle"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <div>
          <h1>Dashboard Kelas <?= htmlspecialchars($nama_kelas); ?></h1>
          <div class="sub">Ringkasan kehadiran siswa kelas <?= htmlspecialchars($nama_kelas); ?></div>
        </div>
      </div>
      <div class="topbar-right">
        <?php include '../../includes/live_clock.php'; ?>
        <button class="btn-icon" id="btnNotif">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
          <span class="badge-dot" id="notifCount" style="display:none;">0</span>
        </button>
      </div>
    </header>

    <div class="notif-dropdown" id="notifDropdown">
      <div class="nd-head"><span>Notifikasi</span><button id="btnTandaiSemua">Tandai semua dibaca</button></div>
      <div id="notifList"><div class="nd-empty">Memuat notifikasi...</div></div>
    </div>

    <div class="content">
      <section class="stats-grid">
        <div class="stat-card"><div class="sc-ic" style="background:var(--hadir-light);color:var(--hadir);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg></div><b id="stHadir">0</b><span>Hadir hari ini</span></div>
        <div class="stat-card"><div class="sc-ic" style="background:var(--terlambat-light);color:var(--terlambat);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div><b id="stTerlambat">0</b><span>Terlambat hari ini</span></div>
        <div class="stat-card"><div class="sc-ic" style="background:var(--alpha-light);color:var(--alpha);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg></div><b id="stAlpha">0</b><span>Tanpa keterangan</span></div>
        <div class="stat-card"><div class="sc-ic" style="background:var(--primary-light);color:var(--primary);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10 12 5 2 10l10 5 10-5Z"/></svg></div><b id="stTotal">0</b><span>Total siswa kelas</span></div>
      </section>

      <div class="grid-2">
        <!-- ===== Grafik tren mingguan ===== -->
        <section class="panel">
          <div class="panel-head"><h3>Tren Kehadiran 7 Hari Terakhir</h3></div>
          <!-- Diisi via fetch GET actions/get_rekap_kelas.php?range=7hari (perlu dibuat di sisi PHP) -->
          <div class="bar-chart" id="barChart"></div>
        </section>

        <!-- ===== Distribusi status hari ini ===== -->
        <section class="panel">
          <div class="panel-head"><h3>Status Hari Ini</h3></div>
          <div class="donut-wrap">
            <div class="donut" id="donutChart"><div class="donut-hole"><b id="donutPercent">0%</b><span>Hadir</span></div></div>
            <div class="donut-legend">
              <div class="dl-item"><span class="dl-dot" style="background:var(--hadir);"></span>Hadir</div>
              <div class="dl-item"><span class="dl-dot" style="background:var(--terlambat);"></span>Terlambat</div>
              <div class="dl-item"><span class="dl-dot" style="background:var(--izin);"></span>Izin/Sakit</div>
              <div class="dl-item"><span class="dl-dot" style="background:var(--alpha);"></span>Alpha</div>
            </div>
          </div>
        </section>
      </div>

      <!-- ===== Tabel rekap seluruh siswa kelas ===== -->
      <section class="panel">
        <div class="panel-head"><h3>Rekap Kehadiran Siswa</h3><span style="font-size:11.5px; color:var(--text-faint);">Bulan berjalan</span></div>
        <table>
          <thead><tr><th>Siswa</th><th>Hadir</th><th>Terlambat</th><th>Izin</th><th>Sakit</th><th>Alpha</th><th>Persentase</th></tr></thead>
          <!-- Diisi via fetch GET actions/get_rekap_kelas.php -->
          <tbody id="tabelRekap"><tr><td colspan="7" style="text-align:center; color:var(--text-faint); padding:24px 0;">Memuat data...</td></tr></tbody>
        </table>
      </section>
    </div>
  </main>

  <div class="toast-wrap" id="toastWrap"></div>

<script>
  const btnNotif = document.getElementById('btnNotif');
  const notifDropdown = document.getElementById('notifDropdown');
  btnNotif.addEventListener('click', function(e){ e.stopPropagation(); notifDropdown.classList.toggle('show'); });
  document.addEventListener('click', function(e){ if (!notifDropdown.contains(e.target) && e.target !== btnNotif) notifDropdown.classList.remove('show'); });

  let lastNotifIds = new Set();
  async function muatNotifikasi(isPolling){
    try {
      const res = await fetch('../../actions/get_notifikasi.php');
      const data = await res.json();
      const countEl = document.getElementById('notifCount');
      if (data.unread_count > 0) { countEl.style.display='flex'; countEl.textContent = data.unread_count; } else countEl.style.display='none';
      const listEl = document.getElementById('notifList');
      if (!data.list || data.list.length === 0) { listEl.innerHTML = '<div class="nd-empty">Belum ada notifikasi.</div>'; return; }
      listEl.innerHTML = data.list.map(n => '<div class="notif-item ' + (n.is_read==0?'unread':'') + '" onclick="tandaiDibaca(' + n.id_notifikasi + ')"><div class="ni-ic"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/></svg></div><div><div class="ni-title">' + n.judul + '</div><div class="ni-msg">' + n.pesan + '</div><div class="ni-time">' + n.created_at + '</div></div></div>').join('');
      if (isPolling) data.list.forEach(n => { if (n.is_read==0 && !lastNotifIds.has(n.id_notifikasi)) tampilkanToast(n.judul, n.pesan); });
      lastNotifIds = new Set(data.list.map(n => n.id_notifikasi));
    } catch(err){ console.error(err); }
  }
  async function tandaiDibaca(id){ await fetch('../../actions/tandai_dibaca.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id_notifikasi:id }) }); muatNotifikasi(false); }
  document.getElementById('btnTandaiSemua').addEventListener('click', async function(){ await fetch('../../actions/tandai_dibaca.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ semua:true }) }); muatNotifikasi(false); });
  function tampilkanToast(judul, pesan){
    const wrap = document.getElementById('toastWrap');
    const el = document.createElement('div'); el.className = 'toast';
    el.innerHTML = '<div class="t-ic"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/></svg></div><div><div class="t-title">' + judul + '</div><div class="t-msg">' + pesan + '</div></div>';
    wrap.appendChild(el); setTimeout(() => el.remove(), 5000);
  }

  /* ---------- Statistik ringkas & grafik ---------- */
  // GET actions/get_rekap_kelas.php -> JSON diharapkan:
  // { hadir, terlambat, alpha, total_siswa,
  //   tren_mingguan:[{label:"Sen", persen:92}, ...],
  //   distribusi:{hadir:80, terlambat:10, izin_sakit:7, alpha:3},
  //   rekap_siswa:[{nisn,nama_siswa,foto_siswa,hadir,terlambat,izin,sakit,alpha,persentase}]
  // }
  async function muatRekap(){
    try {
      const res = await fetch('../../actions/get_rekap_kelas.php');
      const data = await res.json();

      document.getElementById('stHadir').textContent = data.hadir ?? 0;
      document.getElementById('stTerlambat').textContent = data.terlambat ?? 0;
      document.getElementById('stAlpha').textContent = data.alpha ?? 0;
      document.getElementById('stTotal').textContent = data.total_siswa ?? 0;

      // Bar chart tren mingguan
      const bc = document.getElementById('barChart');
      const tren = data.tren_mingguan || [];
      if (tren.length === 0) { bc.innerHTML = '<p style="color:var(--text-faint); font-size:12.5px; margin:auto;">Belum ada data tren.</p>'; }
      else {
        bc.innerHTML = tren.map(t => '<div class="bc-col"><div class="bc-bar-wrap"><div class="bc-bar" style="height:' + t.persen + '%;"><span>' + t.persen + '%</span></div></div><div class="bc-label">' + t.label + '</div></div>').join('');
      }

      // Donut distribusi
      const dist = data.distribusi || { hadir:0, terlambat:0, izin_sakit:0, alpha:0 };
      const donut = document.getElementById('donutChart');
      const total = dist.hadir + dist.terlambat + dist.izin_sakit + dist.alpha || 1;
      const p1 = (dist.hadir/total)*100;
      const p2 = p1 + (dist.terlambat/total)*100;
      const p3 = p2 + (dist.izin_sakit/total)*100;
      donut.style.background = 'conic-gradient(var(--hadir) 0% ' + p1 + '%, var(--terlambat) ' + p1 + '% ' + p2 + '%, var(--izin) ' + p2 + '% ' + p3 + '%, var(--alpha) ' + p3 + '% 100%)';
      document.getElementById('donutPercent').textContent = Math.round((dist.hadir/total)*100) + '%';

      // Tabel rekap siswa
      const tbody = document.getElementById('tabelRekap');
      if (!data.rekap_siswa || data.rekap_siswa.length === 0) { tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; color:var(--text-faint); padding:24px 0;">Belum ada data rekap.</td></tr>'; return; }
      tbody.innerHTML = data.rekap_siswa.map(s => '<tr><td data-label="Siswa"><div class="stu-cell"><img src="../../' + s.foto_siswa + '"><div class="name">' + s.nama_siswa + '</div></div></td>' +
        '<td data-label="Hadir"><span class="pill hadir">' + s.hadir + '</span></td><td data-label="Terlambat"><span class="pill terlambat">' + s.terlambat + '</span></td>' +
        '<td data-label="Izin"><span class="pill izin">' + s.izin + '</span></td><td data-label="Sakit"><span class="pill sakit">' + s.sakit + '</span></td><td data-label="Alpha"><span class="pill alpha">' + s.alpha + '</span></td>' +
        '<td data-label="Persentase"><div style="display:flex; align-items:center; gap:8px;"><div class="progress-bar"><div style="width:' + s.persentase + '%;"></div></div><span style="font-size:11.5px; font-weight:600;">' + s.persentase + '%</span></div></td></tr>').join('');
    } catch(err){ console.error('Gagal memuat rekap kelas:', err); }
  }

  // Sidebar toggle behavior
  const menuToggle = document.getElementById("menuToggle");
  const sidebar = document.querySelector(".sidebar");
  const sidebarOverlay = document.getElementById("sidebarOverlay");
  if (menuToggle && sidebar && sidebarOverlay) {
    menuToggle.addEventListener("click", function() {
      sidebar.classList.add("show");
      sidebarOverlay.classList.add("show");
    });
    sidebarOverlay.addEventListener("click", function() {
      sidebar.classList.remove("show");
      sidebarOverlay.classList.remove("show");
    });
  }

  muatNotifikasi(false);
  muatRekap();
  setInterval(() => muatNotifikasi(true), 6000);
  setInterval(muatRekap, 15000);
</script>
<script src="../../assets/js/confirm-modal.js"></script>
</body>
</html>