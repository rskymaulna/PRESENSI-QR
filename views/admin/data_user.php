<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
require_once '../../config/database.php';

$error = '';
$success = '';

// Handle tambah/edit user
if (isset($_POST['simpan_user'])) {
    $id_user = isset($_POST['id_user']) ? trim($_POST['id_user']) : '';
    $username = trim($_POST['username']);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);

    if (empty($username) || empty($nama_lengkap) || empty($role)) {
        $error = 'Lengkapi semua kolom yang wajib diisi.';
    } else {
        if (empty($id_user)) {
            // Tambah Baru: Password wajib & role orang_tua dibuat otomatis lewat Data Siswa
            if (!in_array($role, ['admin', 'guru_bk', 'wali_kelas'], true)) {
                $error = 'Akun Orang Tua dibuat otomatis saat menambahkan siswa di menu Data Siswa.';
            } elseif (empty($password)) {
                $error = 'Kata sandi wajib diisi untuk pengguna baru.';
            } else {
                // Periksa apakah username sudah ada
                $check = mysqli_query($conn, "SELECT id_user FROM users WHERE username = '" . mysqli_real_escape_string($conn, $username) . "'");
                if (mysqli_num_rows($check) > 0) {
                    $error = 'Username sudah terdaftar.';
                } else {
                    $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, "ssss", $username, $pass_hash, $nama_lengkap, $role);
                    if (mysqli_stmt_execute($stmt)) {
                        $success = 'Pengguna berhasil ditambahkan.';
                    } else {
                        $error = 'Gagal menambahkan pengguna.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
        } else {
            // Edit: Periksa keunikan username
            $check = mysqli_query($conn, "SELECT id_user FROM users WHERE username = '" . mysqli_real_escape_string($conn, $username) . "' AND id_user != $id_user");
            if (mysqli_num_rows($check) > 0) {
                $error = 'Username baru sudah digunakan pengguna lain.';
            } else {
                if (!empty($password)) {
                    // Update dengan password baru
                    $pass_hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = mysqli_prepare($conn, "UPDATE users SET username = ?, password = ?, nama_lengkap = ?, role = ? WHERE id_user = ?");
                    mysqli_stmt_bind_param($stmt, "ssssi", $username, $pass_hash, $nama_lengkap, $role, $id_user);
                } else {
                    // Update tanpa password baru
                    $stmt = mysqli_prepare($conn, "UPDATE users SET username = ?, nama_lengkap = ?, role = ? WHERE id_user = ?");
                    mysqli_stmt_bind_param($stmt, "sssi", $username, $nama_lengkap, $role, $id_user);
                }
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Pengguna berhasil diperbarui.';
                } else {
                    $error = 'Gagal memperbarui pengguna.';
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// Handle hapus user
if (isset($_GET['hapus'])) {
    $id_del = (int)$_GET['hapus'];
    // Cegah admin menghapus dirinya sendiri
    if ($id_del === (int)$_SESSION['id_user']) {
        $error = 'Anda tidak dapat menghapus akun Anda sendiri.';
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_del);
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Pengguna berhasil dihapus.';
        } else {
            $error = 'Gagal menghapus pengguna.';
        }
        mysqli_stmt_close($stmt);
    }
    header("Location: data_user.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}

if (isset($_GET['success'])) $success = $_GET['success'];
if (isset($_GET['error'])) $error = $_GET['error'];

// Ambil daftar pengguna
$user_list = [];
$res_user = mysqli_query($conn, "SELECT id_user, username, nama_lengkap, role, created_at FROM users ORDER BY role ASC, username ASC");
while ($u = mysqli_fetch_assoc($res_user)) {
    $user_list[] = $u;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Pengguna — SIAP QR</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%234F46E5'><rect x='3' y='3' width='7' height='7' rx='1.5'/><rect x='14' y='3' width='7' height='7' rx='1.5'/><rect x='3' y='14' width='7' height='7' rx='1.5'/><rect x='14' y='14' width='7' height='7' rx='1.5' fill='%232DD4BF'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#F7F8FB; --surface:#FFFFFF; --surface-alt:#F1F3F9; --border:#E4E7F0;
    --text:#1B2140; --text-muted:#6B7280; --text-faint:#9CA3AF;
    --primary:#4F46E5; --primary-dark:#4338CA; --primary-light:#EEF0FF;
    --accent:#14B8A6; --hadir:#16A34A; --alpha:#DC2626; --alpha-light:#FEE2E2;
    --radius:14px; --radius-sm:10px;
    --font-display:'Plus Jakarta Sans', sans-serif; --font-body:'Inter', sans-serif; --font-mono:'JetBrains Mono', monospace;
    --sidebar-w:248px;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{ font-family:var(--font-body); background:var(--bg); color:var(--text); }
  .sidebar{ position:fixed; top:0; left:0; bottom:0; width:var(--sidebar-w); background:var(--surface); border-right:1px solid var(--border); display:flex; flex-direction:column; padding:22px 16px; z-index:20; }
  .side-brand{ display:flex; align-items:center; gap:10px; padding:0 8px 22px; }
  .side-brand .mark{ width:34px; height:34px; border-radius:9px; background:var(--primary); display:flex; align-items:center; justify-content:center; }
  .side-brand span{ font-family:var(--font-display); font-weight:800; font-size:15.5px; } .side-brand span em{ color:var(--primary); font-style:normal; }
  .nav-group{ margin-bottom:18px; } .nav-group .label{ font-size:10.5px; text-transform:uppercase; letter-spacing:.08em; color:var(--text-faint); padding:0 12px; margin-bottom:8px; font-weight:600; }
  .nav-item{ display:flex; align-items:center; gap:11px; padding:10px 12px; border-radius:var(--radius-sm); color:var(--text-muted); text-decoration:none; font-size:13.8px; font-weight:500; margin-bottom:2px; }
  .nav-item:hover{ background:var(--surface-alt); color:var(--text); }
  .nav-item.active{ background:var(--primary-light); color:var(--primary-dark); font-weight:700; }
  .nav-footer{ margin-top:auto; padding:14px 12px; border-top:1px solid var(--border); }
  .nav-user{ display:flex; align-items:center; gap:10px; } .nav-user img{ width:36px; height:36px; border-radius:10px; object-fit:cover; background:var(--surface-alt); }
  .nav-user .nu-name{ font-size:13px; font-weight:700; } .nav-user .nu-role{ font-size:11px; color:var(--text-faint); }
  .btn-logout{ margin-top:12px; width:100%; padding:9px; border-radius:var(--radius-sm); border:1px solid var(--border); background:var(--surface); color:var(--text-muted); font-size:12.5px; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:7px; }
  .btn-logout:hover{ background:var(--alpha-light); color:var(--alpha); border-color:#FCA5A5; }
  .main{ margin-left:var(--sidebar-w); min-height:100vh; }
  .topbar{ position:sticky; top:0; z-index:10; background:rgba(247,248,251,.85); backdrop-filter:blur(8px); border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; padding:16px 32px; }
  .topbar h1{ font-family:var(--font-display); font-size:19px; font-weight:800; }
  .topbar .sub{ font-size:12.5px; color:var(--text-faint); margin-top:2px; }
  .content{ padding:26px 32px 48px; display:grid; grid-template-columns:1.6fr 1fr; gap:24px; }
  .panel{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:20px; }
  .panel-head{ display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px; flex-wrap:wrap; }
  .panel-head h3{ font-family:var(--font-display); font-size:15px; font-weight:700; }
  .count-pill{ font-size:11.5px; font-weight:600; color:var(--text-muted); background:var(--surface-alt); border:1px solid var(--border); padding:4px 10px; border-radius:99px; font-family:var(--font-mono); }
  .filter-bar{ display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
  .filter-search{ position:relative; flex:1; min-width:190px; }
  .filter-search svg{ position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-faint); pointer-events:none; }
  .filter-search input{ width:100%; padding:9.5px 12px 9.5px 36px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface-alt); font-size:13px; font-family:var(--font-body); color:var(--text); outline:none; transition:border-color .15s, background .15s; }
  .filter-search input:focus{ border-color:var(--primary); background:#fff; }
  .filter-select{ padding:9.5px 12px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface-alt); font-size:13px; font-family:var(--font-body); color:var(--text); outline:none; cursor:pointer; min-width:155px; transition:border-color .15s, background .15s; }
  .filter-select:focus{ border-color:var(--primary); background:#fff; }
  .filter-entries{ display:inline-flex; align-items:center; gap:7px; font-size:12.5px; color:var(--text-muted); white-space:nowrap; }
  .filter-entries select{ padding:9px 10px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface-alt); font-size:13px; font-family:var(--font-mono); color:var(--text); outline:none; cursor:pointer; }
  .filter-entries select:focus{ border-color:var(--primary); background:#fff; }
  .table-pagination{ display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-top:16px; padding-top:14px; border-top:1px solid var(--border); font-size:12.5px; color:var(--text-muted); }
  .pg-controls{ display:flex; align-items:center; gap:6px; }
  .pg-btn{ padding:6px 11px; border-radius:8px; border:1px solid var(--border); background:var(--surface); color:var(--text); font-size:12.5px; font-weight:600; cursor:pointer; transition:background .15s, border-color .15s; }
  .pg-btn:hover:not(:disabled){ background:var(--surface-alt); border-color:var(--primary); color:var(--primary); }
  .pg-btn:disabled{ opacity:.45; cursor:not-allowed; }
  .pg-page{ font-family:var(--font-mono); font-size:12px; color:var(--text-muted); padding:0 6px; }
  .empty-row td{ text-align:center; color:var(--text-faint); padding:28px 12px; font-size:13px; }
  table{ width:100%; border-collapse:collapse; font-size:13px; }
  th{ text-align:left; padding:11px 12px; background:var(--surface-alt); color:var(--text-muted); font-weight:700; font-size:11px; text-transform:uppercase; letter-spacing:.05em; white-space:nowrap; }
  th:first-child{ border-radius:8px 0 0 8px; }
  th:last-child{ border-radius:0 8px 8px 0; }
  td{ padding:13px 12px; border-bottom:1px solid var(--border); vertical-align:middle; line-height:1.45; }
  tbody tr:last-child td{ border-bottom:none; }
  .col-nowrap{ white-space:nowrap; }
  .col-username{ font-family:var(--font-mono); font-size:12.5px; font-weight:600; color:var(--text); white-space:nowrap; }
  .col-date{ font-family:var(--font-mono); font-size:12px; color:var(--text-muted); white-space:nowrap; font-variant-numeric:tabular-nums; }
  .role-badge{ display:inline-flex; align-items:center; justify-content:center; white-space:nowrap; line-height:1; font-size:11.5px; font-weight:700; padding:6px 11px; border-radius:99px; font-family:var(--font-display); letter-spacing:.01em; }
  .role-badge.admin{ background:#EEF0FF; color:#4F46E5; }
  .role-badge.guru_bk{ background:#F5F3FF; color:#7C3AED; }
  .role-badge.wali_kelas{ background:#E0F2FE; color:#0284C7; }
  .role-badge.orang_tua{ background:#E6FBF6; color:#0D9488; }
  .alert{ padding:10px 14px; border-radius:var(--radius-sm); font-size:13px; margin-bottom:16px; }
  .alert.error{ background:#FEE2E2; color:#B91C1C; border:1px solid #FCA5A5; }
  .alert.success{ background:#DCFCE7; color:#15803D; border:1px solid #86EFAC; }
  .field{ margin-bottom:16px; }
  .field label{ display:flex; align-items:center; gap:6px; font-size:12.5px; font-weight:700; margin-bottom:6px; color:var(--text); }
  .field .input-icon-wrap{ position:relative; }
  .field .input-icon-wrap > .fi-ic{ position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-faint); pointer-events:none; display:flex; align-items:center; transition:color .15s; }
  .field .input-icon-wrap:focus-within > .fi-ic{ color:var(--primary); }
  .field input, .field select{ width:100%; padding:10.5px 12px 10.5px 38px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface-alt); font-size:13.5px; font-family:var(--font-body); color:var(--text); outline:none; transition:border-color .15s, background .15s, box-shadow .15s; }
  .field input:focus, .field select:focus{ border-color:var(--primary); background:#fff; box-shadow:0 0 0 3px var(--primary-light); }
  .field .toggle-eye{ position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-faint); cursor:pointer; padding:4px; display:flex; align-items:center; border-radius:6px; }
  .field .toggle-eye:hover{ color:var(--text-muted); background:var(--surface-alt); }
  .form-head-wrap{ display:flex; align-items:center; gap:12px; }
  .form-head-ic{ width:40px; height:40px; border-radius:11px; background:var(--primary-light); color:var(--primary); display:flex; align-items:center; justify-content:center; flex:none; }
  .form-head-ic.is-edit{ background:#FEF3C7; color:#D97706; }
  .form-head-sub{ font-size:11.8px; color:var(--text-faint); margin-top:2px; font-weight:400; }
  .btn-primary{ width:100%; padding:11.5px 14px; border-radius:var(--radius-sm); border:none; background:var(--primary); color:#fff; font-family:var(--font-display); font-weight:700; font-size:13.5px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; gap:8px; transition:background .15s, transform .1s; }
  .btn-primary:hover{ background:var(--primary-dark); }
  .btn-primary:active{ transform:scale(.99); }
  .btn-cancel{ display:block; text-align:center; margin-top:10px; font-size:12.5px; color:var(--text-muted); text-decoration:none; }
  .row-actions{ display:flex; gap:6px; justify-content:flex-end; }
  .row-actions a{ width:30px; height:30px; border-radius:8px; border:1px solid var(--border); background:var(--surface); display:flex; align-items:center; justify-content:center; color:var(--text-muted); text-decoration:none; }
  .row-actions a:hover{ background:var(--surface-alt); }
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
      grid-template-columns: 1fr !important;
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
    <div class="side-brand"><div class="mark"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg></div><span>SIAP<em>QR</em></span></div>
    <nav class="nav-group">
      <div class="label">Menu Utama</div>
      <a href="dashboard.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg> Dashboard</a>
      <a href="data_siswa.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg> Data Siswa</a>
      <a href="data_kelas.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 4v16"/></svg> Data Kelas</a>
      <a href="data_user.php" class="nav-item active"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg> Data Pengguna</a>
      <a href="cetak_kartu.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg> Cetak Kartu</a>
      <a href="scan_qr.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4" rx=".5"/><rect x="13" y="7" width="4" height="4" rx=".5"/><rect x="7" y="13" width="4" height="4" rx=".5"/><path d="M13 13h4v4h-4z"/></svg> Scan QR Absensi</a>
    </nav>
    <div class="nav-footer">
      <div class="nav-user"><img src="../../assets/img/siswa/default.png" alt=""><div><div class="nu-name"><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></div><div class="nu-role">Administrator</div></div></div>
      <button class="btn-logout" onclick="SIAPModal.confirmLogout('../../actions/logout.php')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg> Keluar</button>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div style="display:flex; align-items:center; gap:8px;">
        <button class="menu-toggle" id="menuToggle"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <div><h1>Data Pengguna</h1><div class="sub">Kelola akun Admin, Guru BK, Wali Kelas, dan Orang Tua</div></div>
      </div>
      <div class="topbar-right">
        <?php include '../../includes/live_clock.php'; ?>
      </div>
    </header>

    <div class="content">
      <!-- Tabel Pengguna -->
      <section class="panel">
        <div class="panel-head">
          <h3>Daftar Akun Pengguna</h3>
          <span class="count-pill" id="userCountBadge"><?= count($user_list); ?> pengguna</span>
        </div>
        <div class="filter-bar">
          <div class="filter-search">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" id="searchUser" placeholder="Cari username atau nama lengkap...">
          </div>
          <select id="filterRole" class="filter-select" aria-label="Filter berdasarkan peran">
            <option value="">Semua Peran</option>
            <option value="admin">Admin</option>
            <option value="guru_bk">Guru BK</option>
            <option value="wali_kelas">Wali Kelas</option>
            <option value="orang_tua">Orang Tua</option>
          </select>
          <label class="filter-entries" for="entriesPerPage">
            <span>Tampilkan</span>
            <select id="entriesPerPage" aria-label="Jumlah data per halaman">
              <option value="10" selected>10</option>
              <option value="25">25</option>
              <option value="50">50</option>
              <option value="100">100</option>
            </select>
          </label>
        </div>
        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr>
                <th>Username</th>
                <th>Nama Lengkap</th>
                <th>Peran</th>
                <th>Tgl Dibuat</th>
                <th style="text-align:right;">Aksi</th>
              </tr>
            </thead>
            <tbody id="tabelPengguna">
              <?php
              $role_labels = [
                'admin'      => 'Admin',
                'guru_bk'    => 'Guru BK',
                'wali_kelas' => 'Wali Kelas',
                'orang_tua'  => 'Orang Tua',
              ];
              ?>
              <?php foreach ($user_list as $u): ?>
                <tr class="user-row" data-role="<?= htmlspecialchars($u['role']); ?>" data-search="<?= htmlspecialchars(strtolower($u['username'] . ' ' . $u['nama_lengkap'])); ?>">
                  <td data-label="Username" class="col-username"><?= htmlspecialchars($u['username']); ?></td>
                  <td data-label="Nama Lengkap"><?= htmlspecialchars($u['nama_lengkap']); ?></td>
                  <td data-label="Peran" class="col-nowrap"><span class="role-badge <?= htmlspecialchars($u['role']); ?>"><?= $role_labels[$u['role']] ?? ucwords(str_replace('_', ' ', $u['role'])); ?></span></td>
                  <td data-label="Tgl Dibuat" class="col-date"><?= date('d/m/Y', strtotime($u['created_at'])); ?></td>
                  <td data-label="Aksi">
                    <div class="row-actions">
                      <a href="data_user.php?edit=<?= $u['id_user']; ?>&username=<?= urlencode($u['username']); ?>&nama=<?= urlencode($u['nama_lengkap']); ?>&role=<?= $u['role']; ?>" title="Edit"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></a>
                      <?php if ($u['id_user'] !== (int)$_SESSION['id_user']): ?>
                        <a href="data_user.php?hapus=<?= $u['id_user']; ?>" class="danger" title="Hapus" onclick="return SIAPModal.confirmLink(event, this.href, { title: 'Hapus Akun Pengguna?', message: 'Hapus akun <?= htmlspecialchars($u['username'], ENT_QUOTES); ?>? Tindakan ini tidak dapat dibatalkan.', confirmText: 'Ya, Hapus', type: 'danger' })"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></a>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              <tr class="empty-row" id="emptyFilterRow" style="display:none;">
                <td colspan="5">Data pengguna tidak ditemukan.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="table-pagination" id="userPagination">
          <span id="pgUserInfo">Menampilkan 0 dari 0 pengguna</span>
          <div class="pg-controls">
            <button type="button" class="pg-btn" id="pgUserPrev">‹ Sebelumnya</button>
            <span class="pg-page" id="pgUserPage">1 / 1</span>
            <button type="button" class="pg-btn" id="pgUserNext">Berikutnya ›</button>
          </div>
        </div>
      </section>

      <!-- Form Tambah/Edit -->
      <section class="panel" id="formPanel">
        <?php
        $edit_id = isset($_GET['edit']) ? $_GET['edit'] : '';
        $edit_username = isset($_GET['edit']) ? $_GET['username'] : '';
        $edit_nama = isset($_GET['edit']) ? $_GET['nama'] : '';
        $edit_role = isset($_GET['edit']) ? $_GET['role'] : '';
        ?>
        <div class="panel-head">
          <div class="form-head-wrap">
            <div class="form-head-ic <?= empty($edit_id) ? '' : 'is-edit' ?>">
              <?php if (empty($edit_id)): ?>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
              <?php else: ?>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
              <?php endif; ?>
            </div>
            <div>
              <h3><?= empty($edit_id) ? 'Tambah Pengguna Baru' : 'Edit Pengguna' ?></h3>
              <div class="form-head-sub"><?= empty($edit_id) ? 'Buat akun Admin, Guru BK, atau Wali Kelas' : 'Ubah data akun pengguna' ?></div>
            </div>
          </div>
        </div>
        
        <?php if (!empty($error)): ?><div class="alert error"><?= $error ?></div><?php endif; ?>
        <?php if (!empty($success)): ?><div class="alert success"><?= $success ?></div><?php endif; ?>

        <form action="data_user.php" method="POST" autocomplete="off">
          <input type="hidden" name="id_user" value="<?= htmlspecialchars($edit_id) ?>">
          <div class="field">
            <label for="inputUsername">Username</label>
            <div class="input-icon-wrap">
              <span class="fi-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"/></svg></span>
              <input type="text" id="inputUsername" name="username" value="<?= htmlspecialchars($edit_username) ?>" placeholder="mis. bk.andini, wali.rudi" autocomplete="new-username" required>
            </div>
          </div>
          <div class="field">
            <label for="inputNamaLengkap">Nama Lengkap</label>
            <div class="input-icon-wrap">
              <span class="fi-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
              <input type="text" id="inputNamaLengkap" name="nama_lengkap" value="<?= htmlspecialchars($edit_nama) ?>" placeholder="mis. Bu Andini, S.Pd" required>
            </div>
          </div>
          <div class="field">
            <label for="inputPasswordUser">Kata Sandi</label>
            <div class="input-icon-wrap">
              <span class="fi-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
              <input type="password" id="inputPasswordUser" name="password" style="padding-right:38px;" placeholder="<?= empty($edit_id) ? '••••••••' : 'Kosongkan jika tidak diubah' ?>" autocomplete="new-password" <?= empty($edit_id) ? 'required' : '' ?>>
              <button type="button" class="toggle-eye" id="btnToggleUserPass" title="Tampilkan / sembunyikan kata sandi" aria-label="Tampilkan kata sandi">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>
          <div class="field">
            <label for="inputRoleUser">Peran</label>
            <div class="input-icon-wrap">
              <span class="fi-ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg></span>
              <select id="inputRoleUser" name="role" required>
                <option value="">-- Pilih Peran --</option>
                <option value="admin" <?= $edit_role === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="guru_bk" <?= $edit_role === 'guru_bk' ? 'selected' : '' ?>>Guru BK</option>
                <option value="wali_kelas" <?= $edit_role === 'wali_kelas' ? 'selected' : '' ?>>Wali Kelas</option>
                <?php if (!empty($edit_id) && $edit_role === 'orang_tua'): ?>
                  <option value="orang_tua" selected>Orang Tua</option>
                <?php endif; ?>
              </select>
            </div>
          </div>
          <button type="submit" name="simpan_user" class="btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <?= empty($edit_id) ? 'Simpan Pengguna' : 'Perbarui Pengguna' ?>
          </button>
          <?php if (!empty($edit_id)): ?>
            <a href="data_user.php" class="btn-cancel">Batal Ubah</a>
          <?php endif; ?>
        </form>
      </section>
    </div>
  </main>

  <script>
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

    // Filter & Pagination real-time Daftar Akun Pengguna (pencarian, peran/role, dan entri 10-100)
    const searchUserInput = document.getElementById('searchUser');
    const filterRoleSelect = document.getElementById('filterRole');
    const entriesSelect = document.getElementById('entriesPerPage');
    const userRows = Array.from(document.querySelectorAll('#tabelPengguna tr.user-row'));
    const emptyFilterRow = document.getElementById('emptyFilterRow');
    const userCountBadge = document.getElementById('userCountBadge');
    const pgUserInfo = document.getElementById('pgUserInfo');
    const pgUserPage = document.getElementById('pgUserPage');
    const pgUserPrev = document.getElementById('pgUserPrev');
    const pgUserNext = document.getElementById('pgUserNext');

    let userCurrentPage = 1;

    function applyUserFilter(resetPage) {
      if (resetPage) userCurrentPage = 1;
      const q = (searchUserInput ? searchUserInput.value : '').trim().toLowerCase();
      const role = filterRoleSelect ? filterRoleSelect.value : '';
      const perPage = entriesSelect ? parseInt(entriesSelect.value, 10) || 10 : 10;

      const matched = userRows.filter(function(row) {
        const matchRole = !role || row.getAttribute('data-role') === role;
        const matchText = !q || (row.getAttribute('data-search') || '').indexOf(q) !== -1;
        return matchRole && matchText;
      });

      const totalMatched = matched.length;
      const totalPages = Math.max(1, Math.ceil(totalMatched / perPage));
      if (userCurrentPage > totalPages) userCurrentPage = totalPages;

      const startIdx = (userCurrentPage - 1) * perPage;
      const endIdx = startIdx + perPage;
      const visibleSet = new Set(matched.slice(startIdx, endIdx));

      userRows.forEach(function(row) {
        row.style.display = visibleSet.has(row) ? '' : 'none';
      });

      if (emptyFilterRow) {
        emptyFilterRow.style.display = totalMatched === 0 ? '' : 'none';
      }
      if (userCountBadge) {
        userCountBadge.textContent = (q || role)
          ? (totalMatched + ' dari ' + userRows.length + ' pengguna')
          : (userRows.length + ' pengguna');
      }
      if (pgUserInfo) {
        if (totalMatched === 0) {
          pgUserInfo.textContent = 'Menampilkan 0 pengguna';
        } else {
          const from = startIdx + 1;
          const to = Math.min(endIdx, totalMatched);
          pgUserInfo.textContent = 'Menampilkan ' + from + '–' + to + ' dari ' + totalMatched + ' pengguna';
        }
      }
      if (pgUserPage) pgUserPage.textContent = userCurrentPage + ' / ' + totalPages;
      if (pgUserPrev) pgUserPrev.disabled = userCurrentPage <= 1;
      if (pgUserNext) pgUserNext.disabled = userCurrentPage >= totalPages;
    }

    if (searchUserInput) searchUserInput.addEventListener('input', function(){ applyUserFilter(true); });
    if (filterRoleSelect) filterRoleSelect.addEventListener('change', function(){ applyUserFilter(true); });
    if (entriesSelect) entriesSelect.addEventListener('change', function(){ applyUserFilter(true); });
    if (pgUserPrev) pgUserPrev.addEventListener('click', function(){
      if (userCurrentPage > 1) { userCurrentPage--; applyUserFilter(false); }
    });
    if (pgUserNext) pgUserNext.addEventListener('click', function(){
      userCurrentPage++; applyUserFilter(false);
    });

    applyUserFilter(true);

    // Toggle tampilkan/sembunyikan kata sandi di form tambah/edit pengguna
    const btnToggleUserPass = document.getElementById('btnToggleUserPass');
    const inputPasswordUser = document.getElementById('inputPasswordUser');
    if (btnToggleUserPass && inputPasswordUser) {
      btnToggleUserPass.addEventListener('click', function() {
        inputPasswordUser.type = inputPasswordUser.type === 'password' ? 'text' : 'password';
      });
    }

    // Auto scroll ke form panel saat mode edit aktif
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('edit')) {
      const formPanel = document.getElementById('formPanel');
      if (formPanel) {
        formPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }
  </script>
<script src="../../assets/js/confirm-modal.js"></script>
</body>
</html>
