<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru_bk') {
    echo json_encode([]);
    exit();
}

$list = [];

$sql = "SELECT s.nisn, s.nama_siswa, s.foto_siswa, k.nama_kelas,
               COUNT(a.id_absensi) as jumlah_pelanggaran
        FROM siswa s
        JOIN absensi a ON s.nisn = a.nisn
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        WHERE a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
          AND a.status IN ('terlambat', 'alpha')
        GROUP BY s.nisn, s.nama_siswa, s.foto_siswa, k.nama_kelas
        ORDER BY jumlah_pelanggaran DESC
        LIMIT 10";

$result = mysqli_query($conn, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $foto = $row['foto_siswa'] ? $row['foto_siswa'] : 'assets/img/siswa/default.png';
        $list[] = [
            'nisn' => $row['nisn'],
            'nama_siswa' => $row['nama_siswa'],
            'nama_kelas' => $row['nama_kelas'] ?? '-',
            'foto_siswa' => $foto,
            'jumlah_pelanggaran' => (int) $row['jumlah_pelanggaran']
        ];
    }
}

echo json_encode($list);
exit();
?>
