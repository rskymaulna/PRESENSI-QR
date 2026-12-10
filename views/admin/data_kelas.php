<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
require_once '../../config/database.php';

$error = '';
$success = '';

// Handle tambah/edit kelas
if (isset($_POST['simpan_kelas'])) {
    $id_kelas = isset($_POST['id_kelas']) ? trim($_POST['id_kelas']) : '';
    $nama_kelas = trim($_POST['nama_kelas']);
    $id_wali_kelas = isset($_POST['id_wali_kelas']) && $_POST['id_wali_kelas'] !== '' ? (int)$_POST['id_wali_kelas'] : NULL;

    if (empty($nama_kelas)) {
        $error = 'Nama kelas tidak boleh kosong.';
    } else {
        if (empty($id_kelas)) {
            // Tambah Baru
            $stmt = mysqli_prepare($conn, "INSERT INTO kelas (nama_kelas, id_wali_kelas) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "si", $nama_kelas, $id_wali_kelas);
            if (mysqli_stmt_execute($stmt)) {
                $success = 'Kelas berhasil ditambahkan.';
            } else {
                $error = 'Gagal menambahkan kelas.';
            }
            mysqli_stmt_close($stmt);
        } else {
            // Edit
            $stmt = mysqli_prepare($conn, "UPDATE kelas SET nama_kelas = ?, id_wali_kelas = ? WHERE id_kelas = ?");
            mysqli_stmt_bind_param($stmt, "sii", $nama_kelas, $id_wali_kelas, $id_kelas);
            if (mysqli_stmt_execute($stmt)) {
                $success = 'Kelas berhasil diperbarui.';
            } else {
                $error = 'Gagal memperbarui kelas.';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Handle hapus kelas
if (isset($_GET['hapus'])) {
    $id_del = (int)$_GET['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM kelas WHERE id_kelas = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_del);
    if (mysqli_stmt_execute($stmt)) {
        $success = 'Kelas berhasil dihapus.';
    } else {
        $error = 'Gagal menghapus kelas.';
    }
    mysqli_stmt_close($stmt);
    header("Location: data_kelas.php?success=" . urlencode($success) . "&error=" . urlencode($error));
    exit();
}

if (isset($_GET['success'])) $success = $_GET['success'];
if (isset($_GET['error'])) $error = $_GET['error'];

// Ambil semua wali kelas untuk dropdown
$wali_list = [];
$res_wali = mysqli_query($conn, "SELECT id_user, nama_lengkap FROM users WHERE role = 'wali_kelas' ORDER BY nama_lengkap ASC");
while ($w = mysqli_fetch_assoc($res_wali)) {
    $wali_list[] = $w;
}

// Ambil semua kelas
$kelas_list = [];
$res_kelas = mysqli_query($conn, "SELECT k.id_kelas, k.nama_kelas, k.id_wali_kelas, u.nama_lengkap as nama_wali 
                                  FROM kelas k 
                                  LEFT JOIN users u ON k.id_wali_kelas = u.id_user 
                                  ORDER BY k.nama_kelas ASC");
while ($k = mysqli_fetch_assoc($res_kelas)) {
    $kelas_list[] = $k;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Kelas — SIAP QR</title>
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
    --font-display:'Plus Jakarta Sans', sans-serif; --font-body:'Inter', sans-serif;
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
  .content{ padding:26px 32px 48px; display:grid; grid-template-columns:1.5fr 1fr; gap:24px; }
  .panel{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:20px; }
  .panel-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:18px; }
  .panel-head h3{ font-family:var(--font-display); font-size:15px; font-weight:700; }
  table{ width:100%; border-collapse:collapse; font-size:13.3px; }
  th{ text-align:left; padding:12px; background:var(--surface-alt); color:var(--text-faint); font-weight:600; font-size:11px; text-transform:uppercase; }
  td{ padding:12px; border-bottom:1px solid var(--border); }
  .alert{ padding:10px 14px; border-radius:var(--radius-sm); font-size:13px; margin-bottom:16px; }
  .alert.error{ background:#FEE2E2; color:#B91C1C; border:1px solid #FCA5A5; }
  .alert.success{ background:#DCFCE7; color:#15803D; border:1px solid #86EFAC; }
  .field{ margin-bottom:16px; }
  .field label{ display:block; font-size:12.5px; font-weight:700; margin-bottom:6px; }
  .field input, .field select{ width:100%; padding:10.5px 12px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface-alt); font-size:13.5px; outline:none; }
  .field input:focus, .field select:focus{ border-color:var(--primary); background:#fff; }
  .btn-primary{ width:100%; padding:11px; border-radius:var(--radius-sm); border:none; background:var(--primary); color:#fff; font-weight:700; font-size:13.5px; cursor:pointer; }
  .btn-primary:hover{ background:var(--primary-dark); }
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
      <a href="data_kelas.php" class="nav-item active"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 4v16"/></svg> Data Kelas</a>
      <a href="data_user.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg> Data Pengguna</a>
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
        <div><h1>Data Kelas</h1><div class="sub">Kelola kelas dan penugasan wali kelas</div></div>
      </div>
      <div class="topbar-right">
        <?php include '../../includes/live_clock.php'; ?>
      </div>
    </header>

    <div class="content">
      <!-- Tabel Kelas -->
      <section class="panel">
        <div class="panel-head"><h3>Daftar Kelas</h3></div>
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Nama Kelas</th>
              <th>Wali Kelas</th>
              <th style="text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($kelas_list)): ?>
              <tr><td colspan="4" style="text-align:center; color:var(--text-faint);">Belum ada kelas terdaftar.</td></tr>
            <?php else: ?>
              <?php foreach ($kelas_list as $idx => $k): ?>
                <tr>
                  <td data-label="No"><b><?= $idx + 1; ?></b></td>
                  <td data-label="Nama Kelas"><span style="font-weight:600; color:var(--primary);"><?= htmlspecialchars($k['nama_kelas']); ?></span></td>
                  <td data-label="Wali Kelas"><?= $k['nama_wali'] ? htmlspecialchars($k['nama_wali']) : '<span style="color:var(--text-faint)">Belum ditugaskan</span>'; ?></td>
                  <td data-label="Aksi">
                    <div class="row-actions">
                      <a href="data_kelas.php?edit=<?= $k['id_kelas']; ?>&nama=<?= urlencode($k['nama_kelas']); ?>&wali=<?= $k['id_wali_kelas']; ?>" title="Edit"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></a>
                      <a href="data_kelas.php?hapus=<?= $k['id_kelas']; ?>" class="danger" title="Hapus" onclick="return SIAPModal.confirmLink(event, this.href, { title: 'Hapus Kelas?', message: 'Hapus kelas <?= htmlspecialchars($k['nama_kelas'], ENT_QUOTES); ?>? Data kelas pada siswa di dalamnya akan dikosongkan.', confirmText: 'Ya, Hapus', type: 'danger' })"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </section>

      <!-- Form Tambah/Edit -->
      <section class="panel" id="formPanel">
        <?php
        $edit_id = isset($_GET['edit']) ? $_GET['edit'] : '';
        $edit_nama = isset($_GET['edit']) ? $_GET['nama'] : '';
        $edit_wali = isset($_GET['edit']) ? $_GET['wali'] : '';
        ?>
        <div class="panel-head"><h3><?= empty($edit_id) ? 'Tambah Kelas Baru' : 'Edit Kelas' ?></h3></div>
        
        <?php if (!empty($error)): ?><div class="alert error"><?= $error ?></div><?php endif; ?>
        <?php if (!empty($success)): ?><div class="alert success"><?= $success ?></div><?php endif; ?>

        <form action="data_kelas.php" method="POST">
          <input type="hidden" name="id_kelas" value="<?= htmlspecialchars($edit_id) ?>">
          <div class="field">
            <label for="nama_kelas">Nama Kelas</label>
            <input type="text" id="nama_kelas" name="nama_kelas" value="<?= htmlspecialchars($edit_nama) ?>" required placeholder="mis. 7-A atau 8-B">
          </div>
          <div class="field">
            <label for="id_wali_kelas">Wali Kelas</label>
            <select id="id_wali_kelas" name="id_wali_kelas">
              <option value="">-- Pilih Wali Kelas --</option>
              <?php foreach ($wali_list as $w): ?>
                <option value="<?= $w['id_user'] ?>" <?= $w['id_user'] == $edit_wali ? 'selected' : '' ?>><?= htmlspecialchars($w['nama_lengkap']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" name="simpan_kelas" class="btn-primary">Simpan Kelas</button>
          <?php if (!empty($edit_id)): ?>
            <a href="data_kelas.php" class="btn-cancel">Batal Ubah</a>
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
