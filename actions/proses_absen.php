<?php
session_start();
require_once '../config/database.php';
require_once '../includes/pengaturan_waktu.php';

header('Content-Type: application/json');

// Hanya Admin, Guru BK, dan Wali Kelas yang diizinkan memproses pemindaian QR absensi
$allowed_scan_roles = ['admin', 'guru_bk', 'wali_kelas'];
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_scan_roles, true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Hanya Admin, Guru BK, atau Wali Kelas yang bisa memindai absensi.']);
    exit();
}
// Lepaskan lock sesi PHP agar permintaan AJAX lain (polling) tidak saling menunggu
session_write_close();

// Membaca input JSON
$input = json_decode(file_get_contents('php://input'), true);
$token = isset($input['qr_code_token']) ? trim($input['qr_code_token']) : '';

if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'Kode QR tidak terbaca.']);
    exit();
}

// 1. Cari data siswa berdasarkan token QR Code
$sql_siswa = "SELECT s.nisn, s.nama_siswa, s.id_kelas, s.foto_siswa, s.id_orang_tua, k.nama_kelas, k.id_wali_kelas 
              FROM siswa s 
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
              WHERE s.qr_code_token = ?";
$stmt_siswa = mysqli_prepare($conn, $sql_siswa);

if (!$stmt_siswa) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan. Silakan coba lagi.']);
    exit();
}

mysqli_stmt_bind_param($stmt_siswa, "s", $token);
mysqli_stmt_execute($stmt_siswa);
$result_siswa = mysqli_stmt_get_result($stmt_siswa);
$siswa = mysqli_fetch_assoc($result_siswa);
mysqli_stmt_close($stmt_siswa);

if (!$siswa) {
    echo json_encode(['success' => false, 'message' => 'Data siswa tidak ditemukan atau kode QR tidak dikenali.']);
    exit();
}

$nisn = $siswa['nisn'];
$nama_siswa = $siswa['nama_siswa'];
$id_kelas = $siswa['id_kelas'];
$nama_kelas = $siswa['nama_kelas'] ?? '-';
$id_orang_tua = $siswa['id_orang_tua'];
$id_wali_kelas = $siswa['id_wali_kelas'];
$foto_siswa = $siswa['foto_siswa'] ? $siswa['foto_siswa'] : 'assets/img/siswa/default.png';

// 2. Gunakan pengaturan waktu & zona waktu resmi dari Admin (WIB / WITA / WIT)
$pengaturan      = $PENGATURAN_PRESENSI ?? get_pengaturan_presensi($conn);
$batas_masuk     = $pengaturan['batas_hadir'];
$batas_terlambat = $pengaturan['batas_toleransi'];
$zona_waktu      = $pengaturan['zona_waktu'];
date_default_timezone_set($pengaturan['php_timezone']);

// 3. Periksa apakah sudah absen hari ini (menggunakan zona waktu pengaturan)
$tanggal_lokal = date('Y-m-d');
$sql_check = "SELECT id_absensi FROM absensi WHERE nisn = ? AND tanggal = ?";
$stmt_check = mysqli_prepare($conn, $sql_check);
mysqli_stmt_bind_param($stmt_check, "ss", $nisn, $tanggal_lokal);
mysqli_stmt_execute($stmt_check);
$result_check = mysqli_stmt_get_result($stmt_check);
$sudah_absen = mysqli_fetch_assoc($result_check);
mysqli_stmt_close($stmt_check);

if ($sudah_absen) {
    echo json_encode(['success' => false, 'message' => $nama_siswa . ' sudah absen hari ini.']);
    exit();
}

// 4. Tentukan status kehadiran berdasarkan pengaturan Admin
// <= batas_hadir     -> hadir
// <= batas_toleransi -> terlambat
// >  batas_toleransi -> alpha
$jam_sekarang = date('H:i:s');

if ($jam_sekarang <= $batas_masuk) {
    $status = 'hadir';
} elseif ($jam_sekarang <= $batas_terlambat) {
    $status = 'terlambat';
} else {
    $status = 'alpha';
}

// 4. Masukkan data ke tabel absensi
// Gunakan waktu dari PHP (sudah di-set timezone perangkat) agar konsisten
$tanggal_hari_ini = date('Y-m-d');
$jam_masuk = date('H:i:s');

