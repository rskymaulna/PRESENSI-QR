<?php
/**
 * Konfigurasi VAPID Keys untuk Web Push Notifications (RFC 8292)
 * Jangan bagikan VAPID_PRIVATE_PEM ke publik.
 */
define('VAPID_SUBJECT', 'mailto:admin@smpn6baubau.sch.id');
define('VAPID_PUBLIC_KEY', 'BCki9na9u0-dG2-ag8U00FFof7DeSH4X4u9Ne--OrGAnYWhJ07ciQr1R21GyU1eDxwRaEiFNT5MMV_SsW9JuWX4');
define('VAPID_PRIVATE_PEM', '-----BEGIN EC PRIVATE KEY-----
MHcCAQEEIOg/jjJ1boledKJzqh5F66Txb4LesXMF82hl9ljZFCESoAoGCCqGSM49
AwEHoUQDQgAEKSL2dr27T50bb5qDxTTQUWh/sN5Ifhfi7017746sYCdhaEnTtyJC
vVHbUbJTV4PHBFoSIU1PkwxX9Kxb0m5Zfg==
-----END EC PRIVATE KEY-----
');
