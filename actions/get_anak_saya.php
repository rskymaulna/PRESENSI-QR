<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'orang_tua') {
    echo json_encode(['nisn' => '', 'nama_siswa' => '', 'nama_kelas' => '', 'foto_siswa' => '']);
    exit();
}

$id_user = $_SESSION['id_user'];

$sql = "SELECT s.nisn, s.nama_siswa, s.foto_siswa, k.nama_kelas
        FROM siswa s
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        WHERE s.id_orang_tua = ?
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
$child = ['nisn' => '', 'nama_siswa' => 'Belum Tertaut', 'nama_kelas' => '-', 'foto_siswa' => 'assets/img/siswa/default.png'];

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $foto = $row['foto_siswa'] ? $row['foto_siswa'] : 'assets/img/siswa/default.png';
        $child = [
            'nisn' => $row['nisn'],
            'nama_siswa' => $row['nama_siswa'],
            'nama_kelas' => $row['nama_kelas'] ?? '-',
            'foto_siswa' => $foto
        ];
    }
    mysqli_stmt_close($stmt);
}

echo json_encode($child);
exit();
?>
