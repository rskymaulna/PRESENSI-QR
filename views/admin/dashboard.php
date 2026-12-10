<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
require_once '../../config/database.php';
require_once '../../includes/pengaturan_waktu.php';
$pengaturan_waktu = apply_pengaturan_timezone($conn);
$val_batas_hadir     = substr($pengaturan_waktu['batas_hadir'], 0, 5);
$val_batas_toleransi = substr($pengaturan_waktu['batas_toleransi'], 0, 5);
$val_zona_waktu      = $pengaturan_waktu['zona_waktu'];
list($hadir_jam, $hadir_menit) = explode(':', $val_batas_hadir);
list($tol_jam, $tol_menit)     = explode(':', $val_batas_toleransi);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin — SIAP QR</title>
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
    --izin:#0EA5E9; --izin-light:#E0F2FE; --sakit:#8B5CF6; --sakit-light:#EDE9FE;
    --alpha:#DC2626; --alpha-light:#FEE2E2;
    --radius:14px; --radius-sm:10px;
    --shadow-sm:0 1px 2px rgba(27,33,64,.06); --shadow-md:0 8px 24px rgba(27,33,64,.08);
    --font-display:'Plus Jakarta Sans', sans-serif; --font-body:'Inter', sans-serif; --font-mono:'JetBrains Mono', monospace;
    --sidebar-w:248px;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{ font-family:var(--font-body); background:var(--bg); color:var(--text); }

  /* ================= SIDEBAR ================= */
  .sidebar{
    position:fixed; top:0; left:0; bottom:0; width:var(--sidebar-w); background:var(--surface);
    border-right:1px solid var(--border); display:flex; flex-direction:column; padding:22px 16px; z-index:20;
  }
  .side-brand{ display:flex; align-items:center; gap:10px; padding:0 8px 22px; }
  .side-brand .mark{ width:34px; height:34px; border-radius:9px; background:var(--primary); display:flex; align-items:center; justify-content:center; flex:none; }
  .side-brand span{ font-family:var(--font-display); font-weight:800; font-size:15.5px; }
  .side-brand span em{ color:var(--primary); font-style:normal; }

  .nav-group{ margin-bottom:18px; }
  .nav-group .label{ font-size:10.5px; text-transform:uppercase; letter-spacing:.08em; color:var(--text-faint); padding:0 12px; margin-bottom:8px; font-weight:600; }
  .nav-item{
    display:flex; align-items:center; gap:11px; padding:10px 12px; border-radius:var(--radius-sm); color:var(--text-muted);
    text-decoration:none; font-size:13.8px; font-weight:500; margin-bottom:2px; transition:background .15s, color .15s;
  }
  .nav-item svg{ flex:none; }
  .nav-item:hover{ background:var(--surface-alt); color:var(--text); }
  .nav-item.active{ background:var(--primary-light); color:var(--primary-dark); font-weight:700; }
  .nav-footer{ margin-top:auto; padding:14px 12px; border-top:1px solid var(--border); }
  .nav-user{ display:flex; align-items:center; gap:10px; }
  .nav-user img{ width:36px; height:36px; border-radius:10px; object-fit:cover; background:var(--surface-alt); }
  .nav-user .nu-name{ font-size:13px; font-weight:700; }
  .nav-user .nu-role{ font-size:11px; color:var(--text-faint); }
  .btn-logout{ margin-top:12px; width:100%; padding:9px; border-radius:var(--radius-sm); border:1px solid var(--border); background:var(--surface); color:var(--text-muted); font-size:12.5px; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:7px; }
  .btn-logout:hover{ background:var(--alpha-light); color:var(--alpha); border-color:#FCA5A5; }

  /* ================= MAIN ================= */
  .main{ margin-left:var(--sidebar-w); min-height:100vh; }
  .topbar{ position:sticky; top:0; z-index:10; background:rgba(247,248,251,.85); backdrop-filter:blur(8px); border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; padding:16px 32px; }
  .topbar h1{ font-family:var(--font-display); font-size:19px; font-weight:800; }
  .topbar .sub{ font-size:12.5px; color:var(--text-faint); margin-top:2px; }
  .topbar-right{ display:flex; align-items:center; gap:14px; }

  .btn-icon{ position:relative; width:38px; height:38px; border-radius:10px; background:var(--surface); border:1px solid var(--border); display:flex; align-items:center; justify-content:center; cursor:pointer; color:var(--text-muted); }
  .btn-icon:hover{ background:var(--surface-alt); }
  .badge-dot{ position:absolute; top:-4px; right:-4px; min-width:16px; height:16px; padding:0 3px; border-radius:99px; background:var(--alpha); color:#fff; font-size:9.5px; font-weight:700; display:flex; align-items:center; justify-content:center; border:2px solid var(--surface); }

  /* Dropdown notifikasi */
  .notif-dropdown{ position:absolute; top:56px; right:32px; width:360px; max-height:420px; overflow-y:auto; background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); box-shadow:var(--shadow-md); display:none; z-index:30; }
  .notif-dropdown.show{ display:block; }
  .notif-dropdown .nd-head{ padding:14px 16px; border-bottom:1px solid var(--border); font-family:var(--font-display); font-weight:700; font-size:13.5px; display:flex; justify-content:space-between; align-items:center; }
  .notif-dropdown .nd-head button{ background:none; border:none; color:var(--primary); font-size:12px; font-weight:600; cursor:pointer; }
  .notif-item{ display:flex; gap:11px; padding:12px 16px; border-bottom:1px solid var(--border); cursor:pointer; }
  .notif-item:hover{ background:var(--surface-alt); }
  .notif-item.unread{ background:var(--primary-light); }
  .notif-item .ni-ic{ width:32px; height:32px; border-radius:9px; background:var(--accent-light); color:var(--accent); display:flex; align-items:center; justify-content:center; flex:none; }
  .notif-item .ni-title{ font-size:13px; font-weight:700; }
  .notif-item .ni-msg{ font-size:12px; color:var(--text-muted); margin-top:2px; line-height:1.4; }
  .notif-item .ni-time{ font-size:10.5px; color:var(--text-faint); margin-top:4px; font-family:var(--font-mono); }
  .nd-empty{ padding:36px 16px; text-align:center; color:var(--text-faint); font-size:12.5px; }

  .content{ padding:26px 32px 48px; }

  /* ================= WIDGETS ================= */
  .stats-grid{ display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
  .stat-card{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:18px 20px; }
  .stat-card .sc-top{ display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; }
  .stat-card .sc-ic{ width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; }
  .stat-card .sc-trend{ font-size:11.5px; font-weight:700; padding:3px 8px; border-radius:99px; }
  .stat-card .sc-trend.up{ background:var(--hadir-light); color:var(--hadir); }
  .stat-card .sc-trend.down{ background:var(--alpha-light); color:var(--alpha); }
  .stat-card b{ display:block; font-family:var(--font-display); font-size:26px; font-weight:800; }
  .stat-card span{ font-size:12.5px; color:var(--text-muted); }

  .grid-2{ display:grid; grid-template-columns:1.5fr 1fr; gap:20px; }
  .panel{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:22px; }
  .panel-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:18px; }
  .panel-head h3{ font-family:var(--font-display); font-size:15px; font-weight:700; }
  .panel-head a{ font-size:12.5px; color:var(--primary); text-decoration:none; font-weight:600; }

  table{ width:100%; border-collapse:collapse; font-size:13px; }
  th{ text-align:left; padding:9px 10px; color:var(--text-faint); font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.04em; border-bottom:1px solid var(--border); }
  td{ padding:11px 10px; border-bottom:1px solid var(--border); }
  tr:last-child td{ border-bottom:none; }
  .stu-cell{ display:flex; align-items:center; gap:10px; }
  .stu-cell img{ width:32px; height:32px; border-radius:8px; object-fit:cover; background:var(--surface-alt); }
  .stu-cell .name{ font-weight:600; }
  .stu-cell .cls{ font-size:11.5px; color:var(--text-faint); }
  .pill{ font-size:11px; font-weight:700; padding:4px 10px; border-radius:99px; display:inline-block; }
  .pill.hadir{ background:var(--hadir-light); color:var(--hadir); }
  .pill.terlambat{ background:var(--terlambat-light); color:var(--terlambat); }
  .pill.izin{ background:var(--izin-light); color:var(--izin); }
  .pill.sakit{ background:var(--sakit-light); color:var(--sakit); }
  .pill.alpha{ background:var(--alpha-light); color:var(--alpha); }

  .quick-list a{ display:flex; align-items:center; gap:12px; padding:12px; border-radius:var(--radius-sm); text-decoration:none; color:var(--text); border:1px solid var(--border); margin-bottom:10px; transition:border-color .15s, background .15s; }
  .quick-list a:hover{ border-color:var(--primary); background:var(--primary-light); }
  .quick-list .qi-ic{ width:36px; height:36px; border-radius:9px; background:var(--surface-alt); display:flex; align-items:center; justify-content:center; flex:none; }
  .quick-list .qi-txt b{ display:block; font-size:13px; }
  .quick-list .qi-txt span{ font-size:11.5px; color:var(--text-faint); }

  /* ===== Pengaturan Waktu Presensi ===== */
  .time-settings-panel{ margin-top:20px; }
  .time-head-wrap{ display:flex; align-items:center; gap:12px; }
  .time-head-ic{ width:38px; height:38px; border-radius:10px; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; flex:none; }
  .time-head-sub{ font-size:12px; color:var(--text-faint); margin-top:2px; }
  .time-form-grid{ display:grid; grid-template-columns:repeat(3, 1fr) auto; gap:14px; align-items:end; }
  .tf-field label{ display:flex; align-items:center; gap:6px; font-size:12px; font-weight:700; color:var(--text); margin-bottom:6px; }
  .tf-field input, .tf-field select{
    width:100%; height:42px; padding:0 12px; border-radius:var(--radius-sm); border:1.5px solid var(--border);
    background:var(--surface-alt); font-size:13.5px; font-family:var(--font-mono); color:var(--text); outline:none;
    transition:border-color .15s, background .15s, box-shadow .15s;
  }
  .tf-field select{ font-family:var(--font-body); font-weight:600; cursor:pointer; }
  .tf-field input:focus, .tf-field select:focus{ border-color:var(--primary); background:#fff; box-shadow:0 0 0 3px var(--primary-light); }
  .time-picker-24{ display:flex; align-items:center; gap:6px; }
  .time-picker-24 select{
    flex:1; height:42px; padding:0 8px; border-radius:var(--radius-sm); border:1.5px solid var(--border);
    background:var(--surface-alt); font-family:var(--font-mono); font-size:14px; font-weight:700; color:var(--text);
    text-align:center; cursor:pointer; outline:none; transition:border-color .15s, background .15s, box-shadow .15s;
  }
  .time-picker-24 select:focus{ border-color:var(--primary); background:#fff; box-shadow:0 0 0 3px var(--primary-light); }
  .time-picker-24 .tp-sep{ font-family:var(--font-mono); font-weight:800; font-size:16px; color:var(--text-muted); user-select:none; }
  .time-preview-bar{
    margin-top:14px; padding:11px 14px; border-radius:var(--radius-sm); background:var(--surface-alt);
    border:1px dashed var(--border); display:flex; align-items:center; justify-content:space-between;
    flex-wrap:wrap; gap:10px; font-size:12.5px; color:var(--text-muted);
  }
  .time-preview-bar .tp-chips{ display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
  .tf-hint{ font-size:11px; color:var(--text-faint); margin-top:5px; }
  .btn-save-time{
    height:42px; padding:0 20px; border-radius:var(--radius-sm); border:none; background:var(--primary); color:#fff;
    font-family:var(--font-display); font-weight:700; font-size:13px; cursor:pointer; white-space:nowrap;
    display:inline-flex; align-items:center; justify-content:center; gap:7px; transition:background .15s, transform .1s;
  }
  .btn-save-time:hover{ background:var(--primary-dark); }
  .btn-save-time:active{ transform:scale(.98); }
  .btn-save-time:disabled{ opacity:.65; cursor:not-allowed; }
  @media (max-width: 900px){
    .time-form-grid{ grid-template-columns:1fr 1fr; }
    .btn-save-time{ grid-column:1 / -1; width:100%; }
  }
  @media (max-width: 576px){
    .time-form-grid{ grid-template-columns:1fr; }
  }

  .toast-wrap{ position:fixed; top:20px; right:20px; z-index:100; display:flex; flex-direction:column; gap:10px; }
  .toast{ min-width:300px; background:var(--surface); border:1px solid var(--border); border-left:4px solid var(--accent); border-radius:10px; box-shadow:var(--shadow-md); padding:13px 15px; display:flex; gap:11px; animation:slideIn .3s ease; }
  @keyframes slideIn{ from{ transform:translateX(30px); opacity:0;} to{ transform:translateX(0); opacity:1;} }
  .toast .t-ic{ width:30px; height:30px; border-radius:8px; background:var(--accent-light); color:var(--accent); display:flex; align-items:center; justify-content:center; flex:none; }
  .toast .t-title{ font-size:13px; font-weight:700; }
  .toast .t-msg{ font-size:12px; color:var(--text-muted); margin-top:2px; }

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

  <!-- ============ SIDEBAR ============ -->
  <aside class="sidebar">
    <div class="side-brand">
      <div class="mark"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg></div>
      <span>SIAP<em>QR</em></span>
    </div>

    <nav class="nav-group">
      <div class="label">Menu Utama</div>
      <a href="dashboard.php" class="nav-item active"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg> Dashboard</a>
      <a href="data_siswa.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg> Data Siswa</a>
      <a href="data_kelas.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 4v16"/></svg> Data Kelas</a>
      <a href="data_user.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg> Data Pengguna</a>
      <a href="cetak_kartu.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg> Cetak Kartu</a>
      <a href="scan_qr.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4" rx=".5"/><rect x="13" y="7" width="4" height="4" rx=".5"/><rect x="7" y="13" width="4" height="4" rx=".5"/><path d="M13 13h4v4h-4z"/></svg> Scan QR Absensi</a>
    </nav>

    <div class="nav-footer">
      <div class="nav-user">
        <img src="../../assets/img/siswa/default.png" alt="">
        <div><div class="nu-name"><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></div><div class="nu-role">Administrator</div></div>
      </div>
      <button class="btn-logout" onclick="SIAPModal.confirmLogout('../../actions/logout.php')">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg> Keluar
      </button>
    </div>
  </aside>

  <!-- ============ MAIN ============ -->
  <main class="main">
    <header class="topbar">
      <div style="display:flex; align-items:center;">
        <button class="menu-toggle" id="menuToggle"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <div>
          <h1>Dashboard</h1>
          <div class="sub">Ringkasan kehadiran siswa hari ini</div>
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

    <!-- Dropdown notifikasi: diisi via AJAX polling actions/get_notifikasi.php -->
    <div class="notif-dropdown" id="notifDropdown">
      <div class="nd-head"><span>Notifikasi</span><button id="btnTandaiSemua">Tandai semua dibaca</button></div>
      <div id="notifList"><div class="nd-empty">Memuat notifikasi...</div></div>
    </div>

    <div class="content">
      <!-- ===== Statistik ===== -->
      <section class="stats-grid" id="statsGrid">
        <div class="stat-card">
          <div class="sc-top"><div class="sc-ic" style="background:var(--hadir-light);color:var(--hadir);"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg></div></div>
          <b id="totalHadir">0</b><span>Hadir hari ini</span>
        </div>
        <div class="stat-card">
          <div class="sc-top"><div class="sc-ic" style="background:var(--terlambat-light);color:var(--terlambat);"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div></div>
          <b id="totalTerlambat">0</b><span>Terlambat hari ini</span>
        </div>
        <div class="stat-card">
          <div class="sc-top"><div class="sc-ic" style="background:var(--alpha-light);color:var(--alpha);"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg></div></div>
          <b id="totalAlpha">0</b><span>Tanpa keterangan</span>
        </div>
        <div class="stat-card">
          <div class="sc-top"><div class="sc-ic" style="background:var(--primary-light);color:var(--primary);"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg></div></div>
          <b id="totalSiswa">0</b><span>Total siswa terdaftar</span>
        </div>
      </section>

      <div class="grid-2">
        <!-- ===== Tabel absensi terbaru ===== -->
        <section class="panel">
          <div class="panel-head"><h3>Absensi Terbaru</h3></div>
          <table>
            <thead><tr><th>Siswa</th><th>Kelas</th><th>Jam Masuk</th><th>Status</th></tr></thead>
            <tbody id="tabelAbsensi">
              <tr><td colspan="4" style="text-align:center; color:var(--text-faint); padding:24px 0;">Memuat data...</td></tr>
            </tbody>
          </table>
        </section>

        <!-- ===== Akses cepat ===== -->
        <section class="panel">
          <div class="panel-head"><h3>Akses Cepat</h3></div>
          <div class="quick-list">
            <a href="scan_qr.php"><span class="qi-ic" style="background:var(--accent-light);"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4" rx=".5"/><rect x="13" y="7" width="4" height="4" rx=".5"/><rect x="7" y="13" width="4" height="4" rx=".5"/></svg></span><span class="qi-txt"><b>Scan QR Absensi</b><span>Buka kamera pemindai kehadiran siswa</span></span></a>
            <a href="data_siswa.php"><span class="qi-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg></span><span class="qi-txt"><b>Tambah Siswa Baru</b><span>Tambah siswa dan buat kode QR</span></span></a>
            <a href="data_kelas.php"><span class="qi-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/></svg></span><span class="qi-txt"><b>Kelola Kelas</b><span>Atur kelas & wali kelas</span></span></a>
            <a href="cetak_kartu.php"><span class="qi-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2"><rect x="2" y="6" width="20" height="14" rx="2"/></svg></span><span class="qi-txt"><b>Cetak Kartu Siswa</b><span>Unduh kartu absensi siap cetak</span></span></a>
            <a href="data_user.php"><span class="qi-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2"><circle cx="12" cy="8" r="4"/></svg></span><span class="qi-txt"><b>Tambah Akun Pengguna</b><span>Guru BK, Wali Kelas, Orang Tua</span></span></a>
          </div>
        </section>
      </div>

      <!-- ===== Pengaturan Waktu Presensi ===== -->
      <section class="panel time-settings-panel">
        <div class="panel-head">
          <div class="time-head-wrap">
            <div class="time-head-ic">
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <div>
              <h3>Pengaturan Waktu Presensi</h3>
              <div class="time-head-sub">Atur batas jam hadir, toleransi keterlambatan, dan zona waktu sekolah</div>
            </div>
          </div>
          <span class="pill hadir" id="badgeWaktuAktif"><?= htmlspecialchars($val_batas_hadir); ?> · <?= htmlspecialchars($val_batas_toleransi); ?> <?= htmlspecialchars($val_zona_waktu); ?></span>
        </div>

        <form id="formPengaturanWaktu">
          <input type="hidden" id="inputBatasHadir" name="batas_hadir" value="<?= htmlspecialchars($val_batas_hadir); ?>">
          <input type="hidden" id="inputBatasToleransi" name="batas_toleransi" value="<?= htmlspecialchars($val_batas_toleransi); ?>">

          <div class="time-form-grid">
            <div class="tf-field">
              <label for="hadirJam">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--hadir)" stroke-width="2.2"><path d="M20 6 9 17l-5-5"/></svg>
                Batas Jam Hadir
              </label>
              <div class="time-picker-24">
                <select id="hadirJam" aria-label="Jam akhir hadir">
                  <?php for ($h = 0; $h <= 23; $h++): $hh = sprintf('%02d', $h); ?>
                    <option value="<?= $hh; ?>" <?= $hadir_jam === $hh ? 'selected' : ''; ?>><?= $hh; ?></option>
                  <?php endfor; ?>
                </select>
                <span class="tp-sep">.</span>
                <select id="hadirMenit" aria-label="Menit akhir hadir">
                  <?php for ($m = 0; $m <= 59; $m++): $mm = sprintf('%02d', $m); ?>
                    <option value="<?= $mm; ?>" <?= $hadir_menit === $mm ? 'selected' : ''; ?>><?= $mm; ?></option>
                  <?php endfor; ?>
                </select>
              </div>
              <div class="tf-hint">Masuk hingga jam ini dihitung <b>Hadir</b></div>
            </div>

            <div class="tf-field">
              <label for="tolJam">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--terlambat)" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                Batas Jam Terlambat
              </label>
              <div class="time-picker-24">
                <select id="tolJam" aria-label="Jam batas toleransi">
                  <?php for ($h = 0; $h <= 23; $h++): $hh = sprintf('%02d', $h); ?>
                    <option value="<?= $hh; ?>" <?= $tol_jam === $hh ? 'selected' : ''; ?>><?= $hh; ?></option>
                  <?php endfor; ?>
                </select>
                <span class="tp-sep">.</span>
                <select id="tolMenit" aria-label="Menit batas toleransi">
                  <?php for ($m = 0; $m <= 59; $m++): $mm = sprintf('%02d', $m); ?>
                    <option value="<?= $mm; ?>" <?= $tol_menit === $mm ? 'selected' : ''; ?>><?= $mm; ?></option>
                  <?php endfor; ?>
                </select>
              </div>
              <div class="tf-hint">Lewat jam ini otomatis <b>Alpha</b></div>
            </div>

            <div class="tf-field">
              <label for="inputZonaWaktu">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                Zona Waktu
              </label>
              <select id="inputZonaWaktu" name="zona_waktu" required>
                <option value="WIB" <?= $val_zona_waktu === 'WIB' ? 'selected' : ''; ?>>WIB (Waktu Indonesia Barat)</option>
                <option value="WITA" <?= $val_zona_waktu === 'WITA' ? 'selected' : ''; ?>>WITA (Waktu Indonesia Tengah)</option>
                <option value="WIT" <?= $val_zona_waktu === 'WIT' ? 'selected' : ''; ?>>WIT (Waktu Indonesia Timur)</option>
              </select>
              <div class="tf-hint">Acuan jam scan &amp; laporan</div>
            </div>

            <div class="tf-field">
              <button type="submit" class="btn-save-time" id="btnSimpanWaktu">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                Simpan Waktu
              </button>
              <div class="tf-hint">&nbsp;</div>
            </div>
          </div>

          <div class="time-preview-bar" id="timePreviewBar">
            <span><b>Ringkasan Aturan:</b></span>
            <div class="tp-chips">
              <span class="pill hadir" id="prevHadir">Hadir s.d. <?= str_replace(':', '.', htmlspecialchars($val_batas_hadir)); ?> <?= htmlspecialchars($val_zona_waktu); ?></span>
              <span class="pill terlambat" id="prevTerlambat">Terlambat s.d. <?= str_replace(':', '.', htmlspecialchars($val_batas_toleransi)); ?> <?= htmlspecialchars($val_zona_waktu); ?></span>
              <span class="pill alpha" id="prevAlpha">Alpha lewat <?= str_replace(':', '.', htmlspecialchars($val_batas_toleransi)); ?> <?= htmlspecialchars($val_zona_waktu); ?></span>
            </div>
          </div>
        </form>
      </section>
    </div>
  </main>

  <div class="toast-wrap" id="toastWrap"></div>

<script src="../../assets/js/confirm-modal.js"></script>
<script>
  /* ---------- Dropdown notifikasi ---------- */
  const btnNotif = document.getElementById('btnNotif');
  const notifDropdown = document.getElementById('notifDropdown');
  btnNotif.addEventListener('click', function(e){
    e.stopPropagation();
    notifDropdown.classList.toggle('show');
  });
  document.addEventListener('click', function(e){
    if (!notifDropdown.contains(e.target) && e.target !== btnNotif) notifDropdown.classList.remove('show');
  });

  /* ---------- AJAX Polling: notifikasi (actions/get_notifikasi.php) ---------- */
  // GET diharapkan JSON: { unread_count:2, list:[{id_notifikasi, judul, pesan, is_read, created_at}, ...] }
  let lastNotifIds = new Set();
  async function muatNotifikasi(isPolling){
    try {
      const res = await fetch('../../actions/get_notifikasi.php');
      const data = await res.json();
      const countEl = document.getElementById('notifCount');
      const listEl = document.getElementById('notifList');

      if (data.unread_count > 0) { countEl.style.display='flex'; countEl.textContent = data.unread_count; }
      else { countEl.style.display='none'; }

      if (!data.list || data.list.length === 0) {
        listEl.innerHTML = '<div class="nd-empty">Belum ada notifikasi.</div>';
        return;
      }

      listEl.innerHTML = data.list.map(function(n){
        return '<div class="notif-item ' + (n.is_read == 0 ? 'unread' : '') + '" onclick="tandaiDibaca(' + n.id_notifikasi + ')">' +
          '<div class="ni-ic"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/></svg></div>' +
          '<div><div class="ni-title">' + n.judul + '</div><div class="ni-msg">' + n.pesan + '</div><div class="ni-time">' + n.created_at + '</div></div>' +
        '</div>';
      }).join('');

      // Tampilkan toast untuk notifikasi baru saat polling (bukan saat load pertama)
      if (isPolling) {
        data.list.forEach(function(n){
          if (n.is_read == 0 && !lastNotifIds.has(n.id_notifikasi)) tampilkanToast(n.judul, n.pesan);
        });
      }
      lastNotifIds = new Set(data.list.map(function(n){ return n.id_notifikasi; }));
    } catch (err) {
      console.error('Gagal memuat notifikasi:', err);
    }
  }

  async function tandaiDibaca(id){
    try {
      await fetch('../../actions/tandai_dibaca.php', {
        method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ id_notifikasi: id })
      });
      muatNotifikasi(false);
    } catch(err){ console.error(err); }
  }

  document.getElementById('btnTandaiSemua').addEventListener('click', async function(){
    try {
      await fetch('../../actions/tandai_dibaca.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ semua:true }) });
      muatNotifikasi(false);
    } catch(err){ console.error(err); }
  });

  function tampilkanToast(judul, pesan){
    const wrap = document.getElementById('toastWrap');
    const el = document.createElement('div');
    el.className = 'toast';
    el.innerHTML = '<div class="t-ic"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/></svg></div><div><div class="t-title">' + judul + '</div><div class="t-msg">' + pesan + '</div></div>';
    wrap.appendChild(el);
    setTimeout(function(){ el.remove(); }, 5000);
  }

  /* ---------- AJAX Polling: dashboard stats & tabel absensi ---------- */
  // GET actions/get_live_absensi.php -> JSON: { hadir, terlambat, alpha, total_siswa, riwayat:[{nama_siswa,nama_kelas,jam_masuk,status,foto_siswa}] }
  function convertTimeToLocal(timeStr) {
    if (!timeStr || timeStr === '--:--:--') return timeStr;
    return timeStr;
  }

  async function muatDashboard(){
    try {
      const res = await fetch('../../actions/get_live_absensi.php');
      const data = await res.json();
      document.getElementById('totalHadir').textContent = data.hadir ?? 0;
      document.getElementById('totalTerlambat').textContent = data.terlambat ?? 0;
      document.getElementById('totalAlpha').textContent = data.alpha ?? 0;
      document.getElementById('totalSiswa').textContent = data.total_siswa ?? 0;

      const tbody = document.getElementById('tabelAbsensi');
      if (!data.riwayat || data.riwayat.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:var(--text-faint); padding:24px 0;">Belum ada data absensi.</td></tr>';
        return;
      }
      tbody.innerHTML = data.riwayat.map(function(r){
        return '<tr><td data-label="Siswa"><div class="stu-cell"><img src="' + (r.foto_siswa ? '../../' + r.foto_siswa : '../../assets/img/siswa/default.png') + '"><div><div class="name">' + r.nama_siswa + '</div><div class="cls">' + r.nisn + '</div></div></div></td>' +
          '<td data-label="Kelas">' + (r.nama_kelas || '-') + '</td><td data-label="Waktu">' + convertTimeToLocal(r.jam_masuk) + '</td>' +
          '<td data-label="Status"><span class="pill ' + r.status + '">' + r.status.charAt(0).toUpperCase() + r.status.slice(1) + '</span></td></tr>';
      }).join('');
    } catch (err) { console.error('Gagal memuat dashboard:', err); }
  }

  // Sidebar toggle behavior
  const menuToggle = document.getElementById('menuToggle');
  const sidebar = document.querySelector('.sidebar');
  const sidebarOverlay = document.getElementById('sidebarOverlay');
  if (menuToggle && sidebar && sidebarOverlay) {
    menuToggle.addEventListener('click', function() {
      sidebar.classList.add('show');
      sidebarOverlay.classList.add('show');
    });
    sidebarOverlay.addEventListener('click', function() {
      sidebar.classList.remove('show');
      sidebarOverlay.classList.remove('show');
    });
  }

  // Sinkronkan pemilih waktu 24 jam Indonesia (00.00 - 23.59) -> format sistem HH:MM
  const formPengaturanWaktu = document.getElementById('formPengaturanWaktu');
  const btnSimpanWaktu = document.getElementById('btnSimpanWaktu');
  const hadirJamEl = document.getElementById('hadirJam');
  const hadirMenitEl = document.getElementById('hadirMenit');
  const tolJamEl = document.getElementById('tolJam');
  const tolMenitEl = document.getElementById('tolMenit');
  const zonaWaktuEl = document.getElementById('inputZonaWaktu');
  const hiddenHadirEl = document.getElementById('inputBatasHadir');
  const hiddenTolEl = document.getElementById('inputBatasToleransi');

  function syncWaktu24Jam() {
    if (!hadirJamEl || !hadirMenitEl || !tolJamEl || !tolMenitEl || !zonaWaktuEl) return;
    const hVal = hadirJamEl.value + ':' + hadirMenitEl.value;
    const tVal = tolJamEl.value + ':' + tolMenitEl.value;
    const zVal = zonaWaktuEl.value;
    if (hiddenHadirEl) hiddenHadirEl.value = hVal;
    if (hiddenTolEl) hiddenTolEl.value = tVal;

    const hIndo = hadirJamEl.value + '.' + hadirMenitEl.value;
    const tIndo = tolJamEl.value + '.' + tolMenitEl.value;
    const pH = document.getElementById('prevHadir');
    const pT = document.getElementById('prevTerlambat');
    const pA = document.getElementById('prevAlpha');
    if (pH) pH.textContent = 'Hadir s.d. ' + hIndo + ' ' + zVal;
    if (pT) pT.textContent = 'Terlambat s.d. ' + tIndo + ' ' + zVal;
    if (pA) pA.textContent = 'Alpha lewat ' + tIndo + ' ' + zVal;
  }

  [hadirJamEl, hadirMenitEl, tolJamEl, tolMenitEl, zonaWaktuEl].forEach(function(el) {
    if (el) el.addEventListener('change', syncWaktu24Jam);
  });
  syncWaktu24Jam();

  if (formPengaturanWaktu) {
    formPengaturanWaktu.addEventListener('submit', async function(e) {
      e.preventDefault();
      syncWaktu24Jam();
      if (btnSimpanWaktu) { btnSimpanWaktu.disabled = true; }
      try {
        const fd = new FormData(formPengaturanWaktu);
        const res = await fetch('../../actions/simpan_pengaturan_waktu.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
          const badge = document.getElementById('badgeWaktuAktif');
          if (data.data) {
            if (badge) {
              badge.textContent = data.data.batas_hadir.slice(0,5).replace(':', '.') + ' · ' + data.data.batas_toleransi.slice(0,5).replace(':', '.') + ' ' + data.data.zona_waktu;
            }
            if (window.SIAPClock) window.SIAPClock.setSetting(data.data);
          }
          SIAPModal.alert({
            title: 'Pengaturan Disimpan',
            message: data.message,
            type: 'success'
          });
        } else {
          SIAPModal.alert({
            title: 'Gagal Menyimpan',
            message: data.message || 'Periksa kembali pengaturan jam yang dipilih.',
            type: 'danger',
            icon: 'warning'
          });
        }
      } catch (err) {
        SIAPModal.alert({
          title: 'Koneksi Bermasalah',
          message: 'Koneksi terputus. Coba lagi beberapa saat.',
          type: 'danger',
          icon: 'warning'
        });
      } finally {
        if (btnSimpanWaktu) { btnSimpanWaktu.disabled = false; }
      }
    });
  }

  muatNotifikasi(false);
  muatDashboard();
  setInterval(function(){ muatNotifikasi(true); }, 6000);
  setInterval(muatDashboard, 8000);
</script>
</body>
</html>