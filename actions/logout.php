<?php
session_start();

// Hapus semua data di dalam variabel global $_SESSION
$_SESSION = array();

// Hancurkan cookie sesi jika ada
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan sesi secara total
session_destroy();

// Alihkan kembali ke halaman login dengan pesan sukses logout
header("Location: ../login.php?logout=success");
exit();

?>