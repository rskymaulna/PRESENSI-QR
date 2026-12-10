<?php
session_start();
require_once '../config/database.php';
require_once '../includes/webpush.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi habis, silakan masuk kembali.']);
    exit();
}

webpush_ensure_table($conn);

$id_user = (int) $_SESSION['id_user'];
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    echo json_encode(['success' => false, 'message' => 'Permintaan tidak dapat diproses.']);
    exit();
}

$action = isset($input['action']) ? $input['action'] : 'subscribe';

if ($action === 'unsubscribe') {
    $endpoint = isset($input['endpoint']) ? trim($input['endpoint']) : '';
    if (empty($endpoint)) {
        echo json_encode(['success' => false, 'message' => 'Data perangkat tidak ditemukan.']);
        exit();
    }
    $endpoint_hash = hash('sha256', $endpoint);
    $stmt = mysqli_prepare($conn, "DELETE FROM push_subscriptions WHERE id_user = ? AND endpoint_hash = ?");
    mysqli_stmt_bind_param($stmt, "is", $id_user, $endpoint_hash);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo json_encode([
        'success' => (bool) $ok,
        'message' => $ok ? 'Notifikasi HP dinonaktifkan.' : 'Gagal menonaktifkan notifikasi.'
    ]);
    exit();
}

// Mode subscribe
$endpoint = isset($input['endpoint']) ? trim($input['endpoint']) : '';
$p256dh   = isset($input['keys']['p256dh']) ? trim($input['keys']['p256dh']) : '';
$auth     = isset($input['keys']['auth']) ? trim($input['keys']['auth']) : '';
$ua       = isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 250) : '';

if (empty($endpoint) || empty($p256dh) || empty($auth)) {
    echo json_encode(['success' => false, 'message' => 'Data perangkat tidak lengkap. Coba aktifkan ulang.']);
    exit();
}

$endpoint_hash = hash('sha256', $endpoint);

$sql = "INSERT INTO push_subscriptions (id_user, endpoint, endpoint_hash, p256dh, auth, user_agent)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
          endpoint = VALUES(endpoint),
          p256dh = VALUES(p256dh),
          auth = VALUES(auth),
          user_agent = VALUES(user_agent)";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan. Silakan coba lagi.']);
    exit();
}

mysqli_stmt_bind_param($stmt, "isssss", $id_user, $endpoint, $endpoint_hash, $p256dh, $auth, $ua);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

echo json_encode([
    'success' => (bool) $ok,
    'message' => $ok
        ? 'Notifikasi aktif! Kabar kehadiran anak akan langsung masuk ke HP Anda.'
        : 'Gagal mengaktifkan notifikasi.'
]);
exit();
