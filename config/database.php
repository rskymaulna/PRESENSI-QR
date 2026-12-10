<?php
/**
 * Konfigurasi Database Absensi QR Code (PHP Native - MySQLi Prosedural)
 */

$host     = 'localhost';
$username = 'root';
$password = ''; // Sesuaikan dengan password database lokal Anda
$db_name  = 'db_absensi_qr';

// $host     = 'sql308.infinityfree.com';
// $username = 'if0_42717496';
// $password = 'AgroMarine123'; // Sesuaikan dengan password database lokal Anda
// $db_name  = 'if0_42717496_presensi_qr';

// Membuat koneksi ke database menggunakan mysqli
$conn = mysqli_connect($host, $username, $password, $db_name);

// Memeriksa status koneksi
if (!$conn) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

// Mengatur charset ke utf8mb4 untuk mendukung kompatibilitas karakter
mysqli_set_charset($conn, "utf8mb4");

// Sinkronkan timezone PHP & MySQL secara otomatis dari Pengaturan Waktu Presensi (WIB/WITA/WIT)
require_once __DIR__ . '/../includes/pengaturan_waktu.php';
$PENGATURAN_PRESENSI = apply_pengaturan_timezone($conn);

?>