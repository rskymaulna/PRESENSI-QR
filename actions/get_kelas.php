<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode([]);
    exit();
}

$list = [];
$result = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = [
            'id_kelas' => (int) $row['id_kelas'],
            'nama_kelas' => $row['nama_kelas']
        ];
    }
}

echo json_encode($list);
exit();
?>
