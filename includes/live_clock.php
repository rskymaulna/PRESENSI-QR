<?php
/**
 * Komponen Real-Time Timer Header (digunakan di semua halaman peran)
 * Format: hari, tanggal bulan tahun | jam:menit:detik WIT/WITA/WIB
 * Mengikuti pengaturan batas_hadir, batas_toleransi, dan zona_waktu dari Admin.
 */
if (!isset($PENGATURAN_PRESENSI) || !is_array($PENGATURAN_PRESENSI)) {
    if (!isset($conn)) {
        require_once __DIR__ . '/../config/database.php';
    }
    if (!isset($PENGATURAN_PRESENSI) || !is_array($PENGATURAN_PRESENSI)) {
        require_once __DIR__ . '/pengaturan_waktu.php';
        $PENGATURAN_PRESENSI = apply_pengaturan_timezone($conn);
    }
}

$__lc_batas_hadir     = substr($PENGATURAN_PRESENSI['batas_hadir'] ?? '07:20:00', 0, 5);
$__lc_batas_toleransi = substr($PENGATURAN_PRESENSI['batas_toleransi'] ?? '07:30:00', 0, 5);
$__lc_zona_waktu      = $PENGATURAN_PRESENSI['zona_waktu'] ?? 'WITA';
?>
<style id="siapLiveClockStyle">
  .topbar-right{ display:flex; align-items:center; gap:14px; }
  .live-clock{
    display:inline-flex; align-items:center; gap:9px;
    padding:8px 14px; border-radius:var(--radius-sm, 10px);
    background:var(--surface, #FFFFFF); border:1px solid var(--border, #E4E7F0);
    box-shadow:var(--shadow-sm, 0 1px 2px rgba(27,33,64,.06));
    font-size:12.5px; color:var(--text, #1B2140); white-space:nowrap;
  }
  .live-clock .lc-dot{
    width:8px; height:8px; border-radius:50%; flex:none;
    background:var(--hadir, #16A34A); box-shadow:0 0 0 3px var(--hadir-light, #DCFCE7);
  }
  .live-clock.status-terlambat .lc-dot{
    background:var(--terlambat, #F59E0B); box-shadow:0 0 0 3px var(--terlambat-light, #FEF3C7);
  }
  .live-clock.status-alpha .lc-dot{
    background:var(--alpha, #DC2626); box-shadow:0 0 0 3px var(--alpha-light, #FEE2E2);
  }
  .live-clock .lc-date{ color:var(--text-muted, #6B7280); font-weight:500; }
  .live-clock .lc-sep{ color:var(--border, #E4E7F0); font-weight:600; }
  .live-clock .lc-time{
    font-family:var(--font-mono, 'JetBrains Mono', monospace);
    font-weight:600; font-variant-numeric:tabular-nums; color:var(--text, #1B2140);
  }
  @media (max-width: 768px) {
    .topbar { flex-wrap: wrap; gap: 10px; }
    .topbar-right, .top-actions { width: 100%; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .live-clock { font-size: 11.5px; padding: 7px 11px; white-space: normal; flex: 1; min-width: 0; }
  }
</style>
<div class="live-clock" id="liveClock" aria-live="off">
  <span class="lc-dot" aria-hidden="true"></span>
  <span class="lc-date" id="liveClockDate">-</span>
  <span class="lc-sep" aria-hidden="true">|</span>
  <span class="lc-time" id="liveClockTime">--:--:-- <?= htmlspecialchars($__lc_zona_waktu); ?></span>
</div>
<script>
(function(){
  if (window.__siapLiveClockInit) return;
  window.__siapLiveClockInit = true;

  const ZONA_TZ_MAP = {
    WIB: 'Asia/Jakarta',
    WITA: 'Asia/Makassar',
    WIT: 'Asia/Jayapura'
  };

  const setting = {
    batas_hadir: <?= json_encode($__lc_batas_hadir); ?>,
    batas_toleransi: <?= json_encode($__lc_batas_toleransi); ?>,
    zona_waktu: <?= json_encode($__lc_zona_waktu); ?>
  };

  function updateClock() {
    const dateEl = document.getElementById('liveClockDate');
    const timeEl = document.getElementById('liveClockTime');
    const wrapEl = document.getElementById('liveClock');
    if (!dateEl || !timeEl || !wrapEl) return;

    const zona = setting.zona_waktu || 'WITA';
    const tz = ZONA_TZ_MAP[zona] || 'Asia/Makassar';
    const now = new Date();

    const parts = new Intl.DateTimeFormat('id-ID', {
      timeZone: tz,
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      hourCycle: 'h23'
    }).formatToParts(now);

    const get = function(type) {
      const p = parts.find(function(item) { return item.type === type; });
      return p ? p.value : '';
    };

    const hh = get('hour').padStart(2, '0');
    const mm = get('minute').padStart(2, '0');
    const ss = get('second').padStart(2, '0');

    dateEl.textContent = get('weekday') + ', ' + get('day') + ' ' + get('month') + ' ' + get('year');
    timeEl.textContent = hh + ':' + mm + ':' + ss + ' ' + zona;

    const currentTime = hh + ':' + mm + ':' + ss;
    const batasHadir = (setting.batas_hadir || '07:20').slice(0, 5);
    const batasTol = (setting.batas_toleransi || '07:30').slice(0, 5);

    wrapEl.classList.remove('status-hadir', 'status-terlambat', 'status-alpha');
    if (currentTime <= batasHadir + ':00') {
      wrapEl.classList.add('status-hadir');
      wrapEl.title = 'Status saat ini: Hadir (s.d. ' + batasHadir + ' ' + zona + ')';
    } else if (currentTime <= batasTol + ':00') {
      wrapEl.classList.add('status-terlambat');
      wrapEl.title = 'Status saat ini: Terlambat (s.d. ' + batasTol + ' ' + zona + ')';
    } else {
      wrapEl.classList.add('status-alpha');
      wrapEl.title = 'Status saat ini: Alpha (lewat ' + batasTol + ' ' + zona + ')';
    }
  }

  window.SIAPClock = {
    update: updateClock,
    setSetting: function(next) {
      if (!next) return;
      if (next.batas_hadir) setting.batas_hadir = String(next.batas_hadir).slice(0, 5);
      if (next.batas_toleransi) setting.batas_toleransi = String(next.batas_toleransi).slice(0, 5);
      if (next.zona_waktu) setting.zona_waktu = next.zona_waktu;
      updateClock();
    }
  };

  updateClock();
  setInterval(updateClock, 1000);
})();
</script>
