<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$nisn = isset($input['nisn']) ? trim($input['nisn']) : '';

if (empty($nisn)) {
    echo json_encode(['success' => false, 'message' => 'NISN tidak boleh kosong.']);
    exit();
}

// 1. Ambil info foto siswa sebelum dihapus
$stmt_get = mysqli_prepare($conn, "SELECT foto_siswa FROM siswa WHERE nisn = ?");
if ($stmt_get) {
    mysqli_stmt_bind_param($stmt_get, "s", $nisn);
    mysqli_stmt_execute($stmt_get);
    $res = mysqli_stmt_get_result($stmt_get);
    if ($row = mysqli_fetch_assoc($res)) {
        $foto_path = $row['foto_siswa'];
        // Hapus file foto jika bukan default
        if (!empty($foto_path) && file_exists('../' . $foto_path) && strpos($foto_path, 'default.png') === false) {
            @unlink('../' . $foto_path);
        }
    }
    mysqli_stmt_close($stmt_get);
}

// Hapus cache QR Code
@unlink("../assets/img/qr/$nisn.png");

// 2. Hapus data absensi terkait terlebih dahulu (Opsional: jika ON DELETE CASCADE tidak aktif)
$stmt_absensi = mysqli_prepare($conn, "DELETE FROM absensi WHERE nisn = ?");
if ($stmt_absensi) {
    mysqli_stmt_bind_param($stmt_absensi, "s", $nisn);
    mysqli_stmt_execute($stmt_absensi);
    mysqli_stmt_close($stmt_absensi);
}

// Hapus data pembinaan terkait
$stmt_pembinaan = mysqli_prepare($conn, "DELETE FROM pembinaan_bk WHERE nisn = ?");
if ($stmt_pembinaan) {
    mysqli_stmt_bind_param($stmt_pembinaan, "s", $nisn);
    mysqli_stmt_execute($stmt_pembinaan);
    mysqli_stmt_close($stmt_pembinaan);
}

// 3. Hapus data siswa dari tabel siswa
$stmt_del = mysqli_prepare($conn, "DELETE FROM siswa WHERE nisn = ?");
if ($stmt_del) {
    mysqli_stmt_bind_param($stmt_del, "s", $nisn);
    $success = mysqli_stmt_execute($stmt_del);
    mysqli_stmt_close($stmt_del);
}

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Siswa berhasil dihapus.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus data siswa.']);
}
exit();
?>
