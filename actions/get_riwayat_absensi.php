<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'orang_tua') {
    echo json_encode(['data' => []]);
    exit();
}

$id_user = $_SESSION['id_user'];
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
if ($limit < 1) $limit = 5;

// 1. Cari NISN anak
$q_siswa = mysqli_query($conn, "SELECT nisn FROM siswa WHERE id_orang_tua = '$id_user' LIMIT 1");
$row_siswa = mysqli_fetch_assoc($q_siswa);

if (!$row_siswa) {
    echo json_encode(['data' => []]);
    exit();
}

$nisn = $row_siswa['nisn'];

// 2. Ambil riwayat absensi
$list = [];
$sql = "SELECT tanggal, jam_masuk, status, keterangan FROM absensi 
        WHERE nisn = ? 
        ORDER BY tanggal DESC, jam_masuk DESC 
        LIMIT ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "si", $nisn, $limit);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $list[] = [
            'tanggal' => $row['tanggal'],
            'jam_masuk' => $row['jam_masuk'],
            'status' => $row['status'],
            'keterangan' => !empty($row['keterangan']) ? $row['keterangan'] : '-'
        ];
    }
    mysqli_stmt_close($stmt);
}

echo json_encode(['data' => $list]);
exit();
?>
