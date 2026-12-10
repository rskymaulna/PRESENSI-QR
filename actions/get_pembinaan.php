<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru_bk') {
    echo json_encode([]);
    exit();
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$tanggal = isset($_GET['tanggal']) ? trim($_GET['tanggal']) : '';

$sql = "SELECT p.id_pembinaan, p.nisn, p.tanggal_pembinaan, p.catatan_pembinaan, p.tindakan,
               s.nama_siswa, s.foto_siswa, k.nama_kelas
        FROM pembinaan_bk p
        JOIN siswa s ON p.nisn = s.nisn
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        WHERE 1=1";

$params = [];
$types = '';

if (!empty($search)) {
    $sql .= " AND (s.nama_siswa LIKE ? OR s.nisn LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

if (!empty($tanggal)) {
    $sql .= " AND p.tanggal_pembinaan = ?";
    $params[] = $tanggal;
    $types .= 's';
}

$sql .= " ORDER BY p.tanggal_pembinaan DESC, p.id_pembinaan DESC";
$stmt = mysqli_prepare($conn, $sql);

$list = [];

if ($stmt) {
    if (count($params) > 0) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $foto = $row['foto_siswa'] ? $row['foto_siswa'] : 'assets/img/siswa/default.png';
        $list[] = [
            'id_pembinaan' => (int) $row['id_pembinaan'],
            'nisn' => $row['nisn'],
            'nama_siswa' => $row['nama_siswa'],
            'nama_kelas' => $row['nama_kelas'] ?? '-',
            'foto_siswa' => $foto,
            'tanggal_pembinaan' => $row['tanggal_pembinaan'],
            'catatan_pembinaan' => $row['catatan_pembinaan'],
            'tindakan' => $row['tindakan']
        ];
    }
    mysqli_stmt_close($stmt);
}

echo json_encode($list);
exit();
?>
