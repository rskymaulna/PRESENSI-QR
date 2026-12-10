<?php
session_start();
require_once '../config/database.php';
require_once '../includes/webpush.php';

header('Content-Type: application/json');

$allowed_scan_roles = ['admin', 'guru_bk', 'wali_kelas'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_scan_roles, true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit();
}
session_write_close();

$input = json_decode(file_get_contents('php://input'), true);
$id_orang_tua = isset($input['id_orang_tua']) ? (int) $input['id_orang_tua'] : 0;
$judul = isset($input['judul']) ? trim($input['judul']) : '';
$pesan = isset($input['pesan']) ? trim($input['pesan']) : '';

if ($id_orang_tua <= 0 || empty($judul) || empty($pesan)) {
    echo json_encode(['success' => false, 'message' => 'Data notifikasi tidak lengkap.']);
    exit();
}

$result = webpush_send_to_user(
    $conn,
    $id_orang_tua,
    $judul,
    $pesan,
    'views/orang_tua/dashboard.php'
);

echo json_encode([
    'success' => $result['sent'] > 0,
    'sent'    => $result['sent'],
    'total'   => $result['total'],
    'errors'  => $result['errors'],
]);
exit();
