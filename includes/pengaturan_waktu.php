<?php
/**
 * Helper Pengaturan Waktu Presensi (Batas Hadir, Batas Toleransi, dan Zona Waktu WIB/WITA/WIT)
 */

function get_timezone_meta(string $zona): array {
    $map = [
        'WIB'  => ['php' => 'Asia/Jakarta',  'offset' => '+07:00', 'label' => 'WIB (UTC+7)'],
        'WITA' => ['php' => 'Asia/Makassar', 'offset' => '+08:00', 'label' => 'WITA (UTC+8)'],
        'WIT'  => ['php' => 'Asia/Jayapura', 'offset' => '+09:00', 'label' => 'WIT (UTC+9)'],
    ];
    return $map[$zona] ?? $map['WITA'];
}

function ensure_pengaturan_presensi_table($conn): void {
    static $ensured = false;
    if ($ensured) return;
    $ensured = true;

    $sql = "CREATE TABLE IF NOT EXISTS `pengaturan_presensi` (
      `id` int(11) NOT NULL DEFAULT 1,
      `batas_hadir` time NOT NULL DEFAULT '07:20:00',
      `batas_toleransi` time NOT NULL DEFAULT '07:30:00',
      `zona_waktu` enum('WIB','WITA','WIT') NOT NULL DEFAULT 'WITA',
      `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    @mysqli_query($conn, $sql);

    @mysqli_query($conn, "INSERT IGNORE INTO `pengaturan_presensi` (`id`, `batas_hadir`, `batas_toleransi`, `zona_waktu`) VALUES (1, '07:20:00', '07:30:00', 'WITA')");
}

function get_pengaturan_presensi($conn): array {
    ensure_pengaturan_presensi_table($conn);

    $default = [
        'batas_hadir'     => '07:20:00',
        'batas_toleransi' => '07:30:00',
        'zona_waktu'      => 'WITA',
    ];

    $res = @mysqli_query($conn, "SELECT batas_hadir, batas_toleransi, zona_waktu FROM pengaturan_presensi WHERE id = 1 LIMIT 1");
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        $default['batas_hadir']     = $row['batas_hadir'] ?: '07:20:00';
        $default['batas_toleransi'] = $row['batas_toleransi'] ?: '07:30:00';
        $default['zona_waktu']      = in_array($row['zona_waktu'], ['WIB', 'WITA', 'WIT'], true) ? $row['zona_waktu'] : 'WITA';
    }

    $meta = get_timezone_meta($default['zona_waktu']);
    $default['php_timezone'] = $meta['php'];
    $default['mysql_offset'] = $meta['offset'];
    $default['zona_label']   = $meta['label'];

    return $default;
}

function apply_pengaturan_timezone($conn, ?array $settings = null): array {
    if ($settings === null) {
        $settings = get_pengaturan_presensi($conn);
    }
    date_default_timezone_set($settings['php_timezone']);
    @mysqli_query($conn, "SET time_zone = '" . $settings['mysql_offset'] . "'");
    return $settings;
}
