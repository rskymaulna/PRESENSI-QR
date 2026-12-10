<?php
/**
 * Native PHP Web Push Helper (RFC 8291 aes128gcm + RFC 8292 VAPID ES256)
 * Tidak memerlukan Composer atau ekstensi GMP — cukup OpenSSL & cURL bawaan PHP 8.
 */

require_once __DIR__ . '/../config/vapid.php';

function webpush_b64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function webpush_b64url_decode(string $data): string {
    $pad = strlen($data) % 4;
    if ($pad > 0) {
        $data .= str_repeat('=', 4 - $pad);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

function webpush_openssl_config(): array {
    $opts = [
        'private_key_type' => OPENSSL_KEYTYPE_EC,
        'curve_name'       => 'prime256v1',
    ];
    $candidates = [
        'c:/xampp2/apache/conf/openssl.cnf',
        'c:/xampp2/php/extras/ssl/openssl.cnf',
        'c:/xampp/apache/conf/openssl.cnf',
        'c:/xampp/php/extras/ssl/openssl.cnf',
    ];
    foreach ($candidates as $path) {
        if (file_exists($path)) {
            $opts['config'] = $path;
            break;
        }
    }
    return $opts;
}

/**
 * Konversi tanda tangan ASN.1 DER ECDSA menjadi format mentah 64-byte (r || s) sesuai JWS ES256.
 */
function webpush_der_to_raw_es256(string $der): ?string {
    $pos = 0;
    $len = strlen($der);
    if ($len < 8 || ord($der[$pos++]) !== 0x30) {
        return null;
    }
    $seqLen = ord($der[$pos++]);
    if ($seqLen & 0x80) {
        $numBytes = $seqLen & 0x7F;
        $pos += $numBytes;
    }

    if (ord($der[$pos++]) !== 0x02) return null;
    $rLen = ord($der[$pos++]);
    $r = substr($der, $pos, $rLen);
    $pos += $rLen;

    if (ord($der[$pos++]) !== 0x02) return null;
    $sLen = ord($der[$pos++]);
    $s = substr($der, $pos, $sLen);

    $r = ltrim($r, "\x00");
    $s = ltrim($s, "\x00");
    $r = str_pad($r, 32, "\x00", STR_PAD_LEFT);
    $s = str_pad($s, 32, "\x00", STR_PAD_LEFT);

    return $r . $s;
}

/**
 * Buat header Authorization VAPID (RFC 8292).
 */
function webpush_create_vapid_header(string $endpoint): ?string {
    $parts = parse_url($endpoint);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
        return null;
    }
    $aud = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

    $header = webpush_b64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $claims = webpush_b64url_encode(json_encode([
        'aud' => $aud,
        'exp' => time() + 12 * 3600,
        'sub' => VAPID_SUBJECT,
    ]));

    $signingInput = $header . '.' . $claims;
    $privKey = openssl_pkey_get_private(VAPID_PRIVATE_PEM);
    if (!$privKey) {
        return null;
    }

    $derSig = '';
    if (!openssl_sign($signingInput, $derSig, $privKey, OPENSSL_ALGO_SHA256)) {
        return null;
    }

    $rawSig = webpush_der_to_raw_es256($derSig);
    if ($rawSig === null) {
        return null;
    }

    $jwt = $signingInput . '.' . webpush_b64url_encode($rawSig);
    return 'vapid t=' . $jwt . ', k=' . VAPID_PUBLIC_KEY;
}

/**
 * Enkripsi payload Web Push menggunakan RFC 8291 (aes128gcm).
 */
function webpush_encrypt_payload(string $payload, string $clientPubB64, string $clientAuthB64): ?string {
    $clientPubRaw = webpush_b64url_decode($clientPubB64);
    $clientAuth   = webpush_b64url_decode($clientAuthB64);

    if (strlen($clientPubRaw) !== 65 || ord($clientPubRaw[0]) !== 0x04 || strlen($clientAuth) !== 16) {
        return null;
    }

    // Buat pasangan kunci ephemeral P-256 server
    $localKey = openssl_pkey_new(webpush_openssl_config());
    if (!$localKey) {
        return null;
    }
    $localDetails = openssl_pkey_get_details($localKey);
    $lx = str_pad($localDetails['ec']['x'], 32, "\x00", STR_PAD_LEFT);
    $ly = str_pad($localDetails['ec']['y'], 32, "\x00", STR_PAD_LEFT);
    $serverPubRaw = "\x04" . $lx . $ly;

    // Bungkus public key klien (65 byte uncompressed) ke format PEM SubjectPublicKeyInfo P-256
    $spkiPrefix = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
    $clientPubPem = "-----BEGIN PUBLIC KEY-----\n"
        . chunk_split(base64_encode($spkiPrefix . $clientPubRaw), 64, "\n")
        . "-----END PUBLIC KEY-----\n";

    $clientKeyRes = openssl_pkey_get_public($clientPubPem);
    if (!$clientKeyRes) {
        return null;
    }

    // ECDH shared secret (32 byte)
    $sharedSecret = openssl_pkey_derive($clientKeyRes, $localKey, 32);
    if ($sharedSecret === false || strlen($sharedSecret) !== 32) {
        return null;
    }

    // RFC 8291 Section 3.3: IKM = HKDF(salt=auth_secret, ikm=ecdh_secret, info="WebPush: info\x00" || ua_public || as_public, L=32)
    $keyInfo = "WebPush: info\x00" . $clientPubRaw . $serverPubRaw;
    $ikm = hash_hkdf('sha256', $sharedSecret, 32, $keyInfo, $clientAuth);

    // Salt acak 16 byte untuk Content-Encoding aes128gcm (RFC 8188)
    $salt = random_bytes(16);
    $cek   = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

    // Delimiter akhir record 0x02 (RFC 8188)
    $plaintext = $payload . "\x02";
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($ciphertext === false) {
        return null;
    }

    // Header aes128gcm: salt (16) || rs (4, uint32 BE) || idlen (1) || keyid (65)
    $header = $salt . pack('N', 4096) . chr(strlen($serverPubRaw)) . $serverPubRaw;
    return $header . $ciphertext . $tag;
}

/**
 * Kirim satu Web Push ke endpoint subscription tertentu.
 * Mengembalikan array ['success' => bool, 'status' => int, 'expired' => bool, 'error' => string]
 */
function webpush_send_single(array $sub, string $title, string $body, string $url = 'views/orang_tua/dashboard.php'): array {
    if (!function_exists('curl_init')) {
        return ['success' => false, 'status' => 0, 'expired' => false, 'error' => 'cURL tidak tersedia'];
    }

    $payloadJson = json_encode([
        'title' => $title,
        'body'  => $body,
        'url'   => $url,
        'tag'   => 'siapqr-absensi-' . time(),
    ], JSON_UNESCAPED_UNICODE);

    $encrypted = webpush_encrypt_payload($payloadJson, $sub['p256dh'], $sub['auth']);
    if ($encrypted === null) {
        return ['success' => false, 'status' => 0, 'expired' => false, 'error' => 'Gagal mengenkripsi payload push'];
    }

    $vapidAuth = webpush_create_vapid_header($sub['endpoint']);
    if ($vapidAuth === null) {
        return ['success' => false, 'status' => 0, 'expired' => false, 'error' => 'Gagal membuat header VAPID'];
    }

    $ch = curl_init($sub['endpoint']);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $encrypted,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER     => [
            'Authorization: ' . $vapidAuth,
            'Content-Encoding: aes128gcm',
            'Content-Type: application/octet-stream',
            'TTL: 86400',
            'Urgency: high',
            'Content-Length: ' . strlen($encrypted),
        ],
    ]);

    // Pada lingkungan lokal Windows/XAMPP yang mungkin belum memiliki CA bundle di php.ini
    $caBundle = 'c:/xampp2/apache/bin/curl-ca-bundle.crt';
    if (file_exists($caBundle)) {
        curl_setopt($ch, CURLOPT_CAINFO, $caBundle);
    }

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    $expired = ($httpCode === 404 || $httpCode === 410);
    $ok = ($httpCode >= 200 && $httpCode < 300);

    return [
        'success' => $ok,
        'status'  => $httpCode,
        'expired' => $expired,
        'error'   => $ok ? '' : ($curlErr ?: "HTTP $httpCode: " . substr((string)$response, 0, 120)),
    ];
}

