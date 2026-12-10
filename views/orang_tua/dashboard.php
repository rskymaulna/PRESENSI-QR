<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'orang_tua') {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Orang Tua — SIAP QR</title>
<link rel="manifest" href="../../manifest.json">
<meta name="theme-color" content="#4338CA">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="SIAP QR">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%234F46E5'><rect x='3' y='3' width='7' height='7' rx='1.5'/><rect x='14' y='3' width='7' height='7' rx='1.5'/><rect x='3' y='14' width='7' height='7' rx='1.5'/><rect x='14' y='14' width='7' height='7' rx='1.5' fill='%232DD4BF'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#F7F8FB; --surface:#FFFFFF; --surface-alt:#F1F3F9; --border:#E4E7F0;
    --text:#1B2140; --text-muted:#6B7280; --text-faint:#9CA3AF;
    --primary:#4F46E5; --primary-dark:#4338CA; --primary-light:#EEF0FF;
    --accent:#14B8A6; --accent-light:#E6FBF6;
    --warning:#D97706; --warning-light:#FEF3E2;
    --danger:#DC2626; --danger-light:#FEECEC;
    --success:#16A34A; --success-light:#EAFBEF;
    --radius:14px; --radius-sm:9px;
    --shadow-sm:0 1px 2px rgba(27,33,64,.06);
    --shadow-md:0 8px 24px rgba(27,33,64,.08);
    --shadow-lg:0 24px 48px -12px rgba(27,33,64,.18);
    --font-display:'Plus Jakarta Sans', sans-serif;
    --font-body:'Inter', sans-serif;
    --font-mono:'JetBrains Mono', monospace;
    --sidebar-w:248px;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{
    font-family:var(--font-body); color:var(--text); background:var(--bg); min-height:100vh;
  }
  a{ text-decoration:none; color:inherit; }

  /* ================= SIDEBAR ================= */
  .sidebar{
    position:fixed; top:0; left:0; bottom:0; width:var(--sidebar-w);
    background:linear-gradient(180deg,#3730A3 0%, #4338CA 100%); color:#fff;
    display:flex; flex-direction:column; padding:26px 18px; z-index:40;
  }
  .sb-brand{ display:flex; align-items:center; gap:11px; padding:0 6px 26px; }
  .sb-brand .mark{ width:38px; height:38px; border-radius:10px; background:rgba(255,255,255,.15); display:flex; align-items:center; justify-content:center; flex:none; }
  .sb-brand .mark svg{ width:20px; height:20px; }
  .sb-brand .name{ font-family:var(--font-display); font-weight:800; font-size:17px; }
  .sb-brand .name span{ color:#99F6E4; }

  .sb-section-label{ font-family:var(--font-mono); font-size:10.5px; letter-spacing:.1em; text-transform:uppercase; color:#A5B4FC; padding:14px 12px 8px; }
  .sb-nav{ display:flex; flex-direction:column; gap:3px; }
  .sb-nav a{
    display:flex; align-items:center; gap:11px; padding:10.5px 12px; border-radius:10px;
    font-size:13.8px; font-weight:600; color:#D9DCF5; transition:background .15s, color .15s;
  }
  .sb-nav a svg{ width:18px; height:18px; flex:none; opacity:.85; }
  .sb-nav a:hover{ background:rgba(255,255,255,.08); color:#fff; }
  .sb-nav a.active{ background:rgba(255,255,255,.16); color:#fff; box-shadow:inset 0 0 0 1px rgba(255,255,255,.08); }

  .sb-footer{ margin-top:auto; border-top:1px solid rgba(255,255,255,.14); padding-top:16px; }
  .sb-child-mini{ display:flex; align-items:center; gap:10px; padding:8px 10px; border-radius:10px; background:rgba(255,255,255,.07); margin-bottom:10px; }
  .sb-child-mini img{ width:34px; height:34px; border-radius:9px; object-fit:cover; background:#fff; }
  .sb-child-mini small{ display:block; color:#C7D2FE; font-size:10.5px; }
  .sb-child-mini strong{ display:block; font-size:12.5px; }
  .sb-logout{ display:flex; align-items:center; gap:9px; font-size:13px; font-weight:600; color:#FCA5A5; padding:9px 10px; border-radius:10px; cursor:pointer; }
  .sb-logout:hover{ background:rgba(220,38,38,.15); }

  /* ================= MAIN LAYOUT ================= */
  .main{ margin-left:var(--sidebar-w); min-height:100vh; }
  .topbar{
    position:sticky; top:0; z-index:30; background:rgba(247,248,251,.9); backdrop-filter:blur(8px);
    display:flex; align-items:center; justify-content:space-between; padding:18px 32px; border-bottom:1px solid var(--border);
  }
  .topbar h1{ font-family:var(--font-display); font-size:21px; font-weight:800; }
  .topbar .today{ font-size:12.5px; color:var(--text-muted); margin-top:2px; font-family:var(--font-mono); }
  .top-actions{ display:flex; align-items:center; gap:14px; }

  .bell-wrap{ position:relative; }
  .bell-btn{
    width:40px; height:40px; border-radius:11px; border:1.5px solid var(--border); background:var(--surface);
    display:flex; align-items:center; justify-content:center; cursor:pointer; position:relative; color:var(--text);
  }
  .bell-btn svg{ width:19px; height:19px; }
  .bell-dot{
    position:absolute; top:-4px; right:-4px; min-width:18px; height:18px; padding:0 4px; border-radius:99px;
    background:var(--danger); color:#fff; font-size:10.5px; font-weight:700; display:none;
    align-items:center; justify-content:center; font-family:var(--font-mono); border:2px solid var(--bg);
  }
  .bell-dot.show{ display:flex; }

  .notif-panel{
    position:absolute; top:52px; right:0; width:340px; max-height:420px; overflow-y:auto;
    background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); box-shadow:var(--shadow-lg);
    display:none; flex-direction:column; z-index:50;
  }
  .notif-panel.show{ display:flex; }
  .notif-panel-head{ display:flex; align-items:center; justify-content:space-between; padding:14px 16px; border-bottom:1px solid var(--border); }
  .notif-panel-head span{ font-family:var(--font-display); font-weight:700; font-size:14px; }
  .notif-panel-head button{ background:none; border:none; color:var(--primary); font-size:12px; font-weight:600; cursor:pointer; }
  .notif-item{ display:flex; gap:11px; padding:13px 16px; border-bottom:1px solid var(--border); cursor:pointer; transition:background .12s; }
  .notif-item:last-child{ border-bottom:none; }
  .notif-item:hover{ background:var(--surface-alt); }
  .notif-item.unread{ background:var(--primary-light); }
  .notif-dot-ind{ width:8px; height:8px; border-radius:50%; background:var(--primary); flex:none; margin-top:6px; }
  .notif-dot-ind.read{ background:transparent; }
  .notif-item .body strong{ display:block; font-size:13px; margin-bottom:2px; }
  .notif-item .body p{ font-size:12.3px; color:var(--text-muted); line-height:1.5; }
  .notif-item .body time{ font-size:10.8px; color:var(--text-faint); font-family:var(--font-mono); display:block; margin-top:4px; }
  .notif-empty{ padding:32px 16px; text-align:center; color:var(--text-faint); font-size:13px; }

  .user-chip{ display:flex; align-items:center; gap:9px; padding:6px 12px 6px 6px; border-radius:99px; background:var(--surface); border:1.5px solid var(--border); cursor:pointer; }
  .user-chip img{ width:30px; height:30px; border-radius:50%; object-fit:cover; }
  .user-chip span{ font-size:13px; font-weight:600; }

  .content{ padding:28px 32px 60px; }

  /* ---- Grid: today status + child card ---- */
  .grid-top{ display:grid; grid-template-columns:1.3fr 1fr; gap:20px; margin-bottom:20px; }
  @media (max-width:980px){ .grid-top{ grid-template-columns:1fr; } }

  .card{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); box-shadow:var(--shadow-sm); }
  .status-card{ padding:26px 28px; position:relative; overflow:hidden; }
  .status-card .eyebrow{ font-family:var(--font-mono); font-size:11px; letter-spacing:.1em; text-transform:uppercase; color:var(--text-faint); margin-bottom:14px; }
  .status-row{ display:flex; align-items:center; gap:18px; }
  .status-row img{ width:64px; height:64px; border-radius:14px; object-fit:cover; background:var(--surface-alt); border:1px solid var(--border); }
  .status-row .info strong{ font-family:var(--font-display); font-size:19px; display:block; }
  .status-row .info span{ font-size:13px; color:var(--text-muted); }
  .status-pill{
    margin-top:18px; display:inline-flex; align-items:center; gap:8px; padding:9px 16px; border-radius:99px;
    font-weight:700; font-size:13.5px; font-family:var(--font-display);
  }
  .status-pill.hadir{ background:var(--success-light); color:var(--success); }
  .status-pill.terlambat{ background:var(--warning-light); color:var(--warning); }
  .status-pill.alpha,.status-pill.tanpa{ background:var(--danger-light); color:var(--danger); }
  .status-pill.izin,.status-pill.sakit{ background:var(--primary-light); color:var(--primary); }
  .status-pill .dot{ width:7px; height:7px; border-radius:50%; background:currentColor; }
  .status-meta{ margin-top:16px; display:flex; gap:26px; }
  .status-meta div small{ display:block; font-size:11.5px; color:var(--text-faint); margin-bottom:2px; }
  .status-meta div strong{ font-family:var(--font-mono); font-size:14px; }

  .rekap-card{ padding:24px 26px; display:flex; flex-direction:column; }
  .rekap-card .eyebrow{ font-family:var(--font-mono); font-size:11px; letter-spacing:.1em; text-transform:uppercase; color:var(--text-faint); margin-bottom:16px; display:flex; justify-content:space-between; align-items:center; }
  .rekap-card select{ font-family:var(--font-body); font-size:12px; border:1px solid var(--border); border-radius:7px; padding:4px 8px; background:var(--surface-alt); color:var(--text); }
  .rekap-grid{ display:grid; grid-template-columns:1fr 1fr; gap:12px; }
  .rekap-item{ background:var(--surface-alt); border-radius:11px; padding:13px 15px; }
  .rekap-item b{ font-family:var(--font-display); font-size:22px; display:block; }
  .rekap-item span{ font-size:11.8px; color:var(--text-muted); }
  .rekap-item.hadir b{ color:var(--success); }
  .rekap-item.terlambat b{ color:var(--warning); }
  .rekap-item.izinsakit b{ color:var(--primary); }
  .rekap-item.alpha b{ color:var(--danger); }

  /* ---- Chart ---- */
  .chart-card{ padding:24px 28px; margin-bottom:20px; }
  .chart-card .head{ display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
  .chart-card .head h3{ font-family:var(--font-display); font-size:15.5px; font-weight:700; }
  .chart-card .head .sub{ font-size:12px; color:var(--text-faint); font-family:var(--font-mono); }
  #chartArea{ width:100%; height:180px; }
  .chart-legend{ display:flex; gap:18px; margin-top:14px; }
  .chart-legend div{ display:flex; align-items:center; gap:7px; font-size:12px; color:var(--text-muted); }
  .chart-legend .sw{ width:10px; height:10px; border-radius:3px; }

  /* ---- Bottom: notif list + shortcut ---- */
  .grid-bottom{ display:grid; grid-template-columns:1fr 1fr; gap:20px; }
  @media (max-width:980px){ .grid-bottom{ grid-template-columns:1fr; } }
  .panel-card{ padding:22px 24px; }
  .panel-card .head{ display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; }
  .panel-card .head h3{ font-family:var(--font-display); font-size:15.5px; font-weight:700; }
  .panel-card .head a{ font-size:12.5px; color:var(--primary); font-weight:600; }
  .mini-list{ display:flex; flex-direction:column; gap:0; }
  .mini-item{ display:flex; gap:12px; padding:12px 0; border-bottom:1px solid var(--border); }
  .mini-item:last-child{ border-bottom:none; }
  .mini-item .icon{ width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex:none; }
  .mini-item .icon.success{ background:var(--success-light); color:var(--success); }
  .mini-item .icon.warn{ background:var(--warning-light); color:var(--warning); }
  .mini-item .icon svg{ width:16px; height:16px; }
  .mini-item .body strong{ font-size:13px; display:block; }
  .mini-item .body span{ font-size:12px; color:var(--text-muted); }

  .loading-text{ font-size:12.5px; color:var(--text-faint); text-align:center; padding:20px 0; }

  /* ===== Toast Notifikasi Real-Time ===== */
  .toast-wrap{ position:fixed; top:20px; right:20px; z-index:120; display:flex; flex-direction:column; gap:10px; max-width:360px; }
  .toast{ background:var(--surface); border:1px solid var(--border); border-left:4px solid var(--accent); border-radius:12px; box-shadow:var(--shadow-lg); padding:14px 16px; display:flex; gap:12px; align-items:flex-start; animation:toastSlideIn .3s ease; }
  @keyframes toastSlideIn{ from{ transform:translateX(30px); opacity:0; } to{ transform:translateX(0); opacity:1; } }
  .toast .t-ic{ width:32px; height:32px; border-radius:9px; background:var(--accent-light); color:var(--accent); display:flex; align-items:center; justify-content:center; flex:none; }
  .toast .t-title{ font-family:var(--font-display); font-size:13.5px; font-weight:700; color:var(--text); }
  .toast .t-msg{ font-size:12px; color:var(--text-muted); margin-top:3px; line-height:1.45; }

  /* ===== Banner Web Push HP ===== */
  .push-banner{
    display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;
    padding:16px 20px; border-radius:var(--radius); background:linear-gradient(135deg, #EEF0FF 0%, #E6FBF6 100%);
    border:1px solid #C7D2FE; margin-bottom:20px;
  }
  .push-banner-left{ display:flex; align-items:center; gap:13px; flex:1; min-width:220px; }
  .push-banner-ic{ width:40px; height:40px; border-radius:11px; background:var(--primary); color:#fff; display:flex; align-items:center; justify-content:center; flex:none; }
  .push-banner-txt strong{ display:block; font-family:var(--font-display); font-size:14px; font-weight:700; color:var(--text); }
  .push-banner-txt span{ display:block; font-size:12.3px; color:var(--text-muted); margin-top:2px; line-height:1.45; }
  .push-banner-actions{ display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
  .btn-push{
    padding:9px 15px; border-radius:9px; border:none; background:var(--primary); color:#fff;
    font-family:var(--font-display); font-weight:700; font-size:12.5px; cursor:pointer; transition:background .15s;
  }
  .btn-push:hover{ background:var(--primary-dark); }
  .btn-push:disabled{ opacity:.65; cursor:not-allowed; }
  .btn-push-outline{
    padding:8px 13px; border-radius:9px; border:1px solid var(--border); background:var(--surface); color:var(--text);
    font-family:var(--font-display); font-weight:600; font-size:12.3px; cursor:pointer;
  }
  .btn-push-outline:hover{ background:var(--surface-alt); }
  .push-badge-ok{
    display:inline-flex; align-items:center; gap:6px; font-size:11.5px; font-weight:700;
    color:var(--success); background:var(--success-light); padding:5px 10px; border-radius:99px;
  }

  /* ===== Grafik batang mingguan (CSS bar chart, sama dengan Wali Kelas) ===== */
  .bar-chart{ display:flex; align-items:flex-end; gap:14px; height:180px; padding-top:20px; margin-bottom:12px; }
  .bar-chart .bc-col{ flex:1; display:flex; flex-direction:column; align-items:center; gap:8px; height:100%; justify-content:flex-end; }
  .bar-chart .bc-bar-wrap{ width:100%; max-width:34px; height:100%; display:flex; align-items:flex-end; }
  .bar-chart .bc-bar{ width:100%; border-radius:7px 7px 0 0; background:linear-gradient(180deg, #0ea5e9, #0284C7); position:relative; transition:height .5s ease; min-height:4px; }
  .bar-chart .bc-bar span{ position:absolute; top:-20px; left:50%; transform:translateX(-50%); font-size:10.5px; font-weight:700; color:var(--text-muted); white-space:nowrap; }
  .bar-chart .bc-label{ font-size:11px; color:var(--text-faint); font-weight:600; }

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
      background: linear-gradient(180deg,#3730A3 0%, #4338CA 100%) !important;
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
    .grid-top, .grid-bottom {
      grid-template-columns: 1fr !important;
      gap: 20px !important;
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
    .status-card {
      padding: 18px 20px !important;
    }
    .status-row {
      gap: 12px !important;
    }
    .status-row img {
      width: 50px !important;
      height: 50px !important;
    }
    .status-row .info strong {
      font-size: 16px !important;
    }
    .rekap-card {
      padding: 18px 20px !important;
    }
    .rekap-item b {
      font-size: 18px !important;
    }
  }
</style>
</head>
<body>
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ============ SIDEBAR ============ -->
<aside class="sidebar">
  <div class="sb-brand">
    <div class="mark"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3zM19 14h2v2h-2zM14 19h2v2h-2zM19 19h2v2h-2z"/></svg></div>
    <div class="name">SIAP<span>QR</span></div>
  </div>

  <div class="sb-section-label">Menu Orang Tua</div>
  <nav class="sb-nav">
    <a href="dashboard.php" class="active">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
      Dashboard
    </a>
    <a href="riwayat.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 5v5h5"/><path d="M12 8v5l3 2"/></svg>
      Riwayat Kehadiran
    </a>
  </nav>

  <div class="sb-footer">
    <!-- PHP: isi dari data siswa terelasi id_orang_tua = $_SESSION['id_user'] -->
    <div class="sb-child-mini" id="childMini">
      <img src="../../assets/img/siswa/default.png" alt="Foto Siswa" id="childPhoto">
      <div>
        <strong id="childName">Memuat...</strong>
        <small id="childClass">—</small>
      </div>
    </div>
    <!-- PHP: nama orang tua dari session -->
    <div class="sb-logout" onclick="handleLogout()">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
      Keluar
    </div>
  </div>
</aside>

<!-- ============ MAIN ============ -->
<div class="main">
  <div class="topbar">
    <div style="display:flex; align-items:center;">
      <button class="menu-toggle" id="menuToggle"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
      <div>
        <h1>Dashboard Orang Tua</h1>
        <div class="today" id="todayDate">—</div>
      </div>
    </div>
    <div class="top-actions">
      <?php include '../../includes/live_clock.php'; ?>
      <div class="bell-wrap">
        <button class="bell-btn" id="bellBtn" aria-label="Notifikasi">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
          <span class="bell-dot" id="bellDot">0</span>
        </button>
        <div class="notif-panel" id="notifPanel">
          <div class="notif-panel-head">
            <span>Notifikasi</span>
            <button id="btnMarkAllRead">Tandai semua dibaca</button>
          </div>
          <div id="notifList">
            <div class="loading-text">Memuat notifikasi...</div>
          </div>
        </div>
      </div>
      <!-- PHP: nama_lengkap orang tua dari session -->
      <div class="user-chip">
        <img src="../../assets/img/siswa/default.png" alt="Foto Profil">
        <span id="parentName"><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
      </div>
    </div>
  </div>

  <div class="content">

    <!-- ==== BANNER NOTIFIKASI PUSH HP (LATAR BELAKANG) ==== -->
    <div class="push-banner" id="pushBanner">
      <div class="push-banner-left">
        <div class="push-banner-ic">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
        </div>
        <div class="push-banner-txt">
          <strong id="pushTitle">Notifikasi Kehadiran di HP</strong>
          <span id="pushDesc">Aktifkan agar kabar kehadiran anak langsung masuk ke HP Anda.</span>
        </div>
      </div>
      <div class="push-banner-actions" id="pushActions">
        <button type="button" class="btn-push" id="btnEnablePush">Aktifkan Notifikasi HP</button>
      </div>
    </div>

    <div class="grid-top">
      <!-- ==== STATUS HARI INI ==== -->
      <!-- PHP: data diambil dari actions/get_absensi_hari_ini.php berdasarkan nisn anak terkait id_orang_tua -->
      <div class="card status-card" id="statusCard">
        <div class="eyebrow">Status Kehadiran Hari Ini</div>
        <div class="status-row">
          <img src="../../assets/img/siswa/default.png" id="statusPhoto" alt="Foto Siswa">
          <div class="info">
            <strong id="statusNama">Memuat data siswa...</strong>
            <span id="statusKelasNisn">—</span>
          </div>
        </div>
        <div class="status-pill" id="statusPill" style="display:none;">
          <span class="dot"></span>
          <span id="statusLabel">—</span>
        </div>
        <div class="status-meta">
          <div><small>Jam Masuk</small><strong id="statusJam">--:--:--</strong></div>
          <div><small>Keterangan</small><strong id="statusKet">-</strong></div>
        </div>
      </div>

      <!-- ==== REKAP BULANAN ==== -->
      <!-- PHP: data diambil dari actions/get_rekap_bulanan.php?bulan=&tahun= -->
      <div class="card rekap-card">
        <div class="eyebrow">
          <span>Rekap Bulan Ini</span>
          <select id="filterBulan">
            <option value="">Bulan berjalan</option>
          </select>
        </div>
        <div class="rekap-grid" id="rekapGrid">
          <div class="rekap-item hadir"><b id="rekapHadir">0</b><span>Hadir</span></div>
          <div class="rekap-item terlambat"><b id="rekapTerlambat">0</b><span>Terlambat</span></div>
          <div class="rekap-item izinsakit"><b id="rekapIzinSakit">0</b><span>Izin / Sakit</span></div>
          <div class="rekap-item alpha"><b id="rekapAlpha">0</b><span>Alpha</span></div>
        </div>
      </div>
    </div>

    <!-- ==== CHART TREN MINGGUAN ==== -->
    <!-- PHP: data mingguan diambil bersamaan dengan rekap bulanan (actions/get_rekap_bulanan.php -> field chart_data) -->
    <div class="card chart-card">
      <div class="head">
        <h3>Tren Kehadiran 7 Hari Terakhir</h3>
        <span class="sub" id="chartRange">—</span>
      </div>
      <div class="bar-chart" id="barChart"></div>
      <div class="chart-legend">
        <div><span class="sw" style="background:var(--success)"></span> Hadir</div>
        <div><span class="sw" style="background:var(--warning)"></span> Terlambat</div>
        <div><span class="sw" style="background:var(--primary)"></span> Izin/Sakit</div>
        <div><span class="sw" style="background:var(--danger)"></span> Alpha</div>
      </div>
    </div>

    <div class="grid-bottom">
      <!-- ==== NOTIFIKASI TERBARU ==== -->
      <div class="card panel-card">
        <div class="head">
          <h3>Notifikasi Terbaru</h3>
          <a href="#" onclick="toggleNotifPanel(event)">Lihat semua</a>
        </div>
        <div class="mini-list" id="notifMiniList">
          <div class="loading-text">Memuat...</div>
        </div>
      </div>

      <!-- ==== 5 RIWAYAT TERAKHIR ==== -->
      <!-- PHP: 5 baris terbaru dari actions/get_riwayat_absensi.php?limit=5 -->
      <div class="card panel-card">
        <div class="head">
          <h3>Riwayat Terakhir</h3>
          <a href="riwayat.php">Lihat semua</a>
        </div>
        <div class="mini-list" id="riwayatMiniList">
          <div class="loading-text">Memuat...</div>
        </div>
      </div>
    </div>

  </div>
</div>

<div class="toast-wrap" id="toastWrap"></div>

<script src="../../assets/js/confirm-modal.js?v=<?= time(); ?>"></script>
<script>
/* =========================================================================
   KONFIGURASI ENDPOINT (sesuaikan dengan actions/ pada backend PHP)
   ========================================================================= */
const ENDPOINTS = {
  anakSaya:        '../../actions/get_anak_saya.php',        // { nisn, nama_siswa, nama_kelas, foto_siswa }
  absensiHariIni:  '../../actions/get_absensi_hari_ini.php',  // { status, jam_masuk, keterangan }
  rekapBulanan:    '../../actions/get_rekap_bulanan.php',     // { hadir, terlambat, izin, sakit, alpha, chart:[{tanggal,status}] }
  riwayatSingkat:  '../../actions/get_riwayat_absensi.php',   // ?limit=5
  notifikasi:      '../../actions/get_notifikasi.php',        // { unread_count, data:[{id_notifikasi,judul,pesan,is_read,created_at}] }
  tandaiDibaca:    '../../actions/tandai_dibaca.php',
  vapidKey:        '../../actions/get_vapid_key.php',
  savePushSub:     '../../actions/save_push_subscription.php',
  testPush:        '../../actions/test_push.php',
  logout:          '../../actions/logout.php'
};
const POLLING_INTERVAL_MS = 7000;

document.getElementById('todayDate').textContent = new Date().toLocaleDateString('id-ID', {
  weekday:'long', day:'numeric', month:'long', year:'numeric'
});

/* ---------------- BELL / NOTIF PANEL ---------------- */
const bellBtn = document.getElementById('bellBtn');
const notifPanel = document.getElementById('notifPanel');
bellBtn.addEventListener('click', () => notifPanel.classList.toggle('show'));
document.addEventListener('click', (e) => {
  if(!notifPanel.contains(e.target) && !bellBtn.contains(e.target)) notifPanel.classList.remove('show');
});
function toggleNotifPanel(e){ e.preventDefault(); notifPanel.classList.add('show'); }

function statusIcon(status){
  const map = {
    hadir:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>',
    terlambat:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>'
  };
  return map[status] || map.hadir;
}

function timeAgo(dateStr){
  const diff = (Date.now() - new Date(dateStr.replace(' ','T'))) / 1000;
  if(diff < 60) return 'Baru saja';
  if(diff < 3600) return Math.floor(diff/60) + ' menit lalu';
  if(diff < 86400) return Math.floor(diff/3600) + ' jam lalu';
  return Math.floor(diff/86400) + ' hari lalu';
}

/* ---------------- FETCH: ANAK SAYA (sidebar mini card) ---------------- */
async function loadAnakSaya(){
  try{
    const res = await fetch(ENDPOINTS.anakSaya);
    const data = await res.json();
    document.getElementById('childName').textContent = data.nama_siswa;
    document.getElementById('childClass').textContent = data.nama_kelas;
    if(data.foto_siswa) document.getElementById('childPhoto').src = '../../' + data.foto_siswa;
    document.getElementById('statusNama').textContent = data.nama_siswa;
    document.getElementById('statusKelasNisn').textContent = `${data.nama_kelas} · NISN ${data.nisn}`;
    if(data.foto_siswa) document.getElementById('statusPhoto').src = '../../' + data.foto_siswa;
  }catch(err){
    document.getElementById('childName').textContent = 'Gagal memuat';
  }
}

/* ---------------- TIMEZONE CONVERSION ---------------- */
function convertTimeToLocal(timeStr) {
  if (!timeStr || timeStr === '--:--:--') return timeStr;
  return timeStr;
}

/* ---------------- FETCH: STATUS HARI INI ---------------- */
async function loadStatusHariIni(){
  try{
    const res = await fetch(ENDPOINTS.absensiHariIni);
    const data = await res.json();
    const pill = document.getElementById('statusPill');
    const label = document.getElementById('statusLabel');
    const map = { hadir:'Hadir', terlambat:'Terlambat', izin:'Izin', sakit:'Sakit', alpha:'Belum Absen' };
    pill.className = 'status-pill ' + (data.status || 'alpha');
    label.textContent = map[data.status] || 'Belum ada data';
    pill.style.display = 'inline-flex';
    document.getElementById('statusJam').textContent = convertTimeToLocal(data.jam_masuk) || '--:--:--';
    document.getElementById('statusKet').textContent = data.keterangan || '-';
  }catch(err){
    document.getElementById('statusLabel').textContent = 'Gagal memuat data';
  }
}

/* ---------------- FETCH: REKAP BULANAN + CHART ---------------- */
async function loadRekapBulanan(){
  try{
    const res = await fetch(ENDPOINTS.rekapBulanan);
    const data = await res.json();
    document.getElementById('rekapHadir').textContent = data.hadir ?? 0;
    document.getElementById('rekapTerlambat').textContent = data.terlambat ?? 0;
    document.getElementById('rekapIzinSakit').textContent = (data.izin ?? 0) + (data.sakit ?? 0);
    document.getElementById('rekapAlpha').textContent = data.alpha ?? 0;
    renderChart(data.chart || []);
  }catch(err){
    console.error('Gagal memuat rekap bulanan', err);
    renderChart([]); // fallback tampilkan chart kosong
  }
}

/* ---------------- CHART: CSS Bar Chart (Sama dengan Wali Kelas) ---------------- */
function renderChart(items){
  const bc = document.getElementById('barChart');
  if(items.length === 0){
    bc.innerHTML = '<p style="color:var(--text-faint); font-size:12.5px; margin:auto;">Belum ada data minggu ini</p>';
  }else{
    bc.innerHTML = items.map(function(it){
      const dateObj = new Date(it.tanggal);
      const dayName = dateObj.toLocaleDateString('id-ID', { weekday: 'short' });
      const dd = String(dateObj.getDate()).padStart(2, '0');
      const mm = String(dateObj.getMonth() + 1).padStart(2, '0');
      const label = dayName + ' ' + dd + '/' + mm;
      
      const isPresent = it.status !== 'alpha';
      const percent = isPresent ? 100 : 0;
      const height = isPresent ? '100%' : '0%';
      
      return '<div class="bc-col">' +
        '<div class="bc-bar-wrap">' +
          '<div class="bc-bar" style="height:' + height + ';">' +
            '<span>' + percent + '%</span>' +
          '</div>' +
        '</div>' +
        '<div class="bc-label">' + label + '</div>' +
      '</div>';
    }).join('');
  }

  if(items.length){
    document.getElementById('chartRange').textContent = `${items[0].tanggal} — ${items[items.length-1].tanggal}`;
  }
}

/* ---------------- FETCH: RIWAYAT SINGKAT (5 terakhir) ---------------- */
async function loadRiwayatSingkat(){
  const wrap = document.getElementById('riwayatMiniList');
  try{
    const res = await fetch(ENDPOINTS.riwayatSingkat + '?limit=5');
    const data = await res.json();
    const rows = data.data || [];
    if(rows.length === 0){ wrap.innerHTML = '<div class="loading-text">Belum ada riwayat kehadiran.</div>'; return; }
    wrap.innerHTML = rows.map(r => `
      <div class="mini-item">
        <div class="icon ${r.status === 'hadir' ? 'success' : 'warn'}">${statusIcon(r.status)}</div>
        <div class="body">
          <strong>${r.status.charAt(0).toUpperCase() + r.status.slice(1)} · ${convertTimeToLocal(r.jam_masuk, r.tanggal)}</strong>
          <span>${r.tanggal}${r.keterangan ? ' — ' + r.keterangan : ''}</span>
        </div>
      </div>`).join('');
  }catch(err){
    wrap.innerHTML = '<div class="loading-text">Gagal memuat riwayat.</div>';
  }
}

/* ---------------- FETCH: NOTIFIKASI (polling real-time) ---------------- */
let lastNotifIds = new Set();

function tampilkanToast(judul, pesan){
  const wrap = document.getElementById('toastWrap');
  if(!wrap) return;
  const el = document.createElement('div');
  el.className = 'toast';
  el.innerHTML =
    '<div class="t-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg></div>' +
    '<div><div class="t-title">' + judul + '</div><div class="t-msg">' + pesan + '</div></div>';
  wrap.appendChild(el);
  setTimeout(function(){ el.remove(); }, 6000);

  // Kirim juga Browser Web Notification jika izin sudah diberikan
  if ('Notification' in window && Notification.permission === 'granted') {
    try { new Notification(judul, { body: pesan }); } catch(e) {}
  }
}

// Minta izin Web Notification saat orang tua berinteraksi dengan tombol lonceng
bellBtn.addEventListener('click', () => {
  if ('Notification' in window && Notification.permission === 'default') {
    Notification.requestPermission().catch(() => {});
  }
});

async function loadNotifikasi(isPolling = false){
  try{
    const res = await fetch(ENDPOINTS.notifikasi);
    const data = await res.json();
    const items = data.data || [];
    const unread = data.unread_count || 0;

    const bellDot = document.getElementById('bellDot');
    bellDot.textContent = unread > 9 ? '9+' : unread;
    bellDot.classList.toggle('show', unread > 0);

    const list = document.getElementById('notifList');
    const miniList = document.getElementById('notifMiniList');

    if(items.length === 0){
      list.innerHTML = '<div class="notif-empty">Belum ada notifikasi.</div>';
      miniList.innerHTML = '<div class="loading-text">Belum ada notifikasi.</div>';
      lastNotifIds = new Set();
      return;
    }

    list.innerHTML = items.map(n => `
      <div class="notif-item ${n.is_read == 0 ? 'unread' : ''}" onclick="markAsRead(${n.id_notifikasi})">
        <span class="notif-dot-ind ${n.is_read == 0 ? '' : 'read'}"></span>
        <div class="body">
          <strong>${n.judul}</strong>
          <p>${n.pesan}</p>
          <time>${timeAgo(n.created_at)}</time>
        </div>
      </div>`).join('');

    miniList.innerHTML = items.slice(0,4).map(n => `
      <div class="mini-item">
        <div class="icon ${n.is_read == 0 ? 'warn' : 'success'}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
        </div>
        <div class="body">
          <strong>${n.judul}</strong>
          <span>${n.pesan}</span>
        </div>
      </div>`).join('');

    // Tampilkan Toast & refresh riwayat saat ada notifikasi baru pada polling
    if (isPolling) {
      let hasNew = false;
      items.forEach(n => {
        if (n.is_read == 0 && !lastNotifIds.has(n.id_notifikasi)) {
          tampilkanToast(n.judul, n.pesan);
          hasNew = true;
        }
      });
      if (hasNew) {
        loadStatusHariIni();
        loadRekapBulanan();
        loadRiwayatSingkat();
      }
    }
    lastNotifIds = new Set(items.map(n => n.id_notifikasi));
  }catch(err){
    console.error('Gagal memuat notifikasi', err);
  }
}

async function markAsRead(idNotifikasi){
  try{
    await fetch(ENDPOINTS.tandaiDibaca, {
      method:'POST',
      headers:{ 'Content-Type':'application/x-www-form-urlencoded' },
      body:`id_notifikasi=${idNotifikasi}`
    });
    loadNotifikasi();
  }catch(err){ console.error('Gagal menandai notifikasi', err); }
}

document.getElementById('btnMarkAllRead').addEventListener('click', async () => {
  try{
    await fetch(ENDPOINTS.tandaiDibaca, {
      method:'POST',
      headers:{ 'Content-Type':'application/x-www-form-urlencoded' },
      body:'semua=1'
    });
    loadNotifikasi();
  }catch(err){ console.error('Gagal menandai semua notifikasi', err); }
});

/* ---------------- LOGOUT ---------------- */
function handleLogout(){
  sessionStorage.removeItem('siapqr_push_prompted');
  SIAPModal.confirmLogout('../../actions/logout.php');
}

/* ---------------- INIT + POLLING ---------------- */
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

/* ---------------- WEB PUSH (SERVICE WORKER) ---------------- */
function urlBase64ToUint8Array(base64String) {
  const padding = '='.repeat((4 - base64String.length % 4) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const rawData = window.atob(base64);
  const outputArray = new Uint8Array(rawData.length);
  for (let i = 0; i < rawData.length; ++i) {
    outputArray[i] = rawData.charCodeAt(i);
  }
  return outputArray;
}

let swRegistration = null;

function renderPushState(state, message) {
  const titleEl = document.getElementById('pushTitle');
  const descEl = document.getElementById('pushDesc');
  const actionsEl = document.getElementById('pushActions');
  if (!titleEl || !descEl || !actionsEl) return;

  if (state === 'subscribed') {
    titleEl.textContent = 'Notifikasi HP Aktif';
    descEl.textContent = message || 'Kabar kehadiran anak akan langsung masuk ke HP Anda.';
    actionsEl.innerHTML =
      '<span class="push-badge-ok">● Aktif</span>' +
      '<button type="button" class="btn-push-outline" id="btnTestPush">Tes Notifikasi</button>' +
      '<button type="button" class="btn-push-outline" id="btnDisablePush">Nonaktifkan</button>';
    document.getElementById('btnTestPush').addEventListener('click', kirimTesPush);
    document.getElementById('btnDisablePush').addEventListener('click', nonaktifkanPush);
  } else if (state === 'unsupported') {
    titleEl.textContent = 'Notifikasi HP Tidak Tersedia';
    descEl.textContent = message || 'Perangkat ini belum mendukung notifikasi. Buka lewat Chrome (Android) atau Safari (iPhone).';
    actionsEl.innerHTML = '';
  } else if (state === 'insecure') {
    titleEl.textContent = 'Notifikasi HP Belum Tersedia';
    descEl.textContent = 'Notifikasi belum bisa diaktifkan karena koneksi halaman ini belum aman. Hubungi pihak sekolah.';
    actionsEl.innerHTML = '';
  } else if (state === 'denied') {
    titleEl.textContent = 'Notifikasi Diblokir';
    descEl.textContent = 'Izin notifikasi belum aktif. Buka pengaturan HP untuk mengizinkan notifikasi dari halaman ini.';
    actionsEl.innerHTML =
      '<button type="button" class="btn-push" id="btnGuidePerm">Cara Aktifkan di Pengaturan</button>' +
      '<button type="button" class="btn-push-outline" id="btnRecheckPerm">Cek Ulang</button>';
    document.getElementById('btnGuidePerm').addEventListener('click', tampilkanPanduanPengaturanHP);
    document.getElementById('btnRecheckPerm').addEventListener('click', function(){ window.location.reload(); });
  } else {
    titleEl.textContent = 'Notifikasi Kehadiran di HP';
    descEl.textContent = message || 'Aktifkan agar kabar kehadiran anak langsung masuk ke HP Anda.';
    actionsEl.innerHTML = '<button type="button" class="btn-push" id="btnEnablePush">Aktifkan Notifikasi HP</button>';
    document.getElementById('btnEnablePush').addEventListener('click', aktifkanPush);
  }
}

async function initWebPush() {
  if (!window.isSecureContext) {
    renderPushState('insecure');
    return;
  }
  if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
    renderPushState('unsupported');
    return;
  }
  if (Notification.permission === 'denied') {
    renderPushState('denied');
    return;
  }

  try {
    swRegistration = await navigator.serviceWorker.register('../../sw.js', { scope: '../../' });
    const existingSub = await swRegistration.pushManager.getSubscription();
    if (existingSub && Notification.permission === 'granted') {
      // Pastikan tersimpan di server
      await fetch(ENDPOINTS.savePushSub, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'subscribe', ...existingSub.toJSON() })
      });
      renderPushState('subscribed');
    } else {
      renderPushState('idle');
      tampilkanPopupAktivasiNotif();
    }
  } catch (err) {
    console.error('Gagal inisialisasi Service Worker:', err);
    renderPushState('unsupported', 'Notifikasi belum bisa diaktifkan di perangkat ini.');
  }
}

function tampilkanPanduanPengaturanHP() {
  SIAPModal.alert({
    title: 'Aktifkan Izin Notifikasi di HP',
    message: 'Android (Chrome): Ketuk ikon gembok di bagian atas layar → Izin → aktifkan Notifikasi, lalu muat ulang.\n\niPhone (Safari): Ketuk Bagikan → Tambahkan ke Layar Utama, lalu buka dari sana dan izinkan notifikasi.',
    type: 'warning',
    icon: 'bell',
    buttonText: 'Mengerti'
  });
}

function tampilkanPopupAktivasiNotif() {
  if (!window.SIAPModal) return;
  if (sessionStorage.getItem('siapqr_push_prompted') === '1') return;
  sessionStorage.setItem('siapqr_push_prompted', '1');

  setTimeout(function() {
    let triggered = false;
    function jalankanAktivasi() {
      if (triggered) return;
      triggered = true;
      aktifkanPush();
    }

    SIAPModal.confirm({
      title: 'Aktifkan Notifikasi Kehadiran HP?',
      message: 'Ketuk "Aktifkan Sekarang", lalu pilih "Izinkan" agar kabar kehadiran anak langsung masuk ke HP Anda.',
      confirmText: 'Aktifkan Sekarang',
      cancelText: 'Nanti Saja',
      type: 'primary',
      icon: 'bell',
      // Dipanggil sinkron dalam klik tombol agar dialog izin perangkat langsung muncul di Android/iOS
      onConfirm: jalankanAktivasi
    }).then(function(ok) {
      if (ok) jalankanAktivasi();
    });
  }, 450);
}

async function aktifkanPush() {
  const btn = document.getElementById('btnEnablePush');
  if (btn) { btn.disabled = true; btn.textContent = 'Meminta izin...'; }
  try {
    // PENTING: Panggil Notification.requestPermission() PERTAMA KALI secara sinkron dalam klik user
    const perm = await Notification.requestPermission();
    if (perm !== 'granted') {
      if (perm === 'denied') {
        renderPushState('denied');
        tampilkanPanduanPengaturanHP();
      } else {
        renderPushState('idle', 'Izin belum diberikan. Ketuk "Aktifkan Notifikasi HP" untuk mencoba lagi.');
      }
      return;
    }

    if (btn) btn.textContent = 'Mendaftarkan perangkat...';
    if (!swRegistration) {
      swRegistration = await navigator.serviceWorker.register('../../sw.js', { scope: '../../' });
    }
    const readyReg = await navigator.serviceWorker.ready;

    const keyRes = await fetch(ENDPOINTS.vapidKey);
    const keyData = await keyRes.json();
    if (!keyData.success || !keyData.publicKey) {
      throw new Error('Layanan notifikasi belum siap. Hubungi pihak sekolah.');
    }

    let sub = await readyReg.pushManager.getSubscription();
    if (!sub) {
      sub = await readyReg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(keyData.publicKey)
      });
    }

    const saveRes = await fetch(ENDPOINTS.savePushSub, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'subscribe', ...sub.toJSON() })
    });
    const saveData = await saveRes.json();
    if (saveData.success) {
      renderPushState('subscribed');
      // Langsung tampilkan notifikasi di bar notifikasi HP sebagai konfirmasi aktif
      try {
        const iconUrl = new URL('../../assets/img/siswa/default.png', window.location.href).href;
        await readyReg.showNotification('Notifikasi SIAP QR Aktif', {
          body: 'Kabar kehadiran anak Anda akan langsung masuk ke HP ini.',
          icon: iconUrl,
          badge: iconUrl,
          vibrate: [200, 100, 200]
        });
      } catch (e) {}
      tampilkanToast('Notifikasi HP Aktif', saveData.message);
    } else {
      throw new Error(saveData.message || 'Gagal mengaktifkan notifikasi.');
    }
  } catch (err) {
    console.error('Gagal mengaktifkan push:', err);
    SIAPModal.alert({
      title: 'Gagal Mengaktifkan Notifikasi',
      message: 'Notifikasi gagal diaktifkan. Silakan coba lagi.',
      type: 'danger',
      icon: 'warning'
    });
    renderPushState('idle');
  }
}

async function nonaktifkanPush() {
  try {
    if (!swRegistration) return;
    const sub = await swRegistration.pushManager.getSubscription();
    if (sub) {
      await fetch(ENDPOINTS.savePushSub, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'unsubscribe', endpoint: sub.endpoint })
      });
      await sub.unsubscribe();
    }
    renderPushState('idle', 'Notifikasi HP dinonaktifkan.');
  } catch (err) {
    console.error('Gagal menonaktifkan push:', err);
  }
}

async function kirimTesPush() {
  const btn = document.getElementById('btnTestPush');
  if (btn) { btn.disabled = true; btn.textContent = 'Mengirim...'; }
  try {
    const res = await fetch(ENDPOINTS.testPush, { method: 'POST' });
    const data = await res.json();
    if (data.success) {
      tampilkanToast('Notifikasi Terkirim', data.message);
    } else {
      SIAPModal.alert({
        title: 'Gagal Mengirim Notifikasi',
        message: data.message || 'Gagal mengirim tes notifikasi.',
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
    if (btn) { btn.disabled = false; btn.textContent = 'Tes Notifikasi'; }
  }
}

function initDashboard(){
  loadAnakSaya();
  loadStatusHariIni();
  loadRekapBulanan();
  loadRiwayatSingkat();
  loadNotifikasi(false);
  initWebPush();
}
initDashboard();
setInterval(() => { loadNotifikasi(true); loadStatusHariIni(); }, POLLING_INTERVAL_MS);
</script>
</body>
</html>