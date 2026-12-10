<?php
session_start();
if (isset($_SESSION['role'])) {
    header("Location: views/" . $_SESSION['role'] . "/dashboard.php");
    exit();
}
require_once 'config/database.php';

$last_absensi = 'Belum ada data';
$q_last = mysqli_query($conn, "SELECT nisn, jam_masuk, tanggal FROM absensi ORDER BY tanggal DESC, jam_masuk DESC LIMIT 1");
if ($q_last && $row_last = mysqli_fetch_assoc($q_last)) {
    $last_absensi = "NISN " . htmlspecialchars($row_last['nisn']) . " · " . htmlspecialchars($row_last['jam_masuk']);
}

$login_error = '';
if (isset($_SESSION['login_error'])) {
    $login_error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk — SIAP QR | SMPN 6 Baubau</title>
<link rel="manifest" href="manifest.json">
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
    --danger:#DC2626; --danger-light:#FEECEC;
    --radius:14px; --radius-sm:9px;
    --shadow-sm:0 1px 2px rgba(27,33,64,.06);
    --shadow-md:0 8px 24px rgba(27,33,64,.08);
    --shadow-lg:0 24px 48px -12px rgba(27,33,64,.18);
    --font-display:'Plus Jakarta Sans', sans-serif;
    --font-body:'Inter', sans-serif;
    --font-mono:'JetBrains Mono', monospace;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{
    font-family:var(--font-body); color:var(--text); background:var(--bg);
    min-height:100vh; display:flex; align-items:stretch;
  }
  /* ---- Left: brand panel ---- */
  .brand-panel{
    flex:1 1 46%; position:relative; overflow:hidden;
    background:linear-gradient(160deg,#3730A3 0%, #4F46E5 55%, #4338CA 100%);
    color:#fff; display:flex; flex-direction:column; justify-content:space-between;
    padding:48px 56px;
  }
  .brand-panel::before,.brand-panel::after{
    content:''; position:absolute; border-radius:50%;
    background:radial-gradient(circle at 30% 30%, rgba(255,255,255,.16), rgba(255,255,255,0) 70%);
  }
  .brand-panel::before{ width:520px; height:520px; top:-180px; right:-160px; }
  .brand-panel::after{ width:360px; height:360px; bottom:-140px; left:-100px; background:radial-gradient(circle at 60% 40%, rgba(20,184,166,.28), rgba(20,184,166,0) 70%);}
  .brand-top{ position:relative; z-index:2; display:flex; align-items:center; gap:12px; }
  .brand-mark{
    width:42px; height:42px; border-radius:11px; background:rgba(255,255,255,.16);
    display:flex; align-items:center; justify-content:center; backdrop-filter:blur(4px);
  }
  .brand-mark svg{ width:22px; height:22px; }
  .brand-name{ font-family:var(--font-display); font-weight:800; font-size:19px; letter-spacing:.2px; }
  .brand-name span{ color:#99F6E4; }
  .brand-hero{ position:relative; z-index:2; max-width:420px; }
  .brand-hero .eyebrow{
    font-family:var(--font-mono); font-size:12px; letter-spacing:.14em; text-transform:uppercase;
    color:#C7D2FE; margin-bottom:18px; display:flex; align-items:center; gap:8px;
  }
  .brand-hero .eyebrow::before{ content:''; width:18px; height:1px; background:#99F6E4; display:inline-block; }
  .brand-hero h1{ font-family:var(--font-display); font-weight:800; font-size:38px; line-height:1.2; margin-bottom:16px; }
  .brand-hero p{ color:#DDD6FE; font-size:15px; line-height:1.7; }
  .brand-stats{ position:relative; z-index:2; display:flex; gap:32px; }
  .brand-stats div b{ font-family:var(--font-display); display:block; font-size:24px; font-weight:800; }
  .brand-stats div span{ font-size:12.5px; color:#C7D2FE; }
  .brand-scan-visual{
    position:relative; z-index:2; align-self:flex-start; margin-top:8px;
    width:100%; max-width:340px; border-radius:16px; padding:18px;
    background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.16); backdrop-filter:blur(6px);
    display:flex; align-items:center; gap:14px;
  }
  .brand-scan-visual .dot{ width:9px; height:9px; border-radius:50%; background:#4ADE80; box-shadow:0 0 0 4px rgba(74,222,128,.25); flex:none; }
  .brand-scan-visual small{ display:block; color:#C7D2FE; font-size:11px; margin-bottom:2px; }
  .brand-scan-visual strong{ font-family:var(--font-mono); font-size:13px; font-weight:500; }

  /* ---- Right: form panel ---- */
  .form-panel{
    flex:1 1 54%; display:flex; align-items:center; justify-content:center; padding:40px;
  }
  .form-card{ width:100%; max-width:392px; }
  .form-card .kicker{ font-family:var(--font-mono); font-size:12px; color:var(--text-faint); letter-spacing:.08em; text-transform:uppercase; margin-bottom:10px; }
  .form-card h2{ font-family:var(--font-display); font-size:27px; font-weight:800; margin-bottom:8px; }
  .form-card .sub{ color:var(--text-muted); font-size:14.5px; margin-bottom:32px; }

  .alert{
    display:none; align-items:flex-start; gap:10px; padding:12px 14px; border-radius:var(--radius-sm);
    background:var(--danger-light); border:1px solid #F8CACA; color:#991B1B; font-size:13.5px; margin-bottom:20px;
  }
  .alert.show{ display:flex; }
  .alert svg{ flex:none; margin-top:1px; }

  form{ display:flex; flex-direction:column; gap:18px; }
  .field label{ display:block; font-size:13px; font-weight:600; color:var(--text); margin-bottom:7px; }
  .field .input-wrap{ position:relative; }
  .field input{
    width:100%; padding:12.5px 14px 12.5px 42px; border-radius:var(--radius-sm); border:1.5px solid var(--border);
    background:var(--surface-alt); font-family:var(--font-body); font-size:14.5px; color:var(--text);
    outline:none; transition:border-color .15s, background .15s, box-shadow .15s;
  }
  .field input:focus{ border-color:var(--primary); background:#fff; box-shadow:0 0 0 3.5px var(--primary-light); }
  .field .input-wrap > svg{ position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--text-faint); pointer-events:none; }
  .toggle-pass{ position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:var(--text-faint); padding:4px; display:flex; }
  .toggle-pass:hover{ color:var(--text-muted); }

  .row-between{ display:flex; align-items:center; justify-content:space-between; font-size:13px; }
  .remember{ display:flex; align-items:center; gap:8px; color:var(--text-muted); }
  .remember input{ accent-color:var(--primary); width:15px; height:15px; }
  .row-between a{ color:var(--primary); text-decoration:none; font-weight:600; }
  .row-between a:hover{ text-decoration:underline; }

  .btn-submit{
    margin-top:6px; width:100%; padding:13px; border:none; border-radius:var(--radius-sm);
    background:var(--primary); color:#fff; font-family:var(--font-display); font-weight:700; font-size:14.5px;
    cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;
    transition:background .15s, transform .1s; box-shadow:var(--shadow-md);
  }
  .btn-submit:hover{ background:var(--primary-dark); }
  .btn-submit:active{ transform:scale(.985); }
  .btn-submit:disabled{ opacity:.7; cursor:not-allowed; }
  .spinner{ width:15px; height:15px; border-radius:50%; border:2px solid rgba(255,255,255,.4); border-top-color:#fff; animation:spin .7s linear infinite; display:none; }
  .btn-submit.loading .spinner{ display:inline-block; }
  .btn-submit.loading .btn-label{ display:none; }
  @keyframes spin{ to{ transform:rotate(360deg); } }

  .divider-note{ margin-top:28px; text-align:center; font-size:12.5px; color:var(--text-faint); line-height:1.7; }
  .role-chips{ display:flex; flex-wrap:wrap; gap:6px; margin-top:14px; justify-content:center; }
  .role-chips span{ font-size:11px; padding:4px 9px; border-radius:99px; background:var(--surface-alt); border:1px solid var(--border); color:var(--text-muted); font-family:var(--font-mono); }

  @media (max-width:880px){
    body{ flex-direction:column; }
    .brand-panel{ flex:none; padding:32px; min-height:260px; }
    .brand-hero h1{ font-size:26px; }
    .brand-scan-visual, .brand-stats{ display:none; }
    .form-panel{ padding:32px 24px; }
  }
</style>
</head>
<body>

  <!-- ============ PANEL KIRI: BRANDING ============ -->
  <aside class="brand-panel">
    <div class="brand-top">
      <div class="brand-mark">
        <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M14 14h3v3h-3zM19 14h2v2h-2zM14 19h2v2h-2zM19 19h2v2h-2z"/></svg>
      </div>
      <div class="brand-name">SIAP<span>QR</span></div>
    </div>

    <div class="brand-hero">
      <div class="eyebrow">SMPN 6 Baubau</div>
      <h1>Kehadiran siswa terpantau, tanpa jeda.</h1>
      <p>Kehadiran siswa langsung tercatat dan dapat dipantau oleh Guru BK, Wali Kelas, dan Orang Tua.</p>
    </div>

    <div>
      <div class="brand-scan-visual">
        <span class="dot"></span>
        <div>
          <small>Absensi masuk terakhir</small>
          <strong id="lastAbsenDisplay" data-nisn="<?= htmlspecialchars($row_last['nisn'] ?? ''); ?>" data-time="<?= htmlspecialchars($row_last['jam_masuk'] ?? ''); ?>" data-date="<?= htmlspecialchars($row_last['tanggal'] ?? ''); ?>"><?= htmlspecialchars($last_absensi); ?></strong>
        </div>
      </div>
    </div>
  </aside>

  <!-- ============ PANEL KANAN: FORM LOGIN ============ -->
  <main class="form-panel">
    <div class="form-card">
      <div class="kicker">Portal Internal</div>
      <h2>Masuk ke akun Anda</h2>
      <p class="sub">Masuk menggunakan akun dari Admin sekolah.</p>

      <!-- Alert error login dari sesi PHP -->
      <div class="alert <?= !empty($login_error) ? 'show' : ''; ?>" id="loginAlert">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16h.01"/></svg>
        <span id="loginAlertText"><?= !empty($login_error) ? htmlspecialchars($login_error) : 'Username atau kata sandi salah. Silakan coba lagi.'; ?></span>
      </div>

      <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
        <div class="alert show" style="background:#EAFBEF; color:#16A34A; border:1px solid #86EFAC;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>
          <span>Anda sudah keluar.</span>
        </div>
      <?php endif; ?>
      <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
        <div class="alert show">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16h.01"/></svg>
          <span>Silakan masuk terlebih dahulu.</span>
        </div>
      <?php endif; ?>

      <!-- Form ini akan di-submit via Fetch API ke actions/login_process.php -->
      <form id="formLogin" action="actions/login_process.php" method="POST" autocomplete="off">
        <div class="field">
          <label for="username">Username</label>
          <div class="input-wrap">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
            <input type="text" id="username" name="username" placeholder="mis. bk.andini" required>
          </div>
        </div>

        <div class="field">
          <label for="password">Kata Sandi</label>
          <div class="input-wrap">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
            <button type="button" class="toggle-pass" id="togglePass" aria-label="Tampilkan kata sandi">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>

        <div class="row-between">
          <label class="remember"><input type="checkbox" name="remember"> Ingat saya</label>
          <a href="#">Lupa kata sandi?</a>
        </div>

        <button type="submit" class="btn-submit" id="btnSubmit">
          <span class="spinner"></span>
          <span class="btn-label">Masuk</span>
        </button>
      </form>

      <p class="divider-note">Belum punya akun? Hubungi Admin sekolah.</p>
      <div class="role-chips">
        <span>Admin</span><span>Guru BK</span><span>Wali Kelas</span><span>Orang Tua</span>
      </div>
    </div>
  </main>

<script>
  // Toggle tampilkan/sembunyikan kata sandi
  document.getElementById('togglePass').addEventListener('click', function(){
    const pass = document.getElementById('password');
    pass.type = pass.type === 'password' ? 'text' : 'password';
  });

  // Submit form login dengan POST standar (kompatibel dengan proteksi cookie hosting seperti InfinityFree)
  const formLogin = document.getElementById('formLogin');
  const btnSubmit = document.getElementById('btnSubmit');

  formLogin.addEventListener('submit', function(){
    btnSubmit.classList.add('loading');
    btnSubmit.disabled = true;
  });

  function convertTimeToLocal(timeStr) {
    if (!timeStr || timeStr === '--:--:--') return timeStr;
    return timeStr;
  }

  const el = document.getElementById('lastAbsenDisplay');
  if (el) {
    const nisn = el.getAttribute('data-nisn');
    const time = el.getAttribute('data-time');
    const date = el.getAttribute('data-date');
    if (nisn && time) {
      el.textContent = `NISN ${nisn} · ${convertTimeToLocal(time, date)}`;
    }
  }
</script>
</body>
</html>