$sql_insert = "INSERT INTO absensi (nisn, tanggal, jam_masuk, status, keterangan) VALUES (?, ?, ?, ?, '')";
$stmt_insert = mysqli_prepare($conn, $sql_insert);
mysqli_stmt_bind_param($stmt_insert, "ssss", $nisn, $tanggal_hari_ini, $jam_masuk, $status);
$sukses_insert = mysqli_stmt_execute($stmt_insert);
mysqli_stmt_close($stmt_insert);

if (!$sukses_insert) {
    echo json_encode(['success' => false, 'message' => 'Gagal mencatat absensi.']);
    exit();
}

// 5. Kirim notifikasi secara otomatis ke 3 aktor
// Judul & Pesan Notifikasi
$batas_toleransi_fmt = substr($batas_terlambat, 0, 5);
if ($status === 'hadir') {
    $judul_notif = 'Siswa Masuk Sekolah';
    $pesan_notif = "$nama_siswa ($nama_kelas) hadir pukul $jam_masuk $zona_waktu.";
} elseif ($status === 'terlambat') {
    $judul_notif = 'Siswa Terlambat Masuk';
    $pesan_notif = "$nama_siswa ($nama_kelas) terlambat masuk pukul $jam_masuk $zona_waktu.";
} else {
    $judul_notif = 'Siswa Terlambat (Alfa)';
    $pesan_notif = "$nama_siswa ($nama_kelas) absen pukul $jam_masuk $zona_waktu, tercatat alfa karena lewat batas $batas_toleransi_fmt $zona_waktu.";
}

// Aktor 1: Orang Tua (jika ditautkan)
if ($id_orang_tua) {
    $sql_notif_ortu = "INSERT INTO notifikasi (id_penerima, judul, pesan, is_read, created_at) VALUES (?, ?, ?, 0, NOW())";
    $stmt_ortu = mysqli_prepare($conn, $sql_notif_ortu);
    mysqli_stmt_bind_param($stmt_ortu, "iss", $id_orang_tua, $judul_notif, $pesan_notif);
    mysqli_stmt_execute($stmt_ortu);
    mysqli_stmt_close($stmt_ortu);
}

// Aktor 2: Wali Kelas (jika ditautkan)
if ($id_wali_kelas) {
    $sql_notif_wali = "INSERT INTO notifikasi (id_penerima, judul, pesan, is_read, created_at) VALUES (?, ?, ?, 0, NOW())";
    $stmt_wali = mysqli_prepare($conn, $sql_notif_wali);
    mysqli_stmt_bind_param($stmt_wali, "iss", $id_wali_kelas, $judul_notif, $pesan_notif);
    mysqli_stmt_execute($stmt_wali);
    mysqli_stmt_close($stmt_wali);
}

// Aktor 3: Guru BK (semua akun role = guru_bk)
$sql_bk = "SELECT id_user FROM users WHERE role = 'guru_bk'";
$res_bk = mysqli_query($conn, $sql_bk);
while ($bk = mysqli_fetch_assoc($res_bk)) {
    $id_bk = $bk['id_user'];
    $sql_notif_bk = "INSERT INTO notifikasi (id_penerima, judul, pesan, is_read, created_at) VALUES (?, ?, ?, 0, NOW())";
    $stmt_bk = mysqli_prepare($conn, $sql_notif_bk);
    mysqli_stmt_bind_param($stmt_bk, "iss", $id_bk, $judul_notif, $pesan_notif);
    mysqli_stmt_execute($stmt_bk);
    mysqli_stmt_close($stmt_bk);
}

// 6. Kirim respons JSON segera agar efek suara & indikator scan tidak delay
// Pengiriman Web Push dilakukan secara asinkron dari frontend ke actions/kirim_push_absensi.php
echo json_encode([
    'success' => true,
    'status' => $status,
    'nama_siswa' => $nama_siswa,
    'nisn' => $nisn,
    'jam_masuk' => $jam_masuk,
    'foto_siswa' => $foto_siswa,
    'push_data' => $id_orang_tua ? [
        'id_orang_tua' => (int) $id_orang_tua,
        'judul' => $judul_notif,
        'pesan' => $pesan_notif
    ] : null
]);
exit();
?>
