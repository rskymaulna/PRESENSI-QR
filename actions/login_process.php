<?php
session_start();
require_once '../config/database.php';

$isAjax = (
    (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') ||
    (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
);

function send_login_error(string $message, bool $isAjax): void {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $message]);
    } else {
        $_SESSION['login_error'] = $message;
        header("Location: ../login.php");
    }
    exit();
}

// Ambil data POST
$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

if (empty($username) || empty($password)) {
    send_login_error('Username dan kata sandi tidak boleh kosong.', $isAjax);
}

// Siapkan query dengan Prepared Statement MySQLi Prosedural untuk keamanan
$sql = "SELECT id_user, username, password, nama_lengkap, role FROM users WHERE username = ?";
$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        // Verifikasi password hash BCRYPT dari database
        if (password_verify($password, $row['password'])) {
            $_SESSION['id_user']      = $row['id_user'];
            $_SESSION['username']     = $row['username'];
            $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
            $_SESSION['role']         = $row['role']; // admin, guru_bk, wali_kelas, orang_tua
            unset($_SESSION['login_error']);

            mysqli_stmt_close($stmt);

            $redirect = "views/" . $row['role'] . "/dashboard.php";
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'redirect' => $redirect]);
            } else {
                header("Location: ../" . $redirect);
            }
            exit();
        }
    }

    mysqli_stmt_close($stmt);
}

send_login_error('Username atau kata sandi salah. Silakan coba lagi.', $isAjax);
?>
