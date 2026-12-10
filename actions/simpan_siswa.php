<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit();
}

$nisn_lama = isset($_POST['nisn_lama']) ? trim($_POST['nisn_lama']) : '';
$nisn = isset($_POST['nisn']) ? trim($_POST['nisn']) : '';
$nama_siswa = isset($_POST['nama_siswa']) ? trim($_POST['nama_siswa']) : '';
$id_kelas = isset($_POST['id_kelas']) && $_POST['id_kelas'] !== '' ? (int) $_POST['id_kelas'] : NULL;
$jenis_kelamin = isset($_POST['jenis_kelamin']) ? trim($_POST['jenis_kelamin']) : 'L';
$id_orang_tua = isset($_POST['id_orang_tua']) && $_POST['id_orang_tua'] !== '' ? (int) $_POST['id_orang_tua'] : NULL;

if (empty($nisn) || empty($nama_siswa)) {
    echo json_encode(['success' => false, 'message' => 'NISN dan nama lengkap wajib diisi.']);
    exit();
}

// 1. Validasi Keunikan NISN (Prepared Statement)
if (empty($nisn_lama) || $nisn !== $nisn_lama) {
    $stmt_cek = mysqli_prepare($conn, "SELECT nisn FROM siswa WHERE nisn = ?");
    mysqli_stmt_bind_param($stmt_cek, "s", $nisn);
    mysqli_stmt_execute($stmt_cek);
    $res_cek = mysqli_stmt_get_result($stmt_cek);
    $exists = mysqli_num_rows($res_cek) > 0;
    mysqli_stmt_close($stmt_cek);

    if ($exists) {
        $msg = empty($nisn_lama) ? 'NISN sudah terdaftar.' : 'NISN baru sudah terdaftar untuk siswa lain.';
        echo json_encode(['success' => false, 'message' => $msg]);
        exit();
    }
}

// 2. Proses Unggah Foto Siswa
$foto_path = '';
$old_id_orang_tua = NULL;

// Ambil foto & id_orang_tua lama terlebih dahulu jika dalam mode ubah
if (!empty($nisn_lama)) {
    $stmt_old = mysqli_prepare($conn, "SELECT foto_siswa, id_orang_tua FROM siswa WHERE nisn = ?");
    mysqli_stmt_bind_param($stmt_old, "s", $nisn_lama);
    mysqli_stmt_execute($stmt_old);
    $res_old = mysqli_stmt_get_result($stmt_old);
    $old_student = mysqli_fetch_assoc($res_old);
    mysqli_stmt_close($stmt_old);

    if ($old_student) {
        $foto_path = $old_student['foto_siswa'];
        $old_id_orang_tua = $old_student['id_orang_tua'] ? (int) $old_student['id_orang_tua'] : NULL;
    }
}

