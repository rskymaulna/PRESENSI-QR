<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Siswa — SIAP QR</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%234F46E5'><rect x='3' y='3' width='7' height='7' rx='1.5'/><rect x='14' y='3' width='7' height='7' rx='1.5'/><rect x='3' y='14' width='7' height='7' rx='1.5'/><rect x='14' y='14' width='7' height='7' rx='1.5' fill='%232DD4BF'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#F7F8FB; --surface:#FFFFFF; --surface-alt:#F1F3F9; --border:#E4E7F0;
    --text:#1B2140; --text-muted:#6B7280; --text-faint:#9CA3AF;
    --primary:#4F46E5; --primary-dark:#4338CA; --primary-light:#EEF0FF;
    --accent:#14B8A6; --accent-light:#E6FBF6;
    --hadir:#16A34A; --hadir-light:#DCFCE7; --alpha:#DC2626; --alpha-light:#FEE2E2;
    --radius:14px; --radius-sm:10px;
    --shadow-md:0 8px 24px rgba(27,33,64,.08); --shadow-lg:0 24px 48px -12px rgba(27,33,64,.22);
    --font-display:'Plus Jakarta Sans', sans-serif; --font-body:'Inter', sans-serif; --font-mono:'JetBrains Mono', monospace;
    --sidebar-w:248px;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{ font-family:var(--font-body); background:var(--bg); color:var(--text); }

  .sidebar{ position:fixed; top:0; left:0; bottom:0; width:var(--sidebar-w); background:var(--surface); border-right:1px solid var(--border); display:flex; flex-direction:column; padding:22px 16px; z-index:20; }
  .side-brand{ display:flex; align-items:center; gap:10px; padding:0 8px 22px; }
  .side-brand .mark{ width:34px; height:34px; border-radius:9px; background:var(--primary); display:flex; align-items:center; justify-content:center; }
  .side-brand span{ font-family:var(--font-display); font-weight:800; font-size:15.5px; }
  .side-brand span em{ color:var(--primary); font-style:normal; }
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
  .content{ padding:26px 32px 48px; }

  .toolbar{ display:flex; align-items:center; justify-content:space-between; gap:14px; margin-bottom:18px; flex-wrap:wrap; }
  .search-box{ position:relative; flex:1; min-width:240px; max-width:340px; }
  .search-box input{ width:100%; padding:10px 14px 10px 38px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface); font-size:13.5px; outline:none; }
  .search-box input:focus{ border-color:var(--primary); }
  .search-box svg{ position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-faint); }
  .filter-select{ padding:10px 14px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface); font-size:13.5px; color:var(--text); }
  .btn-primary{ padding:10px 18px; border-radius:var(--radius-sm); border:none; background:var(--primary); color:#fff; font-weight:700; font-size:13.5px; cursor:pointer; display:flex; align-items:center; gap:8px; }
  .btn-primary:hover{ background:var(--primary-dark); }

  .panel{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); overflow:hidden; }
  table{ width:100%; border-collapse:collapse; font-size:13.3px; }
  th{ text-align:left; padding:12px 16px; background:var(--surface-alt); color:var(--text-faint); font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.04em; }
  td{ padding:12px 16px; border-bottom:1px solid var(--border); }
  tbody tr:hover{ background:var(--surface-alt); }
  .stu-cell{ display:flex; align-items:center; gap:11px; }
  .stu-cell img{ width:38px; height:38px; border-radius:9px; object-fit:cover; background:var(--surface-alt); }
  .stu-cell .name{ font-weight:600; } .stu-cell .nisn{ font-size:11.5px; color:var(--text-faint); font-family:var(--font-mono); }
  .chip{ font-size:11.5px; font-weight:600; padding:4px 10px; border-radius:99px; background:var(--primary-light); color:var(--primary-dark); }
  .qr-thumb{ width:34px; height:34px; border-radius:6px; border:1px solid var(--border); padding:3px; background:#fff; }
  .row-actions{ display:flex; gap:6px; }
  .row-actions button{ width:30px; height:30px; border-radius:8px; border:1px solid var(--border); background:var(--surface); cursor:pointer; display:flex; align-items:center; justify-content:center; color:var(--text-muted); }
  .row-actions button:hover{ background:var(--surface-alt); }
  .row-actions button.danger:hover{ background:var(--alpha-light); color:var(--alpha); border-color:#FCA5A5; }
  .empty-state{ text-align:center; padding:50px 20px; color:var(--text-faint); font-size:13px; }
  .pagination{ display:flex; align-items:center; justify-content:space-between; padding:14px 16px; border-top:1px solid var(--border); font-size:12.5px; color:var(--text-muted); }
  .pagination .pg-btns{ display:flex; gap:6px; }
  .pagination button{ width:28px; height:28px; border-radius:7px; border:1px solid var(--border); background:var(--surface); cursor:pointer; }

  /* ===== Modal Tambah/Edit Siswa ===== */
  .modal-overlay{ position:fixed; inset:0; background:rgba(20,22,40,.5); display:none; align-items:center; justify-content:center; z-index:50; padding:20px; }
  .modal-overlay.show{ display:flex; }
  .modal{ width:100%; max-width:520px; max-height:88vh; overflow-y:auto; background:var(--surface); border-radius:18px; box-shadow:var(--shadow-lg); }
  .modal-head{ display:flex; align-items:center; justify-content:space-between; padding:20px 24px; border-bottom:1px solid var(--border); }
  .modal-head h3{ font-family:var(--font-display); font-size:17px; font-weight:800; }
  .modal-head button{ background:var(--surface-alt); border:none; width:30px; height:30px; border-radius:8px; cursor:pointer; display:flex; align-items:center; justify-content:center; }
  .modal-body{ padding:22px 24px; }
  .form-grid{ display:grid; grid-template-columns:1fr 1fr; gap:16px; }
  .field{ margin-bottom:16px; }
  .field.full{ grid-column:1/-1; }
  .field label{ display:block; font-size:12.5px; font-weight:700; margin-bottom:6px; color:var(--text); }
  .field input, .field select{ width:100%; padding:10.5px 12px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface-alt); font-family:var(--font-body); font-size:13.5px; outline:none; }
  .field input:focus, .field select:focus{ border-color:var(--primary); background:#fff; }
  .photo-upload{ display:flex; align-items:center; gap:14px; }
  .photo-upload .preview{ width:64px; height:64px; border-radius:12px; background:var(--surface-alt); border:1.5px dashed var(--border); object-fit:cover; }
  .photo-upload label.btn-upload{ padding:8px 14px; border-radius:8px; background:var(--surface-alt); border:1px solid var(--border); font-size:12.5px; font-weight:600; cursor:pointer; }
  .qr-preview-box{ display:flex; align-items:center; gap:12px; padding:12px; border-radius:var(--radius-sm); background:var(--accent-light); border:1px solid #99F0E4; }
  .qr-preview-box img{ width:56px; height:56px; background:#fff; border-radius:6px; padding:4px; }
  .qr-preview-box .qtxt small{ display:block; color:#0F766E; font-size:11px; } .qr-preview-box .qtxt strong{ font-family:var(--font-mono); font-size:12.5px; color:#0F766E; }
  .modal-foot{ display:flex; gap:10px; justify-content:flex-end; padding:18px 24px; border-top:1px solid var(--border); }
  .btn-ghost{ padding:10px 18px; border-radius:var(--radius-sm); border:1px solid var(--border); background:var(--surface); font-weight:600; font-size:13.5px; cursor:pointer; }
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
    <div class="side-brand"><div class="mark"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg></div><span>SIAP<em>QR</em></span></div>
    <nav class="nav-group">
      <div class="label">Menu Utama</div>
      <a href="dashboard.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg> Dashboard</a>
      <a href="data_siswa.php" class="nav-item active"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg> Data Siswa</a>
      <a href="data_kelas.php" class="nav-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 4v16"/></svg> Data Kelas</a>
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
        <div><h1>Data Siswa</h1><div class="sub">Kelola data siswa dan kode QR</div></div>
      </div>
      <div class="topbar-right">
        <?php include '../../includes/live_clock.php'; ?>
      </div>
    </header>

    <div class="content">
      <div class="toolbar">
        <div class="search-box">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="text" id="searchInput" placeholder="Cari nama atau NISN...">
        </div>
        <div style="display:flex; gap:10px;">
          <select class="filter-select" id="filterKelas"><option value="">Semua Kelas</option></select>
          <button class="btn-primary" id="btnTambahSiswa"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg> Tambah Siswa</button>
        </div>
      </div>

      <div class="panel">
        <table>
          <thead><tr><th>Siswa</th><th>Kelas</th><th>Jenis Kelamin</th><th>Orang Tua</th><th>QR Code</th><th style="text-align:right;">Aksi</th></tr></thead>
          <!-- Diisi via fetch GET ke actions/get_siswa.php (list) -->
          <tbody id="tabelSiswa">
            <tr><td colspan="6" class="empty-state">Memuat data siswa...</td></tr>
          </tbody>
        </table>
        <div class="pagination">
          <span id="pgInfo">Menampilkan 0 dari 0 siswa</span>
          <div class="pg-btns">
            <button id="pgPrev">‹</button>
            <button id="pgNext">›</button>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- ===== Modal Tambah/Edit Siswa ===== -->
  <div class="modal-overlay" id="modalOverlay">
    <div class="modal">
      <div class="modal-head">
        <h3 id="modalTitle">Tambah Siswa Baru</h3>
        <button id="btnCloseModal"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
      </div>
      <!-- Form ini akan di-submit via Fetch API ke actions/simpan_siswa.php -->
      <form id="formSiswa">
        <div class="modal-body">
          <input type="hidden" name="nisn_lama" id="nisnLama">
          <div class="photo-upload" style="margin-bottom:18px;">
            <img src="../../assets/img/siswa/default.png" class="preview" id="previewFoto" alt="">
            <div>
              <label class="btn-upload" for="fotoSiswa">Unggah Foto</label>
              <input type="file" id="fotoSiswa" name="foto_siswa" accept="image/*" style="display:none;">
              <div style="font-size:11px; color:var(--text-faint); margin-top:6px;">JPG/PNG, maks 2MB</div>
            </div>
          </div>

          <div class="form-grid">
            <div class="field"><label>NISN</label><input type="text" name="nisn" id="nisn" maxlength="10" required></div>
            <div class="field"><label>Nama Lengkap</label><input type="text" name="nama_siswa" id="nama_siswa" required></div>
            <div class="field">
              <label>Kelas</label>
              <select name="id_kelas" id="id_kelas" required><option value="">Pilih kelas</option></select>
            </div>
            <div class="field">
              <label>Jenis Kelamin</label>
              <select name="jenis_kelamin" id="jenis_kelamin" required><option value="L">Laki-laki</option><option value="P">Perempuan</option></select>
            </div>
          </div>

          <!-- Pratinjau token QR: digenerate otomatis oleh JS (qrcode.min.js) dari NISN saat form disimpan -->
          <div class="qr-preview-box" id="qrPreviewBox" style="display:none;">
            <div id="qrPreviewCanvas"></div>
            <div class="qtxt"><small>Kode QR dibuat otomatis</small><strong id="qrTokenText">SISWA-XXXXXXXX</strong></div>
          </div>
        </div>
        <div class="modal-foot">
          <button type="button" class="btn-ghost" id="btnBatal">Batal</button>
          <button type="submit" class="btn-primary">Simpan Siswa</button>
        </div>
      </form>
    </div>
  </div>

<!-- Library generate QR (vendor lokal) -->
<script src="../../assets/vendor/qrcode.min.js?v=<?= time(); ?>"></script>
<script src="../../assets/js/confirm-modal.js"></script>
<script>
  const modalOverlay = document.getElementById('modalOverlay');
  const modalTitle   = document.getElementById('modalTitle');
  const formSiswa    = document.getElementById('formSiswa');

  function bukaModal(mode, data){
    formSiswa.reset();
    document.getElementById('qrPreviewBox').style.display = 'none';
    document.getElementById('previewFoto').src = '../../assets/img/siswa/default.png';
    if (mode === 'edit' && data){
      modalTitle.textContent = 'Ubah Data Siswa';
      document.getElementById('nisnLama').value = data.nisn;
      document.getElementById('nisn').value = data.nisn;
      document.getElementById('nama_siswa').value = data.nama_siswa;
      document.getElementById('id_kelas').value = data.id_kelas || '';
      document.getElementById('jenis_kelamin').value = data.jenis_kelamin;
      if (data.foto_siswa) document.getElementById('previewFoto').src = '../../' + data.foto_siswa;
    } else {
      modalTitle.textContent = 'Tambah Siswa Baru';
      document.getElementById('nisnLama').value = '';
    }
    modalOverlay.classList.add('show');
  }
  function tutupModal(){ modalOverlay.classList.remove('show'); }

  document.getElementById('btnTambahSiswa').addEventListener('click', function(){ bukaModal('tambah'); });
  document.getElementById('btnCloseModal').addEventListener('click', tutupModal);
  document.getElementById('btnBatal').addEventListener('click', tutupModal);

  document.getElementById('fotoSiswa').addEventListener('change', function(e){
    const file = e.target.files[0];
    if (file) document.getElementById('previewFoto').src = URL.createObjectURL(file);
  });

  document.getElementById('nisn').addEventListener('input', function(){
    const nisn = this.value.trim();
    const box = document.getElementById('qrPreviewBox');
    if (nisn.length >= 4) {
      const token = 'SISWA-' + nisn;
      document.getElementById('qrTokenText').textContent = token;
      const canvasWrap = document.getElementById('qrPreviewCanvas');
      canvasWrap.innerHTML = '';
      try { new QRCode(canvasWrap, { text: token, width: 56, height: 56 }); } catch(e){}
      box.style.display = 'flex';
    } else {
      box.style.display = 'none';
    }
  });

  formSiswa.addEventListener('submit', async function(e){
    e.preventDefault();
    try {
      const formData = new FormData(formSiswa);
      const res = await fetch('../../actions/simpan_siswa.php', { method:'POST', body: formData });
      const data = await res.json();
      if (data.success) {
        tutupModal();
        if (data.orang_tua_created) {
          SIAPModal.alert({
            title: 'Siswa & Akun Orang Tua Tersimpan',
            message: data.message,
            type: 'success',
            buttonText: 'Mengerti'
          });
        }
        muatSiswa();
      } else {
        SIAPModal.alert({
          title: 'Gagal Menyimpan',
          message: data.message || 'Gagal menyimpan data siswa.',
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
    }
  });

  async function muatDropdownKelas(){
    try {
      const res = await fetch('../../actions/get_kelas.php');
      const list = await res.json();
      const filterEl = document.getElementById('filterKelas');
      const formEl = document.getElementById('id_kelas');
      list.forEach(function(k){
        filterEl.insertAdjacentHTML('beforeend', '<option value="'+k.id_kelas+'">'+k.nama_kelas+'</option>');
        formEl.insertAdjacentHTML('beforeend', '<option value="'+k.id_kelas+'">'+k.nama_kelas+'</option>');
      });
    } catch(err){ console.error(err); }
  }

  let currentPage = 1;

  async function muatSiswa(){
    const search = document.getElementById('searchInput').value;
    const idKelas = document.getElementById('filterKelas').value;
    const tbody = document.getElementById('tabelSiswa');
    tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Memuat data siswa...</td></tr>';
    try {
      const params = new URLSearchParams({ search, id_kelas: idKelas, page: currentPage });
      const res = await fetch('../../actions/get_siswa.php?' + params.toString());
      const data = await res.json();

      if (!data.data || data.data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Tidak ada siswa ditemukan.</td></tr>';
        document.getElementById('pgInfo').textContent = 'Menampilkan 0 dari 0 siswa';
        return;
      }

      tbody.innerHTML = data.data.map(function(s){
        return '<tr>' +
          '<td data-label="Siswa"><div class="stu-cell"><img src="../../' + s.foto_siswa + '"><div><div class="name">' + s.nama_siswa + '</div><div class="nisn">' + s.nisn + '</div></div></div></td>' +
          '<td data-label="Kelas"><span class="chip">' + (s.nama_kelas || '-') + '</span></td>' +
          '<td data-label="Jenis Kelamin">' + (s.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan') + '</td>' +
          '<td data-label="Orang Tua">' + (s.nama_orang_tua || '<span style="color:var(--text-faint)">Belum ditautkan</span>') + '</td>' +
          '<td data-label="QR Code"><img class="qr-thumb" src="data:image/png;base64,' + (s.qr_image_base64 || '') + '" alt="QR"></td>' +
          '<td data-label="Aksi"><div class="row-actions">' +
            '<button type="button" title="Ubah" onclick=\'bukaModal("edit", ' + JSON.stringify(s).replace(/'/g,"&#39;") + ')\'><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></button>' +
            '<button type="button" title="Hapus" class="danger" onclick="hapusSiswa(\'' + s.nisn + '\')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg></button>' +
          '</div></td></tr>';
      }).join('');
      document.getElementById('pgInfo').textContent = 'Menampilkan ' + data.data.length + ' dari ' + data.total + ' siswa';
    } catch (err) {
      tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Gagal memuat data. Periksa koneksi internet Anda.</td></tr>';
    }
  }

  async function hapusSiswa(nisn){
    const ok = await SIAPModal.confirm({
      title: 'Hapus Data Siswa?',
      message: 'Hapus siswa NISN ' + nisn + '? Semua riwayat absensinya akan terhapus permanen.',
      confirmText: 'Ya, Hapus',
      cancelText: 'Batal',
      type: 'danger'
    });
    if (!ok) return;
    try {
      const res = await fetch('../../actions/hapus_siswa.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ nisn }) });
      const data = await res.json();
      if (data.success) {
        muatSiswa();
      } else {
        SIAPModal.alert({
          title: 'Gagal Menghapus',
          message: data.message || 'Gagal menghapus data.',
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
  }

  document.getElementById('searchInput').addEventListener('input', function(){ currentPage = 1; muatSiswa(); });
  document.getElementById('filterKelas').addEventListener('change', function(){ currentPage = 1; muatSiswa(); });
  document.getElementById('pgPrev').addEventListener('click', function(){ if (currentPage>1){ currentPage--; muatSiswa(); } });
  document.getElementById('pgNext').addEventListener('click', function(){ currentPage++; muatSiswa(); });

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

  muatDropdownKelas();
  muatSiswa();
</script>
</body>
</html>