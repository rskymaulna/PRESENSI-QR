<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['data' => [], 'total' => 0, 'page' => 1, 'per_page' => 10]);
    exit();
}

// 1. Ambil query parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$id_kelas = isset($_GET['id_kelas']) ? trim($_GET['id_kelas']) : '';
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) $page = 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// 2. Buat query pencarian & filter
$where_clauses = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where_clauses[] = "(s.nama_siswa LIKE ? OR s.nisn LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

if (!empty($id_kelas)) {
    $where_clauses[] = "s.id_kelas = ?";
    $params[] = (int) $id_kelas;
    $types .= 'i';
}

$where_sql = '';
if (count($where_clauses) > 0) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
}

// 3. Hitung total records untuk pagination
$sql_count = "SELECT COUNT(*) as total FROM siswa s $where_sql";
$stmt_count = mysqli_prepare($conn, $sql_count);
if ($stmt_count) {
    if (count($params) > 0) {
        mysqli_stmt_bind_param($stmt_count, $types, ...$params);
    }
    mysqli_stmt_execute($stmt_count);
    $result_count = mysqli_stmt_get_result($stmt_count);
    $total = (int) mysqli_fetch_assoc($result_count)['total'];
    mysqli_stmt_close($stmt_count);
} else {
    $total = 0;
}

// 4. Ambil data terpaginasi
$data = [];
$sql_data = "SELECT s.nisn, s.nama_siswa, s.jenis_kelamin, s.foto_siswa, s.qr_code_token, s.id_kelas, s.id_orang_tua,
                    k.nama_kelas, u.nama_lengkap as nama_orang_tua
             FROM siswa s
             LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
             LEFT JOIN users u ON s.id_orang_tua = u.id_user
             $where_sql
             ORDER BY s.nama_siswa ASC
             LIMIT ? OFFSET ?";

$params_data = $params;
$params_data[] = $per_page;
$params_data[] = $offset;
$types_data = $types . 'ii';

$stmt_data = mysqli_prepare($conn, $sql_data);

// Pastikan direktori cache QR code ada
$qr_cache_dir = "../assets/img/qr";
if (!file_exists($qr_cache_dir)) {
    @mkdir($qr_cache_dir, 0777, true);
}

if ($stmt_data) {
    mysqli_stmt_bind_param($stmt_data, $types_data, ...$params_data);
    mysqli_stmt_execute($stmt_data);
    $result_data = mysqli_stmt_get_result($stmt_data);
    
    while ($row = mysqli_fetch_assoc($result_data)) {
        // Logika caching QR code ke base64
        $nisn = $row['nisn'];
        $qr_token = $row['qr_code_token'];
        if (empty($qr_token)) {
            $qr_token = 'SISWA-' . $nisn;
        }
        
        $qr_file_path = "$qr_cache_dir/$nisn.png";
        $qr_image_base64 = '';
        
        if (file_exists($qr_file_path)) {
            $qr_data = @file_get_contents($qr_file_path);
            if ($qr_data) {
                $qr_image_base64 = base64_encode($qr_data);
            }
        } else {
            // Generate QR code dan simpan ke file cache jika belum ada
            $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($qr_token);
            $qr_data = @file_get_contents($qr_url);
            if ($qr_data) {
                @file_put_contents($qr_file_path, $qr_data);
                $qr_image_base64 = base64_encode($qr_data);
            }
        }
        
        $foto = $row['foto_siswa'] ? $row['foto_siswa'] : 'assets/img/siswa/default.png';

        $data[] = [
            'nisn' => $row['nisn'],
            'nama_siswa' => $row['nama_siswa'],
            'nama_kelas' => $row['nama_kelas'] ?? '-',
            'jenis_kelamin' => $row['jenis_kelamin'],
            'nama_orang_tua' => $row['nama_orang_tua'],
            'foto_siswa' => $foto,
            'qr_code_token' => $qr_token,
            'id_kelas' => $row['id_kelas'],
            'id_orang_tua' => $row['id_orang_tua'],
            'qr_image_base64' => $qr_image_base64
        ];
    }
    mysqli_stmt_close($stmt_data);
}

echo json_encode([
    'data' => $data,
    'total' => $total,
    'page' => $page,
    'per_page' => $per_page
]);
exit();
?>