/**
 * Pastikan tabel push_subscriptions selalu ada (otomatis dibuat jika belum di-import di hosting).
 */
function webpush_ensure_table($conn): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;
    $sql = "CREATE TABLE IF NOT EXISTS `push_subscriptions` (
      `id_subscription` int(11) NOT NULL AUTO_INCREMENT,
      `id_user` int(11) NOT NULL,
      `endpoint` text NOT NULL,
      `endpoint_hash` char(64) NOT NULL,
      `p256dh` varchar(255) NOT NULL,
      `auth` varchar(255) NOT NULL,
      `user_agent` varchar(255) DEFAULT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id_subscription`),
      UNIQUE KEY `uniq_user_endpoint` (`id_user`, `endpoint_hash`),
      KEY `id_user` (`id_user`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    @mysqli_query($conn, $sql);
}

/**
 * Kirim Web Push ke seluruh perangkat terdaftar milik user tertentu.
 */
function webpush_send_to_user($conn, int $id_user, string $title, string $body, string $url = 'views/orang_tua/dashboard.php'): array {
    webpush_ensure_table($conn);
    $sent = 0;
    $failed = 0;
    $errors = [];

    $stmt = @mysqli_prepare($conn, "SELECT id_subscription, endpoint, p256dh, auth FROM push_subscriptions WHERE id_user = ?");
    if (!$stmt) {
        return ['sent' => 0, 'failed' => 0, 'total' => 0, 'errors' => ['Tabel push_subscriptions belum tersedia']];
    }

    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $subs = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $subs[] = $row;
    }
    mysqli_stmt_close($stmt);

    foreach ($subs as $sub) {
        $result = webpush_send_single($sub, $title, $body, $url);
        if ($result['success']) {
            $sent++;
        } else {
            $failed++;
            $errors[] = $result['error'];
            // Hapus subscription yang sudah kedaluwarsa/dicabut browser (404 / 410)
            if ($result['expired']) {
                $del = mysqli_prepare($conn, "DELETE FROM push_subscriptions WHERE id_subscription = ?");
                if ($del) {
                    $subId = (int) $sub['id_subscription'];
                    mysqli_stmt_bind_param($del, "i", $subId);
                    mysqli_stmt_execute($del);
                    mysqli_stmt_close($del);
                }
            }
        }
    }

    return [
        'sent'   => $sent,
        'failed' => $failed,
        'total'  => count($subs),
        'errors' => $errors,
    ];
}
