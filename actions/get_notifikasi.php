<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['unread_count' => 0, 'list' => [], 'data' => []]);
    exit();
}

$id_user = $_SESSION['id_user'];

// 1. Hitung jumlah notifikasi yang belum dibaca
$sql_count = "SELECT COUNT(*) as unread_count FROM notifikasi WHERE id_penerima = ? AND is_read = 0";
$stmt_count = mysqli_prepare($conn, $sql_count);
mysqli_stmt_bind_param($stmt_count, "i", $id_user);
mysqli_stmt_execute($stmt_count);
$result_count = mysqli_stmt_get_result($stmt_count);
$unread_count = (int) mysqli_fetch_assoc($result_count)['unread_count'];
mysqli_stmt_close($stmt_count);

// 2. Ambil daftar notifikasi terbaru (maksimal 50)
$list = [];
$sql_list = "SELECT id_notifikasi, judul, pesan, is_read, created_at FROM notifikasi WHERE id_penerima = ? ORDER BY created_at DESC LIMIT 50";
$stmt_list = mysqli_prepare($conn, $sql_list);
mysqli_stmt_bind_param($stmt_list, "i", $id_user);
mysqli_stmt_execute($stmt_list);
$result_list = mysqli_stmt_get_result($stmt_list);

while ($row = mysqli_fetch_assoc($result_list)) {
    $list[] = [
        'id_notifikasi' => (int) $row['id_notifikasi'],
        'judul' => $row['judul'],
        'pesan' => $row['pesan'],
        'is_read' => (int) $row['is_read'],
        'created_at' => $row['created_at']
    ];
}
mysqli_stmt_close($stmt_list);

// Kembalikan respons JSON dengan kunci 'list' dan 'data' agar kompatibel dengan seluruh frontend
echo json_encode([
    'unread_count' => $unread_count,
    'list' => $list,
    'data' => $list
]);
exit();
?>
