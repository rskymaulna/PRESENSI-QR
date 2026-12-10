<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'orang_tua') {
    echo json_encode([
        'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'chart' => []
    ]);
    exit();
}

$id_user = $_SESSION['id_user'];

// 1. Cari NISN anak
$q_siswa = mysqli_query($conn, "SELECT nisn FROM siswa WHERE id_orang_tua = '$id_user' LIMIT 1");
$row_siswa = mysqli_fetch_assoc($q_siswa);

if (!$row_siswa) {
    echo json_encode([
        'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'chart' => []
    ]);
    exit();
}

$nisn = $row_siswa['nisn'];

// Helper: Hitung jumlah hari sekolah (Senin-Jumat) dari tanggal 1 bulan ini sampai sekarang
function getSchoolDaysSoFar() {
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

$school_days = getSchoolDaysSoFar();

// 2. Hitung statistik absensi bulanan anak
$hadir = 0;
$terlambat = 0;
$izin = 0;
$sakit = 0;

$sql = "SELECT status, COUNT(*) as total FROM absensi 
        WHERE nisn = ? AND MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE())
        GROUP BY status";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $nisn);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        if ($row['status'] === 'hadir') $hadir = (int)$row['total'];
        elseif ($row['status'] === 'terlambat') $terlambat = (int)$row['total'];
        elseif ($row['status'] === 'izin') $izin = (int)$row['total'];
        elseif ($row['status'] === 'sakit') $sakit = (int)$row['total'];
    }
    mysqli_stmt_close($stmt);
}

$alpha = max(0, $school_days - ($hadir + $terlambat + $izin + $sakit));

// 3. Ambil data tren 7 hari terakhir (mengikuti timezone config/database.php)
$chart = [];

for ($i = 6; $i >= 0; $i--) {
    $date_target = date('Y-m-d', strtotime("-$i days"));
    
    // Cari status absensi siswa di tanggal target
    $q_day = mysqli_query($conn, "SELECT status FROM absensi WHERE nisn = '$nisn' AND tanggal = '$date_target' LIMIT 1");
    $row_day = mysqli_fetch_assoc($q_day);
    
    if ($row_day) {
        $status_target = $row_day['status'];
    } else {
        // Jika tidak ada record, cek apakah akhir pekan
        $w = date('N', strtotime($date_target));
        if ($w >= 6) {
            continue; // Skip weekend agar chart lebih bersih
        } else {
            $status_target = 'alpha';
        }
    }
    
    $chart[] = [
        'tanggal' => $date_target,
        'status' => $status_target
    ];
}

echo json_encode([
    'hadir' => $hadir,
    'terlambat' => $terlambat,
    'izin' => $izin,
    'sakit' => $sakit,
    'alpha' => $alpha,
    'chart' => $chart
]);
exit();
?>