if (isset($_FILES['foto_siswa']) && $_FILES['foto_siswa']['error'] === UPLOAD_ERR_OK) {
    $file_tmp = $_FILES['foto_siswa']['tmp_name'];
    $file_name = $_FILES['foto_siswa']['name'];
    $file_size = $_FILES['foto_siswa']['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Validasi ekstensi dan ukuran
    $allowed_extensions = ['jpg', 'jpeg', 'png'];
    if (!in_array($file_ext, $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Foto harus berformat JPG atau PNG.']);
        exit();
    }

    if ($file_size > 2 * 1024 * 1024) { // Maks 2MB
        echo json_encode(['success' => false, 'message' => 'Ukuran foto maksimal 2MB.']);
        exit();
    }

    // Buat nama file unik berdasarkan NISN
    $upload_dir = '../assets/img/siswa';
    if (!file_exists($upload_dir)) {
        @mkdir($upload_dir, 0777, true);
    }

    // Hapus foto lama jika ada
    if (!empty($foto_path) && file_exists('../' . $foto_path) && strpos($foto_path, 'default.png') === false) {
        @unlink('../' . $foto_path);
    }

    $new_file_name = $nisn . '_' . time() . '.' . $file_ext;
    $dest_path = "$upload_dir/$new_file_name";

    if (move_uploaded_file($file_tmp, $dest_path)) {
        $foto_path = "assets/img/siswa/$new_file_name";
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal mengunggah foto. Coba lagi.']);
        exit();
    }
}

// 3. Pembuatan / Penautan Akun Orang Tua Otomatis (Username & Password = NISN)
$ortu_auto_created = false;

// Pada mode ubah, pertahankan id_orang_tua lama jika sudah ada
if (!empty($nisn_lama) && $id_orang_tua === NULL && $old_id_orang_tua !== NULL) {
    $id_orang_tua = $old_id_orang_tua;
}

if ($id_orang_tua === NULL) {
    // Periksa apakah sudah ada user dengan username = NISN
    $stmt_u = mysqli_prepare($conn, "SELECT id_user, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt_u, "s", $nisn);
    mysqli_stmt_execute($stmt_u);
    $res_u = mysqli_stmt_get_result($stmt_u);
    $existing_user = mysqli_fetch_assoc($res_u);
    mysqli_stmt_close($stmt_u);

    if ($existing_user) {
        if ($existing_user['role'] === 'orang_tua') {
            $id_orang_tua = (int) $existing_user['id_user'];
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Username ' . $nisn . ' sudah dipakai akun lain. Pilih akun orang tua yang tersedia.'
            ]);
            exit();
        }
    } else {
        // Buat akun orang tua baru secara otomatis dengan username = NISN dan password = NISN
        $ortu_nama = 'Orang Tua ' . $nama_siswa;
        $ortu_pass_hash = password_hash($nisn, PASSWORD_DEFAULT);
        $stmt_new_ortu = mysqli_prepare($conn, "INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, 'orang_tua')");
        if ($stmt_new_ortu) {
            mysqli_stmt_bind_param($stmt_new_ortu, "sss", $nisn, $ortu_pass_hash, $ortu_nama);
            if (mysqli_stmt_execute($stmt_new_ortu)) {
                $id_orang_tua = (int) mysqli_insert_id($conn);
                $ortu_auto_created = true;
            }
            mysqli_stmt_close($stmt_new_ortu);
        }

        if ($id_orang_tua === NULL) {
            echo json_encode(['success' => false, 'message' => 'Gagal membuat akun orang tua otomatis.']);
            exit();
        }
    }
} elseif (!empty($nisn_lama) && $nisn !== $nisn_lama && $id_orang_tua === $old_id_orang_tua) {
    // Jika NISN siswa berubah dan akun orang tua sebelumnya dibuat otomatis (username == nisn_lama), sinkronkan username & password
    $stmt_sync = mysqli_prepare($conn, "SELECT id_user FROM users WHERE id_user = ? AND username = ? AND role = 'orang_tua'");
    mysqli_stmt_bind_param($stmt_sync, "is", $id_orang_tua, $nisn_lama);
    mysqli_stmt_execute($stmt_sync);
    $res_sync = mysqli_stmt_get_result($stmt_sync);
    $is_auto_ortu = mysqli_num_rows($res_sync) > 0;
    mysqli_stmt_close($stmt_sync);

    if ($is_auto_ortu) {
        $new_pass_hash = password_hash($nisn, PASSWORD_DEFAULT);
        $stmt_upd_ortu = mysqli_prepare($conn, "UPDATE users SET username = ?, password = ? WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt_upd_ortu, "ssi", $nisn, $new_pass_hash, $id_orang_tua);
        @mysqli_stmt_execute($stmt_upd_ortu);
        mysqli_stmt_close($stmt_upd_ortu);
    }
}

// 4. Generate token QR Code
$qr_code_token = 'SISWA-' . $nisn;

// Hapus cache QR code lama jika ganti NISN
if (!empty($nisn_lama) && $nisn !== $nisn_lama) {
    @unlink("../assets/img/qr/$nisn_lama.png");
}
// Hapus juga cache file saat ini untuk memicu regenerasi QR di get_siswa.php
@unlink("../assets/img/qr/$nisn.png");

// 5. Lakukan penyimpanan (INSERT atau UPDATE)
$success = false;
if (empty($nisn_lama)) {
    // Mode Tambah
    $foto_val = !empty($foto_path) ? $foto_path : 'assets/img/siswa/default.png';
    $sql = "INSERT INTO siswa (nisn, nama_siswa, id_kelas, jenis_kelamin, foto_siswa, qr_code_token, id_orang_tua) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssisssi", $nisn, $nama_siswa, $id_kelas, $jenis_kelamin, $foto_val, $qr_code_token, $id_orang_tua);
        $success = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
} else {
    // Mode Ubah
    $sql = "UPDATE siswa SET nisn = ?, nama_siswa = ?, id_kelas = ?, jenis_kelamin = ?, foto_siswa = ?, qr_code_token = ?, id_orang_tua = ? WHERE nisn = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssisssis", $nisn, $nama_siswa, $id_kelas, $jenis_kelamin, $foto_path, $qr_code_token, $id_orang_tua, $nisn_lama);
        $success = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

if ($success) {
    $msg = $ortu_auto_created
        ? "Data siswa tersimpan. Akun orang tua dibuat (Username & Sandi: $nisn)."
        : 'Data siswa berhasil disimpan.';
    echo json_encode([
        'success' => true,
        'message' => $msg,
        'orang_tua_created' => $ortu_auto_created,
        'orang_tua_username' => $ortu_auto_created ? $nisn : null
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data siswa.']);
}
exit();
?>
