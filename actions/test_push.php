<?php
session_start();
require_once '../config/database.php';
require_once '../includes/webpush.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi habis, silakan login kembali.']);
    exit();
}

$id_user = (int) $_SESSION['id_user'];
$result = webpush_send_to_user(
    $conn,
    $id_user,
    'Tes Notifikasi SIAP QR',
    'Notifikasi aktif! Kabar kehadiran anak akan langsung masuk ke HP Anda.',
    'views/orang_tua/dashboard.php'
);

if ($result['total'] === 0) {
    echo json_encode(['success' => false, 'message' => 'Notifikasi belum aktif. Ketuk "Aktifkan Notifikasi HP" dulu.']);
    exit();
}

if ($result['sent'] > 0) {
    echo json_encode(['success' => true, 'message' => 'Tes notifikasi berhasil dikirim ke ' . $result['sent'] . ' perangkat!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal mengirim tes notifikasi. Coba lagi nanti.']);
}
exit();
