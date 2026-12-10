<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'wali_kelas') {
    echo json_encode([
        'hadir' => 0, 'terlambat' => 0, 'alpha' => 0, 'total_siswa' => 0,
        'tren_mingguan' => [], 'distribusi' => ['hadir' => 0, 'terlambat' => 0, 'izin_sakit' => 0, 'alpha' => 0],
        'rekap_siswa' => []
    ]);
    exit();
}

$id_user = $_SESSION['id_user'];

// 1. Cari kelas yang diampu oleh Wali Kelas ini
$kelas_query = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas WHERE id_wali_kelas = '$id_user'");
$kelas_info = mysqli_fetch_assoc($kelas_query);

if (!$kelas_info) {
    echo json_encode([
        'hadir' => 0, 'terlambat' => 0, 'alpha' => 0, 'total_siswa' => 0,
        'tren_mingguan' => [], 'distribusi' => ['hadir' => 0, 'terlambat' => 0, 'izin_sakit' => 0, 'alpha' => 0],
        'rekap_siswa' => []
    ]);
    exit();
}

$id_kelas = (int)$kelas_info['id_kelas'];

// 2. Hitung statistik harian kelas
// Total siswa di kelas ini
$q_siswa = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = $id_kelas");
$total_siswa = (int)mysqli_fetch_assoc($q_siswa)['total'];

// Hadir hari ini
$q_hadir = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi a JOIN siswa s ON a.nisn = s.nisn 
                                WHERE s.id_kelas = $id_kelas AND a.tanggal = CURDATE() AND a.status = 'hadir'");
$hadir = (int)mysqli_fetch_assoc($q_hadir)['total'];

// Terlambat hari ini
$q_terl = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi a JOIN siswa s ON a.nisn = s.nisn 
                               WHERE s.id_kelas = $id_kelas AND a.tanggal = CURDATE() AND a.status = 'terlambat'");
$terlambat = (int)mysqli_fetch_assoc($q_terl)['total'];

// Izin hari ini
$q_izin = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi a JOIN siswa s ON a.nisn = s.nisn 
                               WHERE s.id_kelas = $id_kelas AND a.tanggal = CURDATE() AND a.status = 'izin'");
$izin = (int)mysqli_fetch_assoc($q_izin)['total'];

// Sakit hari ini
$q_sakit = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi a JOIN siswa s ON a.nisn = s.nisn 
                                WHERE s.id_kelas = $id_kelas AND a.tanggal = CURDATE() AND a.status = 'sakit'");
$sakit = (int)mysqli_fetch_assoc($q_sakit)['total'];

// Alpha hari ini
$alpha = max(0, $total_siswa - ($hadir + $terlambat + $izin + $sakit));

// 3. Tren Mingguan (7 Hari Kalender ke belakang)
date_default_timezone_set('Asia/Jakarta');
$tren_mingguan = [];
$day_names = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

for ($i = 6; $i >= 0; $i--) {
    $date_target = date('Y-m-d', strtotime("-$i days"));
    $day_index = (int)date('w', strtotime($date_target));
    $day_label = $day_names[$day_index];
    
    // Hitung jumlah siswa kelas yang hadir/terlambat di tanggal target
    $q_day = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi a JOIN siswa s ON a.nisn = s.nisn 
                                  WHERE s.id_kelas = $id_kelas AND a.tanggal = '$date_target' AND a.status IN ('hadir', 'terlambat')");
    $day_present = (int)mysqli_fetch_assoc($q_day)['total'];
    
    $persen = ($total_siswa > 0) ? round(($day_present / $total_siswa) * 100) : 0;
    
    $tren_mingguan[] = [
        'label' => $day_label . ' ' . date('d/m', strtotime($date_target)),
        'persen' => $persen
    ];
}

// 4. Distribusi Status Kehadiran Hari Ini (Donut Chart)
$distribusi = [
    'hadir' => $hadir,
    'terlambat' => $terlambat,
    'izin_sakit' => $izin + $sakit,
    'alpha' => $alpha
];

// Helper: Hitung jumlah hari sekolah (Senin-Jumat) dari tanggal 1 bulan ini sampai sekarang
function countSchoolDaysThisMonth() {
    $start = new DateTime(date('Y-m-01'));
    $end = new DateTime();
    $days = 0;
    $interval = new DateInterval('P1D');
    $period = new DatePeriod($start, $interval, $end->modify('+1 day'));
    foreach ($period as $date) {
        $w = $date->format('N'); // 1 (Mon) to 7 (Sun)
        if ($w < 6) { // Monday to Friday
            $days++;
        }
    }
    return $days;
}

$school_days = countSchoolDaysThisMonth();

// 5. Rekapitulasi Rinci Siswa Kelas (Bulan Berjalan)
$rekap_siswa = [];
$sql_rekap = "SELECT s.nisn, s.nama_siswa, s.foto_siswa,
                     SUM(CASE WHEN a.status = 'hadir' THEN 1 ELSE 0 END) as jml_hadir,
                     SUM(CASE WHEN a.status = 'terlambat' THEN 1 ELSE 0 END) as jml_terlambat,
                     SUM(CASE WHEN a.status = 'izin' THEN 1 ELSE 0 END) as jml_izin,
                     SUM(CASE WHEN a.status = 'sakit' THEN 1 ELSE 0 END) as jml_sakit
              FROM siswa s
              LEFT JOIN absensi a ON s.nisn = a.nisn AND MONTH(a.tanggal) = MONTH(CURRENT_DATE()) AND YEAR(a.tanggal) = YEAR(CURRENT_DATE())
              WHERE s.id_kelas = ?
              GROUP BY s.nisn, s.nama_siswa, s.foto_siswa
              ORDER BY s.nama_siswa ASC";

$stmt = mysqli_prepare($conn, $sql_rekap);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_kelas);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($res)) {
        $h = (int)$row['jml_hadir'];
        $t = (int)$row['jml_terlambat'];
        $i_status = (int)$row['jml_izin'];
        $s_status = (int)$row['jml_sakit'];
        
        // Alpha dihitung dari total school days dikurangi hari masuk & izin/sakit
        $a = max(0, $school_days - ($h + $t + $i_status + $s_status));
        
        // Persentase kehadiran = (hadir + terlambat) / (total hari aktif)
        $total_days_active = $h + $t + $i_status + $s_status + $a;
        $persen = ($total_days_active > 0) ? round((($h + $t) / $total_days_active) * 100) : 100;
        
        $foto = $row['foto_siswa'] ? $row['foto_siswa'] : 'assets/img/siswa/default.png';

        $rekap_siswa[] = [
            'nisn' => $row['nisn'],
            'nama_siswa' => $row['nama_siswa'],
            'foto_siswa' => $foto,
            'hadir' => $h,
            'terlambat' => $t,
            'izin' => $i_status,
            'sakit' => $s_status,
            'alpha' => $a,
            'persentase' => $persen
        ];
    }
    mysqli_stmt_close($stmt);
}

// 6. Kembalikan respons JSON
echo json_encode([
    'hadir' => $hadir,
    'terlambat' => $terlambat,
    'alpha' => $alpha,
    'total_siswa' => $total_siswa,
    'tren_mingguan' => $tren_mingguan,
    'distribusi' => $distribusi,
    'rekap_siswa' => $rekap_siswa
]);
exit();
?>
