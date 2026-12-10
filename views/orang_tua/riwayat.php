<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'orang_tua') {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
require_once '../../config/database.php';

$id_user = $_SESSION['id_user'];

// Cari data anak
$q_siswa = mysqli_query($conn, "SELECT s.nisn, s.nama_siswa, s.foto_siswa, k.nama_kelas 
                                FROM siswa s 
                                LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                                WHERE s.id_orang_tua = '$id_user' LIMIT 1");
$child = mysqli_fetch_assoc($q_siswa);
$nisn = $child ? $child['nisn'] : '';
$nama_siswa = $child ? $child['nama_siswa'] : 'Belum Tertaut';
$nama_kelas = $child ? $child['nama_kelas'] : '-';
$foto_siswa = $child && $child['foto_siswa'] ? $child['foto_siswa'] : 'assets/img/siswa/default.png';

// Ambil riwayat lengkap absensi anak
$riwayat_list = [];
if (!empty($nisn)) {
    $res_absen = mysqli_query($conn, "SELECT tanggal, jam_masuk, status, keterangan FROM absensi WHERE nisn = '$nisn' ORDER BY tanggal DESC, jam_masuk DESC");
    while ($row = mysqli_fetch_assoc($res_absen)) {
        $riwayat_list[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Kehadiran — SIAP QR</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%234F46E5'><rect x='3' y='3' width='7' height='7' rx='1.5'/><rect x='14' y='3' width='7' height='7' rx='1.5'/><rect x='3' y='14' width='7' height='7' rx='1.5'/><rect x='14' y='14' width='7' height='7' rx='1.5' fill='%232DD4BF'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#F7F8FB; --surface:#FFFFFF; --surface-alt:#F1F3F9; --border:#E4E7F0;
    --text:#1B2140; --text-muted:#6B7280; --text-faint:#9CA3AF;
    --primary:#4F46E5; --primary-dark:#4338CA; --primary-light:#EEF0FF;
    --accent:#14B8A6; --radius:14px; --radius-sm:9px;
    --shadow-sm:0 1px 2px rgba(27,33,64,.06);
    --font-display:'Plus Jakarta Sans', sans-serif; --font-body:'Inter', sans-serif;
    --sidebar-w:248px;
    --success:#16A34A; --success-light:#EAFBEF;
    --warning:#D97706; --warning-light:#FEF3E2;
    --danger:#DC2626; --danger-light:#FEECEC;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{ font-family:var(--font-body); color:var(--text); background:var(--bg); min-height:100vh; }
  
  /* ================= SIDEBAR ================= */
  .sidebar{
    position:fixed; top:0; left:0; bottom:0; width:var(--sidebar-w);
    background:linear-gradient(180deg,#3730A3 0%, #4338CA 100%); color:#fff;
    display:flex; flex-direction:column; padding:26px 18px; z-index:40;
  }
  .sb-brand{ display:flex; align-items:center; gap:11px; padding:0 6px 26px; }
  .sb-brand .mark{ width:38px; height:38px; border-radius:10px; background:rgba(255,255,255,.15); display:flex; align-items:center; justify-content:center; }
  .sb-brand .mark svg{ width:20px; height:20px; }
  .sb-brand .name{ font-family:var(--font-display); font-weight:800; font-size:17px; }
  .sb-brand .name span{ color:#99F6E4; }
  .sb-section-label{ font-family:var(--font-mono); font-size:10.5px; letter-spacing:.1em; text-transform:uppercase; color:#A5B4FC; padding:14px 12px 8px; }
  .sb-nav{ display:flex; flex-direction:column; gap:3px; }
  .sb-nav a{ display:flex; align-items:center; gap:11px; padding:10.5px 12px; border-radius:10px; font-size:13.8px; font-weight:600; color:#D9DCF5; text-decoration:none; }
  .sb-nav a svg{ width:18px; height:18px; opacity:.85; }
  .sb-nav a:hover{ background:rgba(255,255,255,.08); color:#fff; }
  .sb-nav a.active{ background:rgba(255,255,255,.16); color:#fff; }
  
  .sb-footer{ margin-top:auto; border-top:1px solid rgba(255,255,255,.14); padding-top:16px; }
  .sb-child-mini{ display:flex; align-items:center; gap:10px; padding:8px 10px; border-radius:10px; background:rgba(255,255,255,.07); margin-bottom:10px; }
  .sb-child-mini img{ width:34px; height:34px; border-radius:9px; object-fit:cover; background:#fff; }
  .sb-child-mini small{ display:block; color:#C7D2FE; font-size:10.5px; }
  .sb-child-mini strong{ display:block; font-size:12.5px; }
  .sb-logout{ display:flex; align-items:center; gap:9px; font-size:13px; font-weight:600; color:#FCA5A5; padding:9px 10px; border-radius:10px; cursor:pointer; }
  .sb-logout:hover{ background:rgba(220,38,38,.15); }
  
  /* ================= MAIN ================= */
  .main{ margin-left:var(--sidebar-w); min-height:100vh; }
  .topbar{ position:sticky; top:0; z-index:30; background:rgba(247,248,251,.9); backdrop-filter:blur(8px); display:flex; align-items:center; justify-content:space-between; padding:18px 32px; border-bottom:1px solid var(--border); }
  .topbar h1{ font-family:var(--font-display); font-size:21px; font-weight:800; }
  .topbar .sub{ font-size:12.5px; color:var(--text-muted); margin-top:2px; }
  
  .content{ padding:28px 32px 60px; }
  .panel{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:24px; box-shadow:var(--shadow-sm); }
  .panel-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:18px; }
  .panel-head h3{ font-family:var(--font-display); font-size:16px; font-weight:700; }
  
  table{ width:100%; border-collapse:collapse; font-size:13.5px; }
  th{ text-align:left; padding:12px 14px; background:var(--surface-alt); color:var(--text-muted); font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:0.04em; }
  td{ padding:14px; border-bottom:1px solid var(--border); }
  .pill{ font-size:11px; font-weight:700; padding:4px 10px; border-radius:99px; display:inline-block; font-family:var(--font-display); }
  .pill.hadir{ background:var(--success-light); color:var(--success); }
  .pill.terlambat{ background:var(--warning-light); color:var(--warning); }
  .pill.izin,.pill.sakit{ background:var(--primary-light); color:var(--primary); }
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
    <div class="sb-brand">
      <div class="mark"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3zM19 14h2v2h-2zM14 19h2v2h-2zM19 19h2v2h-2z"/></svg></div>
      <div class="name">SIAP<span>QR</span></div>
    </div>
    <div class="sb-section-label">Menu Orang Tua</div>
    <nav class="sb-nav">
      <a href="dashboard.php">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
        Dashboard
      </a>
      <a href="riwayat.php" class="active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 5v5h5"/><path d="M12 8v5l3 2"/></svg>
        Riwayat Kehadiran
      </a>
    </nav>
    <div class="sb-footer">
      <div class="sb-child-mini">
        <img src="../../<?= htmlspecialchars($foto_siswa); ?>" alt="">
        <div>
          <strong><?= htmlspecialchars($nama_siswa); ?></strong>
          <small><?= htmlspecialchars($nama_kelas); ?></small>
        </div>
      </div>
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
          <h1>Riwayat Kehadiran</h1>
          <div class="sub">Catatan kehadiran anak Anda</div>
        </div>
      </div>
      <div class="topbar-right">
        <?php include '../../includes/live_clock.php'; ?>
        <div class="user-chip">
          <img src="../../assets/img/siswa/default.png" alt="">
          <span><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
        </div>
      </div>
    </div>

    <div class="content">
      <section class="panel">
        <div class="panel-head"><h3>Riwayat Kehadiran Harian</h3></div>
        <table>
          <thead>
            <tr>
              <th>Hari & Tanggal</th>
              <th>Jam Masuk</th>
              <th>Status</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($riwayat_list)): ?>
              <tr><td colspan="4" style="text-align:center; color:var(--text-faint); padding:24px 0;">Belum ada riwayat absensi tercatat.</td></tr>
            <?php else: ?>
              <?php
                $hari_id = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
                $bln_id  = ['Jan'=>'Jan','Feb'=>'Feb','Mar'=>'Mar','Apr'=>'Apr','May'=>'Mei','Jun'=>'Jun','Jul'=>'Jul','Aug'=>'Agu','Sep'=>'Sep','Oct'=>'Okt','Nov'=>'Nov','Dec'=>'Des'];
                foreach ($riwayat_list as $r):
                  $ts = strtotime($r['tanggal']);
                  $tgl_indo = ($hari_id[date('l', $ts)] ?? date('l', $ts)) . ', ' . date('d', $ts) . ' ' . ($bln_id[date('M', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
              ?>
                <tr>
                  <td data-label="Hari & Tanggal"><b><?= $tgl_indo; ?></b></td>
                  <td data-label="Jam Masuk" style="font-family:var(--font-mono);"><span class="local-time" data-time="<?= $r['jam_masuk']; ?>" data-date="<?= $r['tanggal']; ?>"><?= $r['jam_masuk']; ?></span></td>
                  <td data-label="Status"><span class="pill <?= $r['status']; ?>"><?= ucfirst($r['status']); ?></span></td>
                  <td data-label="Keterangan" style="color:var(--text-muted);"><?= !empty($r['keterangan']) ? htmlspecialchars($r['keterangan']) : '-'; ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </section>
    </div>
  </div>

  <script src="../../assets/js/confirm-modal.js"></script>
  <script>
    function convertTimeToLocal(timeStr) {
      if (!timeStr || timeStr === '--:--:--') return timeStr;
      return timeStr;
    }

    function handleLogout() {
      SIAPModal.confirmLogout('../../actions/logout.php');
    }

    // Convert all PHP-rendered server times to local client times
    document.addEventListener("DOMContentLoaded", function() {
      document.querySelectorAll('.local-time').forEach(el => {
        const t = el.getAttribute('data-time');
        const d = el.getAttribute('data-date');
        el.textContent = convertTimeToLocal(t, d);
      });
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
</script>
</body>
</html>
