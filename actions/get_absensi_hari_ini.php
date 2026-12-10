<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'orang_tua') {
    echo json_encode(['status' => 'alpha', 'jam_masuk' => '--:--:--', 'keterangan' => '-']);
    exit();
}

$id_user = $_SESSION['id_user'];

// 1. Cari NISN anak
$q_siswa = mysqli_query($conn, "SELECT nisn FROM siswa WHERE id_orang_tua = '$id_user' LIMIT 1");
$row_siswa = mysqli_fetch_assoc($q_siswa);

if (!$row_siswa) {
    echo json_encode(['status' => 'alpha', 'jam_masuk' => '--:--:--', 'keterangan' => '-']);
    exit();
}

$nisn = $row_siswa['nisn'];

// 2. Cari absensi hari ini
$sql = "SELECT status, jam_masuk, keterangan FROM absensi WHERE nisn = ? AND tanggal = CURDATE()";
$stmt = mysqli_prepare($conn, $sql);
$absen = ['status' => 'alpha', 'jam_masuk' => '--:--:--', 'keterangan' => 'Belum ada data absensi hari ini.'];

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $nisn);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $absen = [
            'status' => $row['status'],
            'jam_masuk' => $row['jam_masuk'],
            'keterangan' => !empty($row['keterangan']) ? $row['keterangan'] : '-'
        ];
    }
    mysqli_stmt_close($stmt);
}

echo json_encode($absen);
exit();
?>
