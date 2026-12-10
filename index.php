<?php
session_start();

// Halaman Scan QR kini khusus untuk Admin melalui Dashboard Admin.
// Arahkan pengunjung root URL ke dashboard sesuai role, atau ke halaman login.
if (isset($_SESSION['role']) && !empty($_SESSION['role'])) {
    header("Location: views/" . $_SESSION['role'] . "/dashboard.php");
    exit();
}

header("Location: login.php");
exit();
?>
