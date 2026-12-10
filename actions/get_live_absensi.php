<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Mengambil parameter filter pencarian dan status (jika dikirim oleh Guru BK)
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$filter_search = isset($_GET['search']) ? trim($_GET['search']) : '';

// 1. Hitung total siswa terdaftar
$query_total_siswa = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa");
$row_total_siswa = mysqli_fetch_assoc($query_total_siswa);
$total_siswa = (int) $row_total_siswa['total'];

// 2. Hitung statistik kehadiran hari ini
// Status: hadir
$query_hadir = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi WHERE tanggal = CURDATE() AND status = 'hadir'");
$hadir = (int) mysqli_fetch_assoc($query_hadir)['total'];

// Status: terlambat
$query_terlambat = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi WHERE tanggal = CURDATE() AND status = 'terlambat'");
$terlambat = (int) mysqli_fetch_assoc($query_terlambat)['total'];

// Status: izin
$query_izin = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi WHERE tanggal = CURDATE() AND status = 'izin'");
$izin = (int) mysqli_fetch_assoc($query_izin)['total'];

// Status: sakit
$query_sakit = mysqli_query($conn, "SELECT COUNT(*) as total FROM absensi WHERE tanggal = CURDATE() AND status = 'sakit'");
$sakit = (int) mysqli_fetch_assoc($query_sakit)['total'];

// Status: alpha (dihitung on-the-fly)
$alpha = max(0, $total_siswa - ($hadir + $terlambat + $izin + $sakit));

// Total scan hari ini (hadir + terlambat)
$total_scan = $hadir + $terlambat;

// 3. Ambil data riwayat absensi hari ini (dengan filter jika ada)
$riwayat = [];

if ($filter_status === 'alpha') {
    // Jika filter status adalah alpha, cari siswa yang tidak memiliki record absensi hari ini
    $sql_riwayat = "SELECT s.nisn, s.nama_siswa, s.foto_siswa, k.nama_kelas, '--:--:--' as jam_masuk, 'alpha' as status
                    FROM siswa s
                    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
                    WHERE s.nisn NOT IN (SELECT nisn FROM absensi WHERE tanggal = CURDATE())";
    if (!empty($filter_search)) {
        $sql_riwayat .= " AND (s.nama_siswa LIKE ? OR s.nisn LIKE ?)";
        $stmt = mysqli_prepare($conn, $sql_riwayat);
        $search_param = "%$filter_search%";
        mysqli_stmt_bind_param($stmt, "ss", $search_param, $search_param);
    } else {
        $stmt = mysqli_prepare($conn, $sql_riwayat);
    }
} else {
    // Cari siswa yang memiliki record absensi hari ini
    $sql_riwayat = "SELECT s.nisn, s.nama_siswa, s.foto_siswa, k.nama_kelas, a.jam_masuk, a.status
                    FROM absensi a
                    JOIN siswa s ON a.nisn = s.nisn
                    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
                    WHERE a.tanggal = CURDATE()";
    
    if (!empty($filter_status)) {
        $sql_riwayat .= " AND a.status = ?";
    }
    
    if (!empty($filter_search)) {
        $sql_riwayat .= " AND (s.nama_siswa LIKE ? OR s.nisn LIKE ?)";
    }
    
    $sql_riwayat .= " ORDER BY a.jam_masuk DESC";
    $stmt = mysqli_prepare($conn, $sql_riwayat);
    
    if (!empty($filter_status) && !empty($filter_search)) {
        $search_param = "%$filter_search%";
        mysqli_stmt_bind_param($stmt, "sss", $filter_status, $search_param, $search_param);
    } elseif (!empty($filter_status)) {
        mysqli_stmt_bind_param($stmt, "s", $filter_status);
    } elseif (!empty($filter_search)) {
        $search_param = "%$filter_search%";
        mysqli_stmt_bind_param($stmt, "ss", $search_param, $search_param);
    }
}

if ($stmt) {
    mysqli_stmt_execute($stmt);
    $result_riwayat = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result_riwayat)) {
        // Sesuaikan path foto siswa agar konsisten di setiap views
        $foto = $row['foto_siswa'] ? $row['foto_siswa'] : '';
        
        $riwayat[] = [
            'nisn' => $row['nisn'],
            'nama_siswa' => $row['nama_siswa'],
            'nama_kelas' => $row['nama_kelas'] ?? '-',
            'jam_masuk' => $row['jam_masuk'],
            'status' => $row['status'],
            'foto_siswa' => $foto
        ];
    }
    mysqli_stmt_close($stmt);
}

// 4. Gabungkan semua data ke dalam JSON response
echo json_encode([
    'hadir' => $hadir,
    'terlambat' => $terlambat,
    'alpha' => $alpha,
    'izin' => $izin,
    'sakit' => $sakit,
    'total' => $total_scan,
    'total_siswa' => $total_siswa,
    'riwayat' => $riwayat
]);
exit();
?>
