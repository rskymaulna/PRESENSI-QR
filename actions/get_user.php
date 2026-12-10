<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode([]);
    exit();
}

$role = isset($_GET['role']) ? trim($_GET['role']) : '';
$list = [];

if (!empty($role)) {
    $stmt = mysqli_prepare($conn, "SELECT id_user, nama_lengkap FROM users WHERE role = ? ORDER BY nama_lengkap ASC");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $role);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $list[] = [
                'id_user' => (int) $row['id_user'],
                'nama_lengkap' => $row['nama_lengkap']
            ];
        }
        mysqli_stmt_close($stmt);
    }
}

echo json_encode($list);
exit();
?>
