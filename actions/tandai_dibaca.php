<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi habis, silakan login kembali.']);
    exit();
}

$id_user = $_SESSION['id_user'];

// Coba baca input JSON
$input = json_decode(file_get_contents('php://input'), true);

// Ambil parameter dari JSON atau POST standar
$id_notifikasi = isset($input['id_notifikasi']) ? trim($input['id_notifikasi']) : (isset($_POST['id_notifikasi']) ? trim($_POST['id_notifikasi']) : '');
$semua = isset($input['semua']) ? (bool) $input['semua'] : (isset($_POST['semua']) && ($_POST['semua'] == '1' || $_POST['semua'] == 'true'));

if ($semua) {
    // Tandai semua notifikasi milik user ini sebagai telah dibaca
    $sql = "UPDATE notifikasi SET is_read = 1 WHERE id_penerima = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} elseif (!empty($id_notifikasi)) {
    // Tandai notifikasi spesifik milik user ini sebagai telah dibaca
    $sql = "UPDATE notifikasi SET is_read = 1 WHERE id_notifikasi = ? AND id_penerima = ?";
    $stmt = mysqli_prepare($conn, $sql);
    $id_notif_int = (int) $id_notifikasi;
    mysqli_stmt_bind_param($stmt, "ii", $id_notif_int, $id_user);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} else {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid.']);
    exit();
}

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Notifikasi berhasil ditandai sebagai dibaca.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui data.']);
}
exit();
?>
