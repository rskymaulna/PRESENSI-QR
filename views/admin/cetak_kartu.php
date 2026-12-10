<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
require_once '../../config/database.php';

// Ambil list kelas untuk filter
$kelas_list = [];
$res_kelas = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
while ($row = mysqli_fetch_assoc($res_kelas)) {
    $kelas_list[] = $row;
}

$id_kelas = isset($_GET['id_kelas']) ? (int)$_GET['id_kelas'] : '';

// Ambil list siswa berdasarkan kelas
$siswa_list = [];
if (!empty($id_kelas)) {
    $stmt = mysqli_prepare($conn, "SELECT nisn, nama_siswa, qr_code_token, foto_siswa FROM siswa WHERE id_kelas = ? ORDER BY nama_siswa ASC");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id_kelas);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $siswa_list[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cetak Kartu Siswa — SIAP QR</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%234F46E5'><rect x='3' y='3' width='7' height='7' rx='1.5'/><rect x='14' y='3' width='7' height='7' rx='1.5'/><rect x='3' y='14' width='7' height='7' rx='1.5'/><rect x='14' y='14' width='7' height='7' rx='1.5' fill='%232DD4BF'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#F7F8FB; --surface:#FFFFFF; --surface-alt:#F1F3F9; --border:#E4E7F0;
    --text:#1B2140; --text-muted:#6B7280; --text-faint:#9CA3AF;
    --primary:#4F46E5; --primary-dark:#4338CA; --primary-light:#EEF0FF;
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
  .btn-logout:hover{ background:#FEE2E2; color:#DC2626; border-color:#FCA5A5; }
  
  .main{ margin-left:var(--sidebar-w); min-height:100vh; }
  .topbar{ position:sticky; top:0; z-index:10; background:rgba(247,248,251,.85); backdrop-filter:blur(8px); border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; padding:16px 32px; }
  .topbar h1{ font-family:var(--font-display); font-size:19px; font-weight:800; }
  .topbar .sub{ font-size:12.5px; color:var(--text-faint); margin-top:2px; }
  
  .content{ padding:26px 32px 48px; }
  .filter-bar{ display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:24px; background:var(--surface); padding:14px 18px; border:1px solid var(--border); border-radius:var(--radius); }
  .filter-bar select{ height:40px; padding:0 14px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface-alt); font-size:13px; font-family:var(--font-body); color:var(--text); outline:none; min-width:170px; cursor:pointer; }
  .filter-bar select:focus{ border-color:var(--primary); background:#fff; }
  .btn-primary{ height:40px; padding:0 16px; border-radius:var(--radius-sm); border:none; background:var(--primary); color:#fff; font-family:var(--font-display); font-weight:700; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; gap:7px; white-space:nowrap; flex-shrink:0; transition:background .15s, transform .1s; }
  .btn-primary svg{ flex-shrink:0; }
  .btn-primary:hover{ background:var(--primary-dark); }
  .btn-primary:active{ transform:scale(.98); }
  .btn-primary:disabled{ opacity:0.55; cursor:not-allowed; }

  /* Grid Layout Kartu */
  .cards-grid{ display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:20px; margin-top:20px; }
  
  /* Desain Kartu Premium */
  .id-card{
    width:320px; height:460px; background:#fff; border:1px solid var(--border); border-radius:18px;
    box-shadow:0 8px 24px rgba(27,33,64,.08); overflow:hidden; position:relative;
    display:flex; flex-direction:column; align-items:center; text-align:center; padding:22px;
    background: linear-gradient(180deg, #EEF0FF 0%, #FFFFFF 38%, #FFFFFF 100%);
  }
  .id-card::before{
    content:''; position:absolute; top:0; left:0; right:0; height:10px;
    background: linear-gradient(90deg, #4F46E5 0%, #0EA5E9 100%);
  }
  .card-header{ margin-bottom:18px; }
  .card-header h4{ font-family:var(--font-display); font-weight:800; font-size:15px; color:var(--primary); }
  .card-header p{ font-size:10px; text-transform:uppercase; letter-spacing:0.08em; color:var(--text-muted); margin-top:2px; }
  .card-photo{ width:110px; height:110px; border-radius:50%; object-fit:cover; border:3px solid #fff; box-shadow:0 4px 12px rgba(27,33,64,.12); background:var(--surface-alt); margin-bottom:14px; }
  .card-name{ font-family:var(--font-display); font-weight:800; font-size:16px; margin-bottom:4px; }
  .card-nisn{ font-family:var(--font-mono); font-size:12px; color:var(--text-muted); margin-bottom:20px; }
  .card-qr{ width:110px; height:110px; border-radius:10px; border:1.5px solid var(--border); padding:6px; background:#fff; display:flex; align-items:center; justify-content:center; margin-bottom:10px; }
  .card-qr canvas{ width:100% !important; height:100% !important; }
  .card-footer{ font-size:9.5px; color:var(--text-faint); margin-top:auto; font-family:var(--font-mono); }
  
  .empty-state{ text-align:center; padding:60px 20px; color:var(--text-faint); background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); }
  .btn-print-single{
    width: 100%; max-width: 320px; padding: 10px; border-radius: 10px; border: 1.5px solid var(--primary);
    background: #fff; color: var(--primary); font-weight: 700; font-size: 12.5px; cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 6px;
    transition: background .15s, color .15s, transform .1s; margin-top: 10px;
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.05);
  }
  .btn-print-single:hover{ background: var(--primary); color: #fff; }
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
    <div class="side-brand"><div class="mark"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg></div><span>SIAP<em>QR</em></span></div>
    <nav class="nav-group">
      <div class="label">Menu Utama</div>
      <a href="dashboard.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg> Dashboard</a>
      <a href="data_siswa.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg> Data Siswa</a>
      <a href="data_kelas.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 4v16"/></svg> Data Kelas</a>
      <a href="data_user.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg> Data Pengguna</a>
      <a href="cetak_kartu.php" class="nav-item active"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg> Cetak Kartu</a>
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
        <div><h1>Cetak Kartu Siswa</h1><div class="sub">Buat dan unduh kartu absensi siswa siap cetak</div></div>
      </div>
      <div class="topbar-right">
        <?php include '../../includes/live_clock.php'; ?>
      </div>
    </header>

    <div class="content">
      <!-- Filter Bar -->
      <section class="filter-bar">
        <form action="cetak_kartu.php" method="GET" style="display:flex; gap:10px;">
          <select name="id_kelas" onchange="this.form.submit()">
            <option value="">-- Pilih Kelas --</option>
            <?php foreach ($kelas_list as $k): ?>
              <option value="<?= $k['id_kelas']; ?>" <?= $k['id_kelas'] == $id_kelas ? 'selected' : ''; ?>><?= htmlspecialchars($k['nama_kelas']); ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <button class="btn-primary" id="btnPrintAll" <?= empty($siswa_list) ? 'disabled' : ''; ?>><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg> Cetak Semua Kartu</button>
      </section>

      <?php if (empty($id_kelas)): ?>
        <div class="empty-state">Silakan pilih kelas terlebih dahulu untuk menampilkan kartu siswa.</div>
      <?php elseif (empty($siswa_list)): ?>
        <div class="empty-state">Tidak ada siswa terdaftar di kelas ini.</div>
      <?php else: ?>
        <!-- Grid Kartu -->
        <div class="cards-grid" id="printArea">
          <?php foreach ($siswa_list as $s): ?>
            <div class="card-wrapper" style="display:flex; flex-direction:column; align-items:center;">
              <div class="id-card" id="card-<?= $s['nisn']; ?>">
                <div class="card-header">
                  <h4>KARTU ABSENSI SISWA</h4>
                  <p>SMPN 6 Baubau</p>
                </div>
                <img class="card-photo" src="../../<?= $s['foto_siswa'] ? htmlspecialchars($s['foto_siswa']) : 'assets/img/siswa/default.png'; ?>" alt="Foto Siswa">
                <div class="card-name"><?= htmlspecialchars($s['nama_siswa']); ?></div>
                <div class="card-nisn">NISN <?= htmlspecialchars($s['nisn']); ?></div>
                
                <!-- QR Code target canvas -->
                <div class="card-qr" data-token="<?= htmlspecialchars(!empty($s['qr_code_token']) ? $s['qr_code_token'] : 'SISWA-' . $s['nisn']); ?>"></div>
                
                <div class="card-footer">KODE: <?= htmlspecialchars(!empty($s['qr_code_token']) ? $s['qr_code_token'] : 'SISWA-' . $s['nisn']); ?></div>
              </div>
              <button class="btn-print-single" onclick="cetakSatuKartu('card-<?= $s['nisn']; ?>', '<?= htmlspecialchars($s['nama_siswa']); ?>')">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="vertical-align:middle; margin-bottom:1px;"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg> Cetak Kartu Ini
              </button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <!-- JS Libraries -->
  <script src="../../assets/vendor/qrcode.min.js?v=<?= time(); ?>"></script>
  <script src="../../assets/vendor/html2canvas.min.js?v=<?= time(); ?>"></script>
  <!-- jsPDF local load -->
  <script src="../../assets/vendor/jspdf.umd.min.js?v=<?= time(); ?>"></script>
  
  <script>
    // Generate QR Code untuk setiap kartu
    document.querySelectorAll('.card-qr').forEach(function(el) {
      var token = el.getAttribute('data-token');
      if (token) {
        new QRCode(el, {
          text: token,
          width: 96,
          height: 96,
          colorDark : "#1B2140",
          colorLight : "#ffffff",
          correctLevel : QRCode.CorrectLevel.H
        });
      }
    });

    // Aksi Cetak PDF Menggunakan html2canvas & jsPDF
    document.getElementById('btnPrintAll')?.addEventListener('click', async function() {
      const { jsPDF } = window.jspdf;
      const pdf = new jsPDF('p', 'mm', 'a4');
      const cards = document.querySelectorAll('.id-card');
      
      this.disabled = true;
      const btnLabel = this.innerHTML;
      this.innerHTML = "Menyiapkan kartu...";

      for (let i = 0; i < cards.length; i++) {
        const card = cards[i];
        
        // Render element HTML ke canvas
        const canvas = await html2canvas(card, {
          scale: 3, // Skala tinggi untuk kualitas HD
          useCORS: true
        });
        
        const imgData = canvas.toDataURL('image/jpeg', 0.95);
        
        // Atur posisi cetak di A4 (2 kartu per baris, maks 4 kartu per halaman)
        const xPos = (i % 2 === 0) ? 15 : 110;
        const yPos = (Math.floor(i / 2) % 2 === 0) ? 15 : 155;
        
        // Lebar 85mm, Tinggi 125mm (ukuran kartu standar)
        pdf.addImage(imgData, 'JPEG', xPos, yPos, 85, 122);
        
        // Halaman baru setiap 4 kartu
        if (i > 0 && (i + 1) % 4 === 0 && (i + 1) < cards.length) {
          pdf.addPage();
        }
      }

      pdf.save('Kartu_Presensi_Kelas.pdf');
      this.disabled = false;
      this.innerHTML = btnLabel;
    });

    // Fungsi mencetak satu kartu spesifik
    async function cetakSatuKartu(cardId, namaSiswa) {
      const { jsPDF } = window.jspdf;
      // Gunakan ukuran custom 85mm x 122mm (menyesuaikan aspek rasio kartu)
      const pdf = new jsPDF('p', 'mm', [85, 122]);
      const card = document.getElementById(cardId);
      
      const canvas = await html2canvas(card, {
        scale: 3, // HD quality scaling
        useCORS: true
      });
      
      const imgData = canvas.toDataURL('image/jpeg', 0.95);
      pdf.addImage(imgData, 'JPEG', 0, 0, 85, 122);
      pdf.save('Kartu_Presensi_' + namaSiswa.replace(/\s+/g, '_') + '.pdf');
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
</script>
<script src="../../assets/js/confirm-modal.js"></script>
</body>
</html>
