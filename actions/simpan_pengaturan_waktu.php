<?php
session_start();
require_once '../config/database.php';
require_once '../includes/pengaturan_waktu.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Hanya Admin yang dapat mengubah pengaturan waktu.']);
    exit();
}

$batas_hadir     = isset($_POST['batas_hadir']) ? trim($_POST['batas_hadir']) : '';
$batas_toleransi = isset($_POST['batas_toleransi']) ? trim($_POST['batas_toleransi']) : '';
$zona_waktu      = isset($_POST['zona_waktu']) ? strtoupper(trim($_POST['zona_waktu'])) : '';

if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $batas_hadir) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $batas_toleransi)) {
    echo json_encode(['success' => false, 'message' => 'Format jam tidak sesuai (contoh: 07:00).']);
    exit();
}

if (strlen($batas_hadir) === 5) $batas_hadir .= ':00';
if (strlen($batas_toleransi) === 5) $batas_toleransi .= ':00';

if (!in_array($zona_waktu, ['WIB', 'WITA', 'WIT'], true)) {
    echo json_encode(['success' => false, 'message' => 'Zona waktu harus WIB, WITA, atau WIT.']);
    exit();
}

if ($batas_toleransi < $batas_hadir) {
    echo json_encode(['success' => false, 'message' => 'Batas toleransi tidak boleh lebih awal dari batas hadir.']);
    exit();
}

ensure_pengaturan_presensi_table($conn);

$stmt = mysqli_prepare($conn, "UPDATE pengaturan_presensi SET batas_hadir = ?, batas_toleransi = ?, zona_waktu = ? WHERE id = 1");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan. Silakan coba lagi.']);
    exit();
}

mysqli_stmt_bind_param($stmt, "sss", $batas_hadir, $batas_toleransi, $zona_waktu);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($ok) {
    $updated = get_pengaturan_presensi($conn);
    echo json_encode([
        'success' => true,
        'message' => 'Pengaturan waktu presensi berhasil disimpan (' . substr($batas_hadir, 0, 5) . ' / ' . substr($batas_toleransi, 0, 5) . ' ' . $zona_waktu . ').',
        'data'    => $updated
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan pengaturan waktu presensi.']);
}
exit();
