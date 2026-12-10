<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru_bk') {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit();
}

$id_guru_bk = $_SESSION['id_user'];
$nisn = isset($_POST['nisn']) ? trim($_POST['nisn']) : '';
$tanggal_pembinaan = isset($_POST['tanggal_pembinaan']) ? trim($_POST['tanggal_pembinaan']) : '';
$catatan_pembinaan = isset($_POST['catatan_pembinaan']) ? trim($_POST['catatan_pembinaan']) : '';
$tindakan = isset($_POST['tindakan']) ? trim($_POST['tindakan']) : '';

if (empty($nisn) || empty($tanggal_pembinaan) || empty($catatan_pembinaan) || empty($tindakan)) {
    echo json_encode(['success' => false, 'message' => 'Semua kolom wajib diisi.']);
    exit();
}

$sql = "INSERT INTO pembinaan_bk (nisn, id_guru_bk, tanggal_pembinaan, catatan_pembinaan, tindakan) 
        VALUES (?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "sisss", $nisn, $id_guru_bk, $tanggal_pembinaan, $catatan_pembinaan, $tindakan);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} else {
    $success = false;
}

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Catatan pembinaan berhasil disimpan.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan catatan pembinaan.']);
}
exit();
?>
