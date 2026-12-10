<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru_bk') {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Guru BK — SIAP QR</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%234F46E5'><rect x='3' y='3' width='7' height='7' rx='1.5'/><rect x='14' y='3' width='7' height='7' rx='1.5'/><rect x='3' y='14' width='7' height='7' rx='1.5'/><rect x='14' y='14' width='7' height='7' rx='1.5' fill='%232DD4BF'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#F7F8FB; --surface:#FFFFFF; --surface-alt:#F1F3F9; --border:#E4E7F0;
    --text:#1B2140; --text-muted:#6B7280; --text-faint:#9CA3AF;
    --primary:#4F46E5; --primary-dark:#4338CA; --primary-light:#EEF0FF;
    --accent:#14B8A6; --accent-light:#E6FBF6;
    --hadir:#16A34A; --hadir-light:#DCFCE7; --terlambat:#F59E0B; --terlambat-light:#FEF3C7;
    --alpha:#DC2626; --alpha-light:#FEE2E2; --sakit:#8B5CF6; --sakit-light:#EDE9FE;
    --radius:14px; --radius-sm:10px; --shadow-md:0 8px 24px rgba(27,33,64,.08); --shadow-lg:0 24px 48px -12px rgba(27,33,64,.22);
    --font-display:'Plus Jakarta Sans', sans-serif; --font-body:'Inter', sans-serif; --font-mono:'JetBrains Mono', monospace;
    --sidebar-w:248px;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{ font-family:var(--font-body); background:var(--bg); color:var(--text); }
  .sidebar{ position:fixed; top:0; left:0; bottom:0; width:var(--sidebar-w); background:var(--surface); border-right:1px solid var(--border); display:flex; flex-direction:column; padding:22px 16px; z-index:20; }
  .side-brand{ display:flex; align-items:center; gap:10px; padding:0 8px 22px; }
  .side-brand .mark{ width:34px; height:34px; border-radius:9px; background:var(--sakit); display:flex; align-items:center; justify-content:center; }
  .side-brand span{ font-family:var(--font-display); font-weight:800; font-size:15.5px; } .side-brand span em{ color:var(--sakit); font-style:normal; }
  .nav-group{ margin-bottom:18px; } .nav-group .label{ font-size:10.5px; text-transform:uppercase; letter-spacing:.08em; color:var(--text-faint); padding:0 12px; margin-bottom:8px; font-weight:600; }
  .nav-item{ display:flex; align-items:center; gap:11px; padding:10px 12px; border-radius:var(--radius-sm); color:var(--text-muted); text-decoration:none; font-size:13.8px; font-weight:500; margin-bottom:2px; }
  .nav-item:hover{ background:var(--surface-alt); color:var(--text); } .nav-item.active{ background:var(--sakit-light); color:var(--sakit); font-weight:700; }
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

  .grid-2{ display:grid; grid-template-columns:1.4fr 1fr; gap:20px; }
  .panel{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:22px; }
  .panel-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:16px; }
  .panel-head h3{ font-family:var(--font-display); font-size:15px; font-weight:700; }
  .live-tag{ font-size:10.5px; font-family:var(--font-mono); color:var(--accent); background:var(--accent-light); padding:3px 8px; border-radius:99px; display:flex; align-items:center; gap:5px; }
  .live-tag::before{ content:''; width:6px; height:6px; border-radius:50%; background:var(--accent); animation:blink 1.6s infinite; }
  @keyframes blink{ 50%{ opacity:.4; } }

  .filter-row{ display:flex; gap:8px; margin-bottom:14px; }
  .filter-row select, .filter-row input{ padding:8px 12px; border-radius:8px; border:1.5px solid var(--border); background:var(--surface-alt); font-size:12.8px; }

  table{ width:100%; border-collapse:collapse; font-size:13px; }
  th{ text-align:left; padding:9px 10px; color:var(--text-faint); font-weight:600; font-size:11px; text-transform:uppercase; border-bottom:1px solid var(--border); }
  td{ padding:10px; border-bottom:1px solid var(--border); } tr:last-child td{ border-bottom:none; }
  .stu-cell{ display:flex; align-items:center; gap:10px; } .stu-cell img{ width:30px; height:30px; border-radius:8px; object-fit:cover; background:var(--surface-alt); }
  .stu-cell .name{ font-weight:600; font-size:12.8px; } .stu-cell .cls{ font-size:11px; color:var(--text-faint); }
  .pill{ font-size:10.5px; font-weight:700; padding:3px 9px; border-radius:99px; display:inline-block; }
  .pill.hadir{ background:var(--hadir-light); color:var(--hadir); } .pill.terlambat{ background:var(--terlambat-light); color:var(--terlambat); }
  .pill.alpha{ background:var(--alpha-light); color:var(--alpha); }
  .btn-mini{ padding:6px 10px; border-radius:7px; border:1px solid var(--border); background:var(--surface-alt); font-size:11px; font-weight:600; cursor:pointer; }
  .btn-mini:hover{ background:var(--sakit-light); color:var(--sakit); border-color:#DDD6FE; }

  /* Ranking pelanggaran */
  .rank-item{ display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid var(--border); }
  .rank-item:last-child{ border-bottom:none; }
  .rank-item .rk-num{ width:24px; height:24px; border-radius:7px; background:var(--surface-alt); display:flex; align-items:center; justify-content:center; font-family:var(--font-display); font-weight:800; font-size:11.5px; color:var(--text-muted); flex:none; }
  .rank-item img{ width:32px; height:32px; border-radius:8px; object-fit:cover; background:var(--surface-alt); }
  .rank-item .rk-txt{ flex:1; min-width:0; } .rank-item .rk-txt b{ display:block; font-size:12.8px; } .rank-item .rk-txt span{ font-size:11px; color:var(--text-faint); }
  .rank-item .rk-count{ font-family:var(--font-display); font-weight:800; font-size:14px; color:var(--alpha); }

  .btn-primary{ padding:10px 16px; border-radius:var(--radius-sm); border:none; background:var(--sakit); color:#fff; font-weight:700; font-size:13px; cursor:pointer; }
  .btn-primary:hover{ background:#7C3AED; }

  /* Modal pembinaan */
  .modal-overlay{ position:fixed; inset:0; background:rgba(20,22,40,.5); display:none; align-items:center; justify-content:center; z-index:50; padding:20px; }
  .modal-overlay.show{ display:flex; }
  .modal{ width:100%; max-width:460px; background:var(--surface); border-radius:18px; box-shadow:var(--shadow-lg); }
  .modal-head{ display:flex; align-items:center; justify-content:space-between; padding:20px 24px; border-bottom:1px solid var(--border); }
  .modal-head h3{ font-family:var(--font-display); font-size:16px; font-weight:800; }
  .modal-head button{ background:var(--surface-alt); border:none; width:30px; height:30px; border-radius:8px; cursor:pointer; }
  .modal-body{ padding:22px 24px; }
  .field{ margin-bottom:15px; } .field label{ display:block; font-size:12.5px; font-weight:700; margin-bottom:6px; }
  .field input, .field select, .field textarea{ width:100%; padding:10.5px 12px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface-alt); font-family:var(--font-body); font-size:13.3px; outline:none; }
  .field textarea{ resize:vertical; min-height:70px; }
  .field input:focus, .field select:focus, .field textarea:focus{ border-color:var(--sakit); background:#fff; }
  .modal-foot{ display:flex; gap:10px; justify-content:flex-end; padding:18px 24px; border-top:1px solid var(--border); }
  .btn-ghost{ padding:10px 18px; border-radius:var(--radius-sm); border:1px solid var(--border); background:var(--surface); font-weight:600; font-size:13.5px; cursor:pointer; }

  .toast-wrap{ position:fixed; top:20px; right:20px; z-index:100; display:flex; flex-direction:column; gap:10px; }
  .toast{ min-width:300px; background:var(--surface); border:1px solid var(--border); border-left:4px solid var(--sakit); border-radius:10px; box-shadow:var(--shadow-md); padding:13px 15px; display:flex; gap:11px; animation:slideIn .3s ease; }
  @keyframes slideIn{ from{ transform:translateX(30px); opacity:0;} to{ transform:translateX(0); opacity:1;} }
  .toast .t-ic{ width:30px; height:30px; border-radius:8px; background:var(--sakit-light); color:var(--sakit); display:flex; align-items:center; justify-content:center; flex:none; }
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
    <div class="side-brand"><div class="mark"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg></div><span>SIAP<em>QR</em></span></div>
    <nav class="nav-group">
      <div class="label">Menu Guru BK</div>
      <a href="dashboard.php" class="nav-item active"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg> Pantau Kehadiran</a>
      <a href="pembinaan.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 15h6M9 11h6"/></svg> Data Pembinaan</a>
      <a href="../admin/scan_qr.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4" rx=".5"/><rect x="13" y="7" width="4" height="4" rx=".5"/><rect x="7" y="13" width="4" height="4" rx=".5"/><path d="M13 13h4v4h-4z"/></svg> Scan QR Absensi</a>
    </nav>
    <div class="nav-footer">
      <div class="nav-user"><img src="../../assets/img/siswa/default.png" alt=""><div><div class="nu-name"><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></div><div class="nu-role">Guru BK</div></div></div>
      <button class="btn-logout" onclick="SIAPModal.confirmLogout('../../actions/logout.php')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg> Keluar</button>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div style="display:flex; align-items:center; gap:8px;">
        <button class="menu-toggle" id="menuToggle"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <div><h1>Pantau Kehadiran</h1><div class="sub">Kehadiran dan pelanggaran siswa hari ini</div></div>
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
        <div class="stat-card"><div class="sc-ic" style="background:var(--alpha-light);color:var(--alpha);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg></div><b id="stAlpha">0</b><span>Alpha hari ini</span></div>
        <div class="stat-card"><div class="sc-ic" style="background:var(--sakit-light);color:var(--sakit);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg></div><b id="stPembinaan">0</b><span>Sesi pembinaan bulan ini</span></div>
      </section>

      <div class="grid-2">
        <!-- ===== Monitoring live absensi ===== -->
        <section class="panel">
          <div class="panel-head"><h3>Aktivitas Absensi</h3><span class="live-tag">Live</span></div>
          <div class="filter-row">
            <select id="filterStatus"><option value="">Semua Status</option><option value="terlambat">Terlambat</option><option value="alpha">Alpha</option><option value="hadir">Hadir</option></select>
            <input type="text" id="searchSiswa" placeholder="Cari nama siswa...">
          </div>
          <table>
            <thead><tr><th>Siswa</th><th>Jam</th><th>Status</th><th></th></tr></thead>
            <!-- Diisi via AJAX polling actions/get_live_absensi.php setiap 5-10 detik -->
            <tbody id="tabelMonitoring"><tr><td colspan="4" style="text-align:center; color:var(--text-faint); padding:24px 0;">Memuat data...</td></tr></tbody>
          </table>
        </section>

        <!-- ===== Ranking pelanggaran ===== -->
        <section class="panel">
          <div class="panel-head"><h3>Tingkat Pelanggaran</h3><span style="font-size:11.5px; color:var(--text-faint);">30 hari terakhir</span></div>
          <!-- Diisi via fetch GET actions/get_ranking_pelanggaran.php (perlu dibuat di sisi PHP) -->
          <div id="rankingList"><p style="text-align:center; color:var(--text-faint); font-size:12.5px; padding:20px 0;">Memuat data...</p></div>
        </section>
      </div>
    </div>
  </main>

  <!-- ===== Modal catat pembinaan ===== -->
  <div class="modal-overlay" id="modalOverlay">
    <div class="modal">
      <div class="modal-head"><h3>Catat Pembinaan Siswa</h3><button id="btnCloseModal"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
      <!-- Submit -> actions/simpan_pembinaan.php (perlu dibuat di sisi PHP, insert ke tabel pembinaan_bk) -->
      <form id="formPembinaan">
        <div class="modal-body">
          <input type="hidden" name="nisn" id="pembinaanNisn">
          <div class="field"><label>Siswa</label><input type="text" id="pembinaanNamaSiswa" disabled></div>
          <div class="field"><label>Tanggal Pembinaan</label><input type="date" name="tanggal_pembinaan" required></div>
          <div class="field"><label>Catatan Pembinaan</label><textarea name="catatan_pembinaan" placeholder="Tulis hasil konseling atau catatan siswa..." required></textarea></div>
          <div class="field"><label>Tindakan</label><textarea name="tindakan" placeholder="Tulis tindakan atau rencana tindak lanjut..." required></textarea></div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn-ghost" id="btnBatal">Batal</button>
          <button type="submit" class="btn-primary">Simpan Catatan</button>
        </div>
      </form>
    </div>
  </div>

  <div class="toast-wrap" id="toastWrap"></div>

<script>
  /* ---------- Dropdown notifikasi ---------- */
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
      <button class="menu-toggle" id="menuToggle"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
      <div><h1>Pantau Kehadiran</h1><div class="sub">Kehadiran dan pelanggaran siswa hari ini</div></div>
      <div style="display:flex; gap:14px;">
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
        <div class="stat-card"><div class="sc-ic" style="background:var(--alpha-light);color:var(--alpha);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg></div><b id="stAlpha">0</b><span>Alpha hari ini</span></div>
        <div class="stat-card"><div class="sc-ic" style="background:var(--sakit-light);color:var(--sakit);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg></div><b id="stPembinaan">0</b><span>Sesi pembinaan bulan ini</span></div>
      </section>

      <div class="grid-2">
        <!-- ===== Monitoring live absensi ===== -->
        <section class="panel">
          <div class="panel-head"><h3>Aktivitas Absensi</h3><span class="live-tag">Live</span></div>
          <div class="filter-row">
            <select id="filterStatus"><option value="">Semua Status</option><option value="terlambat">Terlambat</option><option value="alpha">Alpha</option><option value="hadir">Hadir</option></select>
            <input type="text" id="searchSiswa" placeholder="Cari nama siswa...">
          </div>
          <table>
            <thead><tr><th>Siswa</th><th>Jam</th><th>Status</th><th></th></tr></thead>
            <!-- Diisi via AJAX polling actions/get_live_absensi.php setiap 5-10 detik -->
            <tbody id="tabelMonitoring"><tr><td colspan="4" style="text-align:center; color:var(--text-faint); padding:24px 0;">Memuat data...</td></tr></tbody>
          </table>
        </section>

        <!-- ===== Ranking pelanggaran ===== -->
        <section class="panel">
          <div class="panel-head"><h3>Tingkat Pelanggaran</h3><span style="font-size:11.5px; color:var(--text-faint);">30 hari terakhir</span></div>
          <!-- Diisi via fetch GET actions/get_ranking_pelanggaran.php (perlu dibuat di sisi PHP) -->
          <div id="rankingList"><p style="text-align:center; color:var(--text-faint); font-size:12.5px; padding:20px 0;">Memuat data...</p></div>
        </section>
      </div>
    </div>
  </main>

  <!-- ===== Modal catat pembinaan ===== -->
  <div class="modal-overlay" id="modalOverlay">
    <div class="modal">
      <div class="modal-head"><h3>Catat Pembinaan Siswa</h3><button id="btnCloseModal"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
      <!-- Submit -> actions/simpan_pembinaan.php (perlu dibuat di sisi PHP, insert ke tabel pembinaan_bk) -->
      <form id="formPembinaan">
        <div class="modal-body">
          <input type="hidden" name="nisn" id="pembinaanNisn">
          <div class="field"><label>Siswa</label><input type="text" id="pembinaanNamaSiswa" disabled></div>
          <div class="field"><label>Tanggal Pembinaan</label><input type="date" name="tanggal_pembinaan" required></div>
          <div class="field"><label>Catatan Pembinaan</label><textarea name="catatan_pembinaan" placeholder="Tulis hasil konseling atau catatan siswa..." required></textarea></div>
          <div class="field"><label>Tindakan</label><textarea name="tindakan" placeholder="Tulis tindakan atau rencana tindak lanjut..." required></textarea></div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn-ghost" id="btnBatal">Batal</button>
          <button type="submit" class="btn-primary">Simpan Catatan</button>
        </div>
      </form>
    </div>
  </div>

  <div class="toast-wrap" id="toastWrap"></div>

<script>
  /* ---------- Dropdown notifikasi ---------- */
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
  function convertTimeToLocal(timeStr) {
    if (!timeStr || timeStr === '--:--:--') return timeStr;
    return timeStr;
  }

  /* ---------- Monitoring live absensi ---------- */
  // GET actions/get_live_absensi.php?status=&search= -> JSON: { hadir, terlambat, alpha, riwayat:[{nisn,nama_siswa,nama_kelas,jam_masuk,status,foto_siswa}] }
  async function muatMonitoring(){
    try {
      const status = document.getElementById('filterStatus').value;
      const search = document.getElementById('searchSiswa').value;
      const params = new URLSearchParams({ status, search });
      const res = await fetch('../../actions/get_live_absensi.php?' + params.toString());
      const data = await res.json();
      document.getElementById('stHadir').textContent = data.hadir ?? 0;
      document.getElementById('stTerlambat').textContent = data.terlambat ?? 0;
      document.getElementById('stAlpha').textContent = data.alpha ?? 0;
      const tbody = document.getElementById('tabelMonitoring');
      if (!data.riwayat || data.riwayat.length === 0) { tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:var(--text-faint); padding:24px 0;">Tidak ada aktivitas.</td></tr>'; return; }
      tbody.innerHTML = data.riwayat.map(r => '<tr><td data-label="Siswa"><div class="stu-cell"><img src="' + (r.foto_siswa ? '../../' + r.foto_siswa : '../../assets/img/siswa/default.png') + '"><div><div class="name">' + r.nama_siswa + '</div><div class="cls">' + (r.nama_kelas||'-') + '</div></div></div></td>' +
        '<td data-label="Jam">' + convertTimeToLocal(r.jam_masuk) + '</td><td data-label="Status"><span class="pill ' + r.status + '">' + r.status.charAt(0).toUpperCase()+r.status.slice(1) + '</span></td>' +
        '<td data-label="Aksi"><button class="btn-mini" onclick=\'bukaModalPembinaan("' + r.nisn + '", "' + r.nama_siswa + '")\'>Catat BK</button></td></tr>').join('');
    } catch(err){ console.error(err); }
  }
  document.getElementById('filterStatus').addEventListener('change', muatMonitoring);
  document.getElementById('searchSiswa').addEventListener('input', muatMonitoring);

  // GET actions/get_ranking_pelanggaran.php -> JSON: [{nisn, nama_siswa, nama_kelas, foto_siswa, jumlah_pelanggaran}]
  async function muatRanking(){
    const wrap = document.getElementById('rankingList');
    try {
      const res = await fetch('../../actions/get_ranking_pelanggaran.php');
      const list = await res.json();
      if (!list || list.length === 0) { wrap.innerHTML = '<p style="text-align:center; color:var(--text-faint); font-size:12.5px; padding:20px 0;">Tidak ada data pelanggaran.</p>'; return; }
      wrap.innerHTML = list.map((s,i) => '<div class="rank-item"><div class="rk-num">' + (i+1) + '</div><img src="' + (s.foto_siswa||'../../assets/img/siswa/default.png') + '"><div class="rk-txt"><b>' + s.nama_siswa + '</b><span>' + (s.nama_kelas||'-') + '</span></div><div class="rk-count">' + s.jumlah_pelanggaran + 'x</div></div>').join('');
    } catch(err){ wrap.innerHTML = '<p style="text-align:center; color:var(--text-faint); font-size:12.5px; padding:20px 0;">Gagal memuat data.</p>'; }
  }

  /* ---------- Modal pembinaan ---------- */
  const modalOverlay = document.getElementById('modalOverlay');
  function bukaModalPembinaan(nisn, nama){
    document.getElementById('formPembinaan').reset();
    document.getElementById('pembinaanNisn').value = nisn;
    document.getElementById('pembinaanNamaSiswa').value = nama;
    modalOverlay.classList.add('show');
  }
  document.getElementById('btnCloseModal').addEventListener('click', () => modalOverlay.classList.remove('show'));
  document.getElementById('btnBatal').addEventListener('click', () => modalOverlay.classList.remove('show'));

  document.getElementById('formPembinaan').addEventListener('submit', async function(e){
    e.preventDefault();
    try {
      const formData = new FormData(this);
      const res = await fetch('../../actions/simpan_pembinaan.php', { method:'POST', body: formData });
      const data = await res.json();
      if (data.success) {
        modalOverlay.classList.remove('show');
        muatRanking();
        SIAPModal.alert({
          title: 'Catatan Tersimpan',
          message: 'Catatan pembinaan berhasil disimpan.',
          type: 'success'
        });
      } else {
        SIAPModal.alert({
          title: 'Gagal Menyimpan',
          message: data.message || 'Gagal menyimpan catatan pembinaan.',
          type: 'danger',
          icon: 'warning'
        });
      }
    } catch(err){
      SIAPModal.alert({
        title: 'Koneksi Bermasalah',
        message: 'Koneksi terputus. Coba lagi beberapa saat.',
        type: 'danger',
        icon: 'warning'
      });
    }
  });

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
  muatMonitoring();
  muatRanking();
  setInterval(() => muatNotifikasi(true), 6000);
  setInterval(muatMonitoring, 7000);
</script>
<script src="../../assets/js/confirm-modal.js"></script>
</body>
</html>