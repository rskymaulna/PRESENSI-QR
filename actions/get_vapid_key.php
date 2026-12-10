<?php
session_start();
require_once '../config/vapid.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id_user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Silakan masuk terlebih dahulu.']);
    exit();
}

echo json_encode([
    'success'   => true,
    'publicKey' => VAPID_PUBLIC_KEY
]);
exit();
