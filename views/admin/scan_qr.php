<?php
session_start();
$allowed_scan_roles = ['admin', 'guru_bk', 'wali_kelas'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_scan_roles, true)) {
    header("Location: ../../login.php?error=unauthorized");
    exit();
}
$dashboard_url_map = [
    'admin'      => 'dashboard.php',
    'guru_bk'    => '../guru_bk/dashboard.php',
    'wali_kelas' => '../wali_kelas/dashboard.php',
];
$dashboard_url = $dashboard_url_map[$_SESSION['role']] ?? 'dashboard.php';
require_once '../../config/database.php';
require_once '../../includes/pengaturan_waktu.php';
$pengaturan_waktu = apply_pengaturan_timezone($conn);
$scan_batas_hadir     = substr($pengaturan_waktu['batas_hadir'], 0, 5);
$scan_batas_toleransi = substr($pengaturan_waktu['batas_toleransi'], 0, 5);
$scan_zona_waktu      = $pengaturan_waktu['zona_waktu'];
$scan_php_tz          = $pengaturan_waktu['php_timezone'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Scan QR Absensi — SIAP QR</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%234F46E5'><rect x='3' y='3' width='7' height='7' rx='1.5'/><rect x='14' y='3' width='7' height='7' rx='1.5'/><rect x='3' y='14' width='7' height='7' rx='1.5'/><rect x='14' y='14' width='7' height='7' rx='1.5' fill='%232DD4BF'/></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
  :root{
    --bg:#0F1222; --surface:#171B31; --surface-alt:#1F2440; --border:#2B3157;
    --text:#F1F2FA; --text-muted:#9AA0C3; --text-faint:#6B7093;
    --primary:#6366F1; --accent:#2DD4BF;
    --hadir:#22C55E; --terlambat:#F59E0B; --alpha:#EF4444; --info:#38BDF8;
    --radius:16px; --radius-sm:10px;
    --font-display:'Plus Jakarta Sans', sans-serif;
    --font-body:'Inter', sans-serif;
    --font-mono:'JetBrains Mono', monospace;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{
    font-family:var(--font-body); background:var(--bg); color:var(--text); min-height:100vh;
    background-image:radial-gradient(circle at 15% 10%, rgba(99,102,241,.16), transparent 45%),
                      radial-gradient(circle at 85% 90%, rgba(45,212,191,.12), transparent 45%);
  }
  .topbar{ display:flex; align-items:center; justify-content:space-between; padding:22px 40px; }
  .brand{ display:flex; align-items:center; gap:10px; }
  .brand-mark{ width:36px; height:36px; border-radius:9px; background:var(--surface-alt); border:1px solid var(--border); display:flex; align-items:center; justify-content:center; }
  .brand span{ font-family:var(--font-display); font-weight:800; font-size:16px; }
  .brand span em{ color:var(--accent); font-style:normal; }
  .topbar-right{ display:flex; align-items:center; gap:16px; }
  .clock{ text-align:right; }
  .clock .time{ font-family:var(--font-mono); font-size:22px; font-weight:600; letter-spacing:.5px; }
  .clock .date{ font-size:12.5px; color:var(--text-muted); }
  .btn-back{ display:inline-flex; align-items:center; gap:7px; padding:9px 18px; border-radius:var(--radius-sm); background:var(--primary); color:#fff; font-family:var(--font-display); font-weight:700; font-size:13.5px; text-decoration:none; border:none; cursor:pointer; transition:background .15s, transform .1s, box-shadow .15s; box-shadow:0 2px 12px rgba(99,102,241,.35); white-space:nowrap; }
  .btn-back:hover{ background:#818CF8; box-shadow:0 4px 20px rgba(99,102,241,.45); }
  .btn-back:active{ transform:scale(.97); }
  .btn-back svg{ flex-shrink:0; }
  .btn-back .btn-back-text{ display:inline; }

  .layout{ display:grid; grid-template-columns:1fr 380px; gap:28px; padding:8px 40px 40px; max-width:1360px; margin:0 auto; }

  /* ---- Scanner hero ---- */
  .scanner-hero{ background:var(--surface); border:1px solid var(--border); border-radius:24px; padding:36px; display:flex; flex-direction:column; align-items:center; text-align:center; }
  .scanner-hero .eyebrow{ font-family:var(--font-mono); font-size:12px; letter-spacing:.16em; text-transform:uppercase; color:var(--accent); margin-bottom:10px; }
  .scanner-hero h1{ font-family:var(--font-display); font-size:26px; font-weight:800; margin-bottom:6px; }
  .scanner-hero p{ color:var(--text-muted); font-size:13.5px; margin-bottom:28px; }

  .scan-frame{
    position:relative; width:340px; height:340px; max-width:80vw; max-height:80vw; border-radius:22px;
    background:#05060D; overflow:hidden; box-shadow:0 0 0 1px var(--border), 0 30px 60px -20px rgba(99,102,241,.35);
    transition: box-shadow .25s ease, transform .2s ease;
  }
  .scan-frame.scan-berhasil{
    box-shadow: 0 0 0 4px var(--info), 0 0 40px rgba(56,189,248,.55);
    transform: scale(1.012);
  }
  .scan-frame.scan-hadir{
    box-shadow: 0 0 0 4px var(--hadir), 0 0 44px rgba(34,197,94,.6);
    transform: scale(1.018);
  }
  .scan-frame.scan-alpha{
    box-shadow: 0 0 0 4px #F97316, 0 0 42px rgba(249,115,22,.58);
    transform: scale(1.01);
  }
  .scan-frame.scan-gagal{
    box-shadow: 0 0 0 4px var(--alpha), 0 0 38px rgba(239,68,68,.55);
    animation: frameShake .35s ease;
  }
  @keyframes frameShake{
    0%,100%{ transform:translateX(0); }
    25%{ transform:translateX(-6px); }
    75%{ transform:translateX(6px); }
  }
  /* #qr-reader adalah target library html5-qrcode.min.js -> new Html5Qrcode("qr-reader") */
  #qr-reader{ width:100%; height:100%; }
  #qr-reader video{
    width:100% !important; height:100% !important; object-fit:cover;
    transform: scaleX(-1) !important; -webkit-transform: scaleX(-1) !important;
  }
  .scan-frame.no-flip #qr-reader video{
    transform: scaleX(1) !important; -webkit-transform: scaleX(1) !important;
  }
  .scan-frame .corner{ position:absolute; width:34px; height:34px; border:3px solid var(--accent); pointer-events:none; z-index:3; transition:border-color .2s ease; }
  .scan-frame.scan-berhasil .corner{ border-color: var(--info); }
  .scan-frame.scan-hadir .corner{ border-color: var(--hadir); }
  .scan-frame.scan-alpha .corner{ border-color: #F97316; }
  .scan-frame.scan-gagal .corner{ border-color: var(--alpha); }
  .corner.tl{ top:14px; left:14px; border-right:none; border-bottom:none; border-top-left-radius:10px; }
  .corner.tr{ top:14px; right:14px; border-left:none; border-bottom:none; border-top-right-radius:10px; }
  .corner.bl{ bottom:14px; left:14px; border-right:none; border-top:none; border-bottom-left-radius:10px; }
  .corner.br{ bottom:14px; right:14px; border-left:none; border-top:none; border-bottom-right-radius:10px; }
  .scan-line{ position:absolute; left:14px; right:14px; height:2px; background:linear-gradient(90deg, transparent, var(--accent), transparent); z-index:2; animation:sweep 2.6s ease-in-out infinite; box-shadow:0 0 12px var(--accent); }
  @keyframes sweep{ 0%,100%{ top:14px; opacity:.2;} 50%{ top:calc(100% - 16px); opacity:1;} }

  /* Overlay flash 4 indikator: berhasil, hadir, alpha, gagal */
  .scan-feedback{
    position:absolute; inset:0; z-index:4; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:10px;
    opacity:0; pointer-events:none; transition:opacity .18s ease, background .2s ease;
  }
  .scan-feedback.show-berhasil{ opacity:1; background:rgba(14,165,233,.26); backdrop-filter:blur(2px); }
  .scan-feedback.show-hadir{ opacity:1; background:rgba(22,163,74,.28); backdrop-filter:blur(2px); }
  .scan-feedback.show-alpha{ opacity:1; background:rgba(249,115,22,.28); backdrop-filter:blur(2px); }
  .scan-feedback.show-gagal{ opacity:1; background:rgba(220,38,38,.30); backdrop-filter:blur(2px); }
  .scan-feedback .fb-circle{
    width:72px; height:72px; border-radius:50%; display:flex; align-items:center; justify-content:center;
    color:#fff; transform:scale(.75); transition:transform .22s cubic-bezier(.22,1,.36,1), background .2s ease;
    box-shadow:0 12px 30px rgba(0,0,0,.35);
  }
  .scan-feedback.show-berhasil .fb-circle{ background:var(--info); transform:scale(1); }
  .scan-feedback.show-hadir .fb-circle{ background:var(--hadir); transform:scale(1); }
  .scan-feedback.show-alpha .fb-circle{ background:#F97316; transform:scale(1); }
  .scan-feedback.show-gagal .fb-circle{ background:var(--alpha); transform:scale(1); }
  .scan-feedback .fb-label{
    font-family:var(--font-display); font-size:14px; font-weight:800; color:#fff;
    background:rgba(15,18,34,.78); padding:6px 15px; border-radius:99px; letter-spacing:.02em;
  }

  .scan-status{ margin-top:26px; display:flex; align-items:center; gap:9px; padding:9px 18px; border-radius:99px; background:var(--surface-alt); border:1px solid var(--border); font-size:13px; color:var(--text-muted); transition:background .2s, border-color .2s, color .2s; }
  .scan-status.is-berhasil{ background:rgba(56,189,248,.14); border-color:rgba(56,189,248,.48); color:#7DD3FC; font-weight:600; }
  .scan-status.is-hadir{ background:rgba(34,197,94,.14); border-color:rgba(34,197,94,.48); color:#86EFAC; font-weight:600; }
  .scan-status.is-alpha{ background:rgba(249,115,22,.16); border-color:rgba(249,115,22,.52); color:#FDBA74; font-weight:600; }
  .scan-status.is-gagal{ background:rgba(239,68,68,.14); border-color:rgba(239,68,68,.48); color:#FCA5A5; font-weight:600; }
  .scan-status .pulse{ width:8px; height:8px; border-radius:50%; background:var(--hadir); box-shadow:0 0 0 4px rgba(34,197,94,.2); animation:blink 1.6s ease-in-out infinite; }
  @keyframes blink{ 50%{ opacity:.4; } }

  /* Tombol toggle suara di topbar */
  .btn-sound{
    width:38px; height:38px; border-radius:var(--radius-sm); background:var(--surface-alt); border:1px solid var(--border);
    color:var(--accent); display:inline-flex; align-items:center; justify-content:center; cursor:pointer;
    transition:background .15s, color .15s, border-color .15s;
  }
  .btn-sound:hover{ background:#272D4F; }
  .btn-sound.muted{ color:var(--text-faint); }

  /* ---- Result overlay card (muncul setelah scan sukses via JS) ---- */
  .result-card{ margin-top:24px; width:100%; max-width:400px; padding:20px 22px; border-radius:var(--radius); background:var(--surface-alt); border:1.5px solid var(--border); display:none; align-items:center; gap:16px; text-align:left; animation:pop .35s ease; transition:border-color .2s, background .2s; }
  .result-card.show{ display:flex; }
  .result-card.is-berhasil{ border-color:rgba(56,189,248,.6); background:linear-gradient(135deg, rgba(56,189,248,.14), var(--surface-alt)); }
  .result-card.is-hadir{ border-color:rgba(34,197,94,.65); background:linear-gradient(135deg, rgba(34,197,94,.15), var(--surface-alt)); box-shadow:0 10px 28px -10px rgba(34,197,94,.35); }
  .result-card.is-alpha{ border-color:rgba(249,115,22,.65); background:linear-gradient(135deg, rgba(249,115,22,.16), var(--surface-alt)); box-shadow:0 10px 28px -10px rgba(249,115,22,.32); }
  .result-card.is-gagal{ border-color:rgba(239,68,68,.6); background:linear-gradient(135deg, rgba(239,68,68,.14), var(--surface-alt)); }
  @keyframes pop{ from{ transform:scale(.94); opacity:0;} to{ transform:scale(1); opacity:1;} }
  .result-card img{ width:56px; height:56px; border-radius:12px; object-fit:cover; background:#333; flex:none; }
  .result-card .info{ flex:1; min-width:0; }
  .result-card .info .name{ font-family:var(--font-display); font-weight:700; font-size:15.5px; }
  .result-card .info .meta{ font-size:12.5px; color:var(--text-muted); font-family:var(--font-mono); margin-top:2px; }
  .badge-status{ font-size:11.5px; font-weight:700; padding:5px 11px; border-radius:99px; font-family:var(--font-display); flex:none; }
  .badge-status.hadir{ background:rgba(34,197,94,.15); color:var(--hadir); }
  .badge-status.terlambat{ background:rgba(245,158,11,.15); color:var(--terlambat); }
  .badge-status.alpha,
  .badge-status.error{ background:rgba(239,68,68,.15); color:var(--alpha); }

  /* ---- Sidebar: riwayat live ---- */
  .side-panel{ display:flex; flex-direction:column; gap:20px; }
  .card{ background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); padding:20px; }
  .card h3{ font-family:var(--font-display); font-size:14.5px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; justify-content:space-between; }
  .card h3 .live-tag{ font-size:10.5px; font-family:var(--font-mono); color:var(--accent); background:rgba(45,212,191,.12); padding:3px 8px; border-radius:99px; display:flex; align-items:center; gap:5px; }
  .card h3 .live-tag::before{ content:''; width:6px; height:6px; border-radius:50%; background:var(--accent); animation:blink 1.6s infinite; }

  .feed-item{ display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid var(--border); }
  .feed-item:last-child{ border-bottom:none; }
  .feed-item .avatar{ width:38px; height:38px; border-radius:10px; background:var(--surface-alt); flex:none; object-fit:cover; }
  .feed-item .txt{ flex:1; min-width:0; }
  .feed-item .txt .n{ font-size:13px; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .feed-item .txt .t{ font-size:11px; color:var(--text-faint); font-family:var(--font-mono); }
  .feed-item .dot-status{ width:8px; height:8px; border-radius:50%; flex:none; }
  .dot-status.hadir{ background:var(--hadir); }
  .dot-status.terlambat{ background:var(--terlambat); }
  .dot-status.alpha{ background:var(--alpha); }
  .empty-feed{ font-size:12.5px; color:var(--text-faint); text-align:center; padding:20px 0; }

  .stat-row{ display:flex; gap:10px; }
  .stat-box{ flex:1; background:var(--surface-alt); border-radius:var(--radius-sm); padding:12px; text-align:center; }
  .stat-box b{ display:block; font-family:var(--font-display); font-size:19px; font-weight:800; }
  .stat-box span{ font-size:10.5px; color:var(--text-faint); text-transform:uppercase; letter-spacing:.05em; }

  a.link-back{ display:block; text-align:center; margin-top:14px; font-size:12.5px; color:var(--text-faint); text-decoration:none; }
  a.link-back:hover{ color:var(--text-muted); }

  @media (max-width:960px){ .layout{ grid-template-columns:1fr; padding:0 20px 30px; } .topbar{ padding:18px 20px; } .topbar-right{ gap:12px; } }
  @media (max-width:480px){ .btn-back .btn-back-text{ display:none; } .btn-back{ padding:9px 10px; } .clock .time{ font-size:17px; } .topbar-right{ gap:10px; } }
</style>
</head>
<body>

  <div class="topbar">
    <div class="brand">
      <div class="brand-mark">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#F1F2FA" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
      </div>
      <span>SIAP<em>QR</em> · SMPN 6 Baubau</span>
    </div>
    <div class="topbar-right">
      <div class="clock">
        <div class="time" id="jamSekarang">--:--:--</div>
        <div class="date" id="tanggalSekarang">-</div>
      </div>
      <button type="button" class="btn-sound" id="btnToggleFlip" title="Balik tampilan kamera" aria-label="Balik tampilan kamera">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v14c0 1.1.9 2 2 2h3"/><path d="M16 3h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-3"/><line x1="12" y1="20" x2="12" y2="22"/><line x1="12" y1="14" x2="12" y2="16"/><line x1="12" y1="8" x2="12" y2="10"/><line x1="12" y1="2" x2="12" y2="4"/></svg>
      </button>
      <button type="button" class="btn-sound" id="btnToggleSound" title="Suara aktif (klik untuk bisukan)" aria-label="Aktifkan atau matikan suara">
        <svg id="iconSoundOn" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>
        <svg id="iconSoundOff" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>
      </button>
      <a href="<?= htmlspecialchars($dashboard_url); ?>" class="btn-back">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><polyline points="12 19 5 12 12 5"/></svg>
        <span class="btn-back-text">Dashboard</span>
      </a>
    </div>
  </div>

  <div class="layout">
    <!-- ============ SCANNER ============ -->
    <section class="scanner-hero">
      <div class="eyebrow">Pindai Kartu Siswa</div>
      <h1>Arahkan kode QR kartu ke kamera</h1>
      <p>Hadir s.d. <b><?= htmlspecialchars($scan_batas_hadir); ?></b> · Terlambat s.d. <b><?= htmlspecialchars($scan_batas_toleransi); ?></b> (<b><?= htmlspecialchars($scan_zona_waktu); ?></b>)</p>

      <div class="scan-frame" id="scanFrame">
        <div id="qr-reader"></div>
        <div class="corner tl"></div><div class="corner tr"></div>
        <div class="corner bl"></div><div class="corner br"></div>
        <div class="scan-line" id="scanLine"></div>
        <div class="scan-feedback" id="scanFeedback">
          <div class="fb-circle" id="scanFeedbackIcon"></div>
          <div class="fb-label" id="scanFeedbackLabel">Presensi Berhasil</div>
        </div>
      </div>

      <div class="scan-status" id="scanStatus">
        <span class="pulse"></span> Kamera siap — arahkan kode QR
      </div>

      <!-- Result card diisi & ditampilkan oleh JS setelah respons actions/proses_absen.php -->
      <div class="result-card" id="resultCard">
        <img id="resultFoto" src="../../assets/img/siswa/default.png" alt="Foto siswa">
        <div class="info">
          <div class="name" id="resultNama">—</div>
          <div class="meta" id="resultMeta">NISN — · —</div>
        </div>
        <span class="badge-status hadir" id="resultBadge">Hadir</span>
      </div>
    </section>

    <!-- ============ SIDEBAR: statistik & riwayat live ============ -->
    <aside class="side-panel">
      <div class="card">
        <h3>Ringkasan Hari Ini</h3>
        <div class="stat-row">
          <div class="stat-box"><b id="statHadir">0</b><span>Hadir</span></div>
          <div class="stat-box"><b id="statTerlambat">0</b><span>Terlambat</span></div>
          <div class="stat-box"><b id="statTotal">0</b><span>Total Scan</span></div>
        </div>
      </div>

      <div class="card" style="flex:1;">
        <h3>Riwayat Terbaru <span class="live-tag">Live</span></h3>
        <!-- Diisi via AJAX polling ke actions/get_live_absensi.php setiap 5-10 detik -->
        <div id="feedList">
          <p class="empty-feed">Belum ada aktivitas absensi hari ini.</p>
        </div>
      </div>
    </aside>
  </div>

<!-- Library pemindai QR (vendor lokal) -->
<script src="../../assets/vendor/html5-qrcode.min.js?v=<?= time(); ?>"></script>
<script>
  /* ---------- Jam & tanggal realtime sesuai zona waktu pengaturan (WIB/WITA/WIT) ---------- */
  const ACTIVE_TZ = <?= json_encode($scan_php_tz); ?>;
  const ACTIVE_ZONA = <?= json_encode($scan_zona_waktu); ?>;
  function updateClock(){
    const now = new Date();
    const jamStr = now.toLocaleTimeString('id-ID', { timeZone: ACTIVE_TZ, hour12: false });
    document.getElementById('jamSekarang').textContent = jamStr + ' ' + ACTIVE_ZONA;
    document.getElementById('tanggalSekarang').textContent = now.toLocaleDateString('id-ID', { timeZone: ACTIVE_TZ, weekday:'long', day:'numeric', month:'long', year:'numeric' });
  }
  updateClock();
  setInterval(updateClock, 1000);

  /* ---------- Inisialisasi html5-qrcode ---------- */
  const scanStatus = document.getElementById('scanStatus');
  let isProcessing = false;

  function onScanSuccess(decodedText /*, decodedResult */){
    if (isProcessing) return; // cegah double-scan saat request sedang berjalan
    isProcessing = true;
    scanStatus.innerHTML = '<span class="pulse"></span> Memproses absensi...';
    kirimAbsensi(decodedText);
  }

  try {
    const html5QrCode = new Html5Qrcode("qr-reader");
    html5QrCode.start(
      { facingMode: "environment" },
      { fps: 10, qrbox: { width: 260, height: 260 } },
      onScanSuccess
    ).catch(function(err){
      scanStatus.innerHTML = 'Kamera tidak dapat diakses. Pastikan izin kamera aktif.';
    });
  } catch (e) {
    scanStatus.innerHTML = 'Pemindai gagal dimuat. Coba muat ulang halaman.';
  }

  /* ---------- Kirim token ke actions/proses_absen.php ---------- */
  async function kirimAbsensi(token){
    try {
      const res = await fetch('../../actions/proses_absen.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ qr_code_token: token, timezone: Intl.DateTimeFormat().resolvedOptions().timeZone })
      });
      const data = await res.json();
      tampilkanHasil(data);

      // Kirim Web Push ke HP Orang Tua secara asinkron (tidak memblokir suara & indikator scan)
      if (data.success && data.push_data && data.push_data.id_orang_tua) {
        fetch('../../actions/kirim_push_absensi.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(data.push_data),
          keepalive: true
        }).catch(function(){});
      }
    } catch (err) {
      tampilkanHasil({ success:false, message:'Koneksi terputus. Coba pindai ulang.' });
    } finally {
      setTimeout(function(){
        isProcessing = false;
        scanStatus.classList.remove('is-berhasil', 'is-hadir', 'is-alpha', 'is-gagal');
        scanStatus.innerHTML = '<span class="pulse"></span> Kamera siap — arahkan kode QR';
      }, 2800);
    }
  }

  /* ---------- Efek Suara Web Audio API (pre-warmed agar 0ms delay) ---------- */
  let soundEnabled = true;
  let audioCtx = null;
  let audioComp = null;

  function getAudioEngine() {
    if (!audioCtx) {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (Ctx) {
        audioCtx = new Ctx({ latencyHint: 'interactive' });
        audioComp = audioCtx.createDynamicsCompressor();
        audioComp.threshold.value = -10;
        audioComp.knee.value = 12;
        audioComp.ratio.value = 6;
        audioComp.connect(audioCtx.destination);
      }
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(function(){});
    }
    return { ctx: audioCtx, dest: audioComp || (audioCtx && audioCtx.destination) };
  }

  // Pre-warm AudioContext saat halaman dibuka & interaksi pertama agar tidak ada jeda saat scan pertama
  try { getAudioEngine(); } catch (e) {}
  ['pointerdown', 'touchstart', 'keydown'].forEach(function(evt){
    document.addEventListener(evt, function(){ getAudioEngine(); }, { once: true, passive: true });
  });

  const btnToggleFlip = document.getElementById('btnToggleFlip');
  const scanFrameEl = document.getElementById('scanFrame');
  if (btnToggleFlip && scanFrameEl) {
    let isFlipped = localStorage.getItem('siapqr_cam_flip') !== '0';
    function applyFlipState() {
      scanFrameEl.classList.toggle('no-flip', !isFlipped);
      btnToggleFlip.classList.toggle('muted', !isFlipped);
      btnToggleFlip.title = isFlipped ? 'Tampilan kamera terbalik (klik untuk normal)' : 'Tampilan kamera normal (klik untuk balik)';
    }
    applyFlipState();
    btnToggleFlip.addEventListener('click', function(){
      isFlipped = !isFlipped;
      localStorage.setItem('siapqr_cam_flip', isFlipped ? '1' : '0');
      applyFlipState();
    });
  }

  const btnToggleSound = document.getElementById('btnToggleSound');
  if (btnToggleSound) {
    btnToggleSound.addEventListener('click', function(){
      soundEnabled = !soundEnabled;
      btnToggleSound.classList.toggle('muted', !soundEnabled);
      btnToggleSound.title = soundEnabled ? 'Suara aktif (klik untuk bisukan)' : 'Suara dibisukan (klik untuk aktifkan)';
      document.getElementById('iconSoundOn').style.display = soundEnabled ? 'block' : 'none';
      document.getElementById('iconSoundOff').style.display = soundEnabled ? 'none' : 'block';
      if (soundEnabled) playScanSound('berhasil');
    });
  }

  /* ---------- 4 Efek Suara Terpisah: berhasil, hadir, alpha, gagal ---------- */
  function playScanSound(type) {
    if (!soundEnabled) return;
    try {
      const eng = getAudioEngine();
      const ctx = eng.ctx;
      const dest = eng.dest;
      if (!ctx || !dest) return;
      const now = ctx.currentTime;

      if (type === 'berhasil') {
        // 1. BERHASIL DISCAN & PRESENSI: beep scanner konfirmasi 2 nada cepat & jernih (880 -> 1175 Hz)
        [880, 1174.66].forEach(function(freq, idx){
          const start = now + idx * 0.07;
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.type = 'sine';
          osc.frequency.setValueAtTime(freq, start);
          gain.gain.setValueAtTime(0.001, start);
          gain.gain.exponentialRampToValueAtTime(0.9, start + 0.01);
          gain.gain.exponentialRampToValueAtTime(0.001, start + 0.14);
          osc.connect(gain);
          gain.connect(dest);
          osc.start(start);
          osc.stop(start + 0.16);
        });
      } else if (type === 'hadir') {
        // 2. HADIR: chime 3 nada naik cerah & lantang (C6 -> E6 -> G6)
        [1046.5, 1318.5, 1568.0].forEach(function(freq, idx){
          const start = now + idx * 0.085;
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.type = 'triangle';
          osc.frequency.setValueAtTime(freq, start);
          gain.gain.setValueAtTime(0.001, start);
          gain.gain.exponentialRampToValueAtTime(0.95, start + 0.012);
          gain.gain.exponentialRampToValueAtTime(0.001, start + 0.28);
          osc.connect(gain);
          gain.connect(dest);
          osc.start(start);
          osc.stop(start + 0.30);
        });
      } else if (type === 'alpha') {
        // 3. ALPHA: nada peringatan 3 ketukan turun (520 -> 390 -> 310 Hz)
        [520, 390, 310].forEach(function(freq, idx){
          const start = now + idx * 0.12;
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.type = 'square';
          osc.frequency.setValueAtTime(freq, start);
          gain.gain.setValueAtTime(0.001, start);
          gain.gain.exponentialRampToValueAtTime(0.55, start + 0.01);
          gain.gain.exponentialRampToValueAtTime(0.001, start + 0.13);
          osc.connect(gain);
          gain.connect(dest);
          osc.start(start);
          osc.stop(start + 0.15);
        });
      } else {
        // 4. GAGAL DISCAN / GAGAL PRESENSI: buzzer rendah 2 nada tegas (240 -> 155 Hz)
        [240, 155].forEach(function(freq, idx){
          const start = now + idx * 0.16;
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.type = 'sawtooth';
          osc.frequency.setValueAtTime(freq, start);
          gain.gain.setValueAtTime(0.001, start);
          gain.gain.exponentialRampToValueAtTime(0.8, start + 0.01);
          gain.gain.exponentialRampToValueAtTime(0.001, start + 0.20);
          osc.connect(gain);
          gain.connect(dest);
          osc.start(start);
          osc.stop(start + 0.22);
        });
      }
    } catch (e) {}
  }

  let feedbackTimer = null;
  let stageTimer = null;
  const FEEDBACK_ICONS = {
    berhasil: '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><polyline points="9 12 11 14 15 10"/></svg>',
    hadir: '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    alpha: '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="7" x2="12" y2="13"/><line x1="12" y1="16.5" x2="12.01" y2="16.5"/></svg>',
    gagal: '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>'
  };

  function triggerVisualFeedback(mode, labelText, durationMs) {
    const frame = document.getElementById('scanFrame');
    const fb = document.getElementById('scanFeedback');
    const fbIcon = document.getElementById('scanFeedbackIcon');
    const fbLabel = document.getElementById('scanFeedbackLabel');
    if (!frame || !fb) return;

    if (feedbackTimer) clearTimeout(feedbackTimer);
    frame.classList.remove('scan-berhasil', 'scan-hadir', 'scan-alpha', 'scan-gagal');
    fb.classList.remove('show-berhasil', 'show-hadir', 'show-alpha', 'show-gagal');

    frame.classList.add('scan-' + mode);
    fb.classList.add('show-' + mode);
    fbIcon.innerHTML = FEEDBACK_ICONS[mode] || FEEDBACK_ICONS.berhasil;
    fbLabel.textContent = labelText || '';

    if (durationMs > 0) {
      feedbackTimer = setTimeout(function(){
        frame.classList.remove('scan-berhasil', 'scan-hadir', 'scan-alpha', 'scan-gagal');
        fb.classList.remove('show-berhasil', 'show-hadir', 'show-alpha', 'show-gagal');
      }, durationMs);
    }
  }

  function convertTimeToLocal(timeStr) {
    if (!timeStr || timeStr === '--:--:--') return timeStr;
    return timeStr;
  }

  function resolveFotoPath(path) {
    if (!path) return '../../assets/img/siswa/default.png';
    if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('../../')) return path;
    return '../../' + path.replace(/^\/+/, '');
  }

  let resultTimer = null;
  function tampilkanHasil(data){
    const card = document.getElementById('resultCard');
    const badge = document.getElementById('resultBadge');
    if (stageTimer) clearTimeout(stageTimer);
    card.classList.remove('is-berhasil', 'is-hadir', 'is-alpha', 'is-gagal');
    scanStatus.classList.remove('is-berhasil', 'is-hadir', 'is-alpha', 'is-gagal');

    if (data.success) {
      const isAlpha = data.status === 'alpha';
      const statusLabel = data.status ? data.status.charAt(0).toUpperCase() + data.status.slice(1) : 'Hadir';

      // TAHAP 1: Indikator & Suara BERHASIL DISCAN & PRESENSI terlebih dahulu
      playScanSound('berhasil');
      triggerVisualFeedback('berhasil', 'Kartu Terbaca', 0);
      card.classList.add('is-berhasil');
      scanStatus.classList.add('is-berhasil');
      scanStatus.innerHTML = '<span class="pulse"></span> Presensi berhasil dicatat...';
      if (navigator.vibrate) navigator.vibrate(90);

      document.getElementById('resultFoto').src = resolveFotoPath(data.foto_siswa);
      document.getElementById('resultNama').textContent = data.nama_siswa;
      document.getElementById('resultMeta').textContent = 'NISN ' + data.nisn + ' · ' + convertTimeToLocal(data.jam_masuk);
      badge.textContent = statusLabel;
      badge.className = 'badge-status ' + (data.status === 'terlambat' ? 'terlambat' : (isAlpha ? 'alpha' : 'hadir'));

      // TAHAP 2: Setelah indikator & suara BERHASIL selesai (~600ms), lanjut ke indikator & suara ALPHA atau HADIR
      stageTimer = setTimeout(function(){
        card.classList.remove('is-berhasil');
        scanStatus.classList.remove('is-berhasil');

        if (isAlpha) {
          playScanSound('alpha');
          triggerVisualFeedback('alpha', 'Status: ALPHA', 1800);
          card.classList.add('is-alpha');
          scanStatus.classList.add('is-alpha');
          scanStatus.innerHTML = 'Status Alpha — melewati batas jam masuk';
          if (navigator.vibrate) navigator.vibrate([90, 50, 90]);
        } else {
          playScanSound('hadir');
          triggerVisualFeedback('hadir', 'Status: ' + statusLabel.toUpperCase(), 1800);
          card.classList.add('is-hadir');
          scanStatus.classList.add('is-hadir');
          scanStatus.innerHTML = '<span class="pulse"></span> ' + statusLabel + ' — Presensi tercatat';
          if (navigator.vibrate) navigator.vibrate(140);
        }
      }, 600);

      muatUlangFeed();
    } else {
      // GAGAL DISCAN / GAGAL PRESENSI: indikator & suara gagal sendiri
      playScanSound('gagal');
      triggerVisualFeedback('gagal', 'Presensi Gagal', 1800);
      document.getElementById('resultFoto').src = '../../assets/img/siswa/default.png';
      document.getElementById('resultNama').textContent = 'Presensi Gagal';
      document.getElementById('resultMeta').textContent = data.message || 'Kartu QR tidak dikenali';
      badge.textContent = 'Gagal';
      badge.className = 'badge-status error';
      card.classList.add('is-gagal');

      scanStatus.classList.add('is-gagal');
      scanStatus.innerHTML = 'Gagal — ' + (data.message || 'Kartu QR tidak dikenali');
      if (navigator.vibrate) navigator.vibrate([80, 60, 80]);
    }

    card.classList.add('show');
    if (resultTimer) clearTimeout(resultTimer);
    resultTimer = setTimeout(function(){ card.classList.remove('show'); }, 4500);
  }

  /* ---------- AJAX Polling: riwayat live & statistik hari ini ---------- */
  async function muatUlangFeed(){
    try {
      const res = await fetch('../../actions/get_live_absensi.php');
      const data = await res.json();

      document.getElementById('statHadir').textContent = data.hadir ?? 0;
      document.getElementById('statTerlambat').textContent = data.statTerlambat ?? data.terlambat ?? 0;
      document.getElementById('statTotal').textContent = data.total ?? 0;

      const list = document.getElementById('feedList');
      if (!data.riwayat || data.riwayat.length === 0) {
        list.innerHTML = '<p class="empty-feed">Belum ada aktivitas absensi hari ini.</p>';
        return;
      }
      list.innerHTML = data.riwayat.map(function(item){
        const dotClass = item.status === 'terlambat' ? 'terlambat' : (item.status === 'alpha' ? 'alpha' : 'hadir');
        return '<div class="feed-item">' +
          '<img class="avatar" src="' + resolveFotoPath(item.foto_siswa) + '" alt="">' +
          '<div class="txt"><div class="n">' + item.nama_siswa + '</div><div class="t">' + convertTimeToLocal(item.jam_masuk) + ' · ' + item.nisn + '</div></div>' +
          '<span class="dot-status ' + dotClass + '"></span>' +
        '</div>';
      }).join('');
    } catch (err) {
      console.error('Gagal memuat riwayat absensi:', err);
    }
  }

  muatUlangFeed();
  setInterval(muatUlangFeed, 7000); // polling setiap 7 detik
</script>
</body>
</html>
