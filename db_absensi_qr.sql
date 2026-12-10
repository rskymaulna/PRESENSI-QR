-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 05, 2026 at 07:08 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_absensi_qr`
--

-- --------------------------------------------------------

--
-- Table structure for table `absensi`
--

CREATE TABLE `absensi` (
  `id_absensi` int(11) NOT NULL,
  `nisn` varchar(10) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time NOT NULL,
  `status` enum('hadir','terlambat','izin','sakit','alpha') NOT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `absensi`
--

INSERT INTO `absensi` (`id_absensi`, `nisn`, `tanggal`, `jam_masuk`, `status`, `keterangan`) VALUES
(1, '16323076', '2026-07-12', '08:37:19', 'hadir', '');

-- --------------------------------------------------------

--
-- Table structure for table `kelas`
--

CREATE TABLE `kelas` (
  `id_kelas` int(11) NOT NULL,
  `nama_kelas` varchar(20) NOT NULL,
  `id_wali_kelas` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kelas`
--

INSERT INTO `kelas` (`id_kelas`, `nama_kelas`, `id_wali_kelas`) VALUES
(1, '7-A', 3);

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int(11) NOT NULL,
  `id_penerima` int(11) NOT NULL,
  `judul` varchar(100) NOT NULL,
  `pesan` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0 COMMENT '0 = belum dibaca, 1 = sudah dibaca',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `id_penerima`, `judul`, `pesan`, `is_read`, `created_at`) VALUES
(1, 4, 'Siswa Masuk Sekolah', 'Siswa atas nama Rizal AHmad (NISN: 16323076) kelas 7-A telah masuk sekolah pada pukul 06:37:19 dengan status HADIR.', 0, '2026-07-11 23:37:19'),
(2, 3, 'Siswa Masuk Sekolah', 'Siswa atas nama Rizal AHmad (NISN: 16323076) kelas 7-A telah masuk sekolah pada pukul 06:37:19 dengan status HADIR.', 0, '2026-07-11 23:37:19'),
(3, 2, 'Siswa Masuk Sekolah', 'Siswa atas nama Rizal AHmad (NISN: 16323076) kelas 7-A telah masuk sekolah pada pukul 06:37:19 dengan status HADIR.', 0, '2026-07-11 23:37:19'),
(4, 4, 'Siswa Terlambat Masuk', 'Siswa atas nama Jeremy Charlie Yahya Meho (NISN: 28387832) kelas 7-A telah masuk sekolah pada pukul 08:33:54 dengan status TERLAMBAT.', 0, '2026-07-12 01:33:54'),
(5, 3, 'Siswa Terlambat Masuk', 'Siswa atas nama Jeremy Charlie Yahya Meho (NISN: 28387832) kelas 7-A telah masuk sekolah pada pukul 08:33:54 dengan status TERLAMBAT.', 0, '2026-07-12 01:33:54'),
(6, 2, 'Siswa Terlambat Masuk', 'Siswa atas nama Jeremy Charlie Yahya Meho (NISN: 28387832) kelas 7-A telah masuk sekolah pada pukul 08:33:54 dengan status TERLAMBAT.', 0, '2026-07-12 01:33:54');

-- --------------------------------------------------------

--
-- Table structure for table `pembinaan_bk`
--

CREATE TABLE `pembinaan_bk` (
  `id_pembinaan` int(11) NOT NULL,
  `nisn` varchar(10) NOT NULL,
  `id_guru_bk` int(11) NOT NULL,
  `tanggal_pembinaan` date NOT NULL,
  `catatan_pembinaan` text NOT NULL,
  `tindakan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--

CREATE TABLE `siswa` (
  `nisn` varchar(10) NOT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL,
  `foto_siswa` varchar(255) DEFAULT NULL,
  `qr_code_token` varchar(100) NOT NULL,
  `id_orang_tua` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `siswa`
--

INSERT INTO `siswa` (`nisn`, `nama_siswa`, `id_kelas`, `jenis_kelamin`, `foto_siswa`, `qr_code_token`, `id_orang_tua`) VALUES
('16323076', 'Rizal AHmad', 1, 'L', 'assets/img/siswa/16323076_1783812638.jpg', 'SISWA-16323076', 4);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','guru_bk','wali_kelas','orang_tua') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`, `nama_lengkap`, `role`, `created_at`) VALUES
(1, 'admin01', '$2y$10$MtmRFQuh2toFEJNp9pX7DeQj9Nxk5STyIBxoqpeQlRCSUbBZKUH9C', 'M. Fadli (Admin Sistem)', 'admin', '2026-07-11 13:16:34'),
(2, 'gurubk01', '$2y$10$MtmRFQuh2toFEJNp9pX7DeQj9Nxk5STyIBxoqpeQlRCSUbBZKUH9C', 'Siti Aminah, S.Pd (Guru BK)', 'guru_bk', '2026-07-11 13:16:34'),
(3, 'walikelas7a', '$2y$10$MtmRFQuh2toFEJNp9pX7DeQj9Nxk5STyIBxoqpeQlRCSUbBZKUH9C', 'Budi Santoso, M.Pd', 'wali_kelas', '2026-07-11 13:16:34'),
(4, 'ortu_siswa', '$2y$10$MtmRFQuh2toFEJNp9pX7DeQj9Nxk5STyIBxoqpeQlRCSUbBZKUH9C', 'Hendra Wijaya (Orang Tua)', 'orang_tua', '2026-07-11 13:16:34');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absensi`
--
ALTER TABLE `absensi`
  ADD PRIMARY KEY (`id_absensi`),
  ADD KEY `nisn` (`nisn`);

--
-- Indexes for table `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id_kelas`),
  ADD KEY `id_wali_kelas` (`id_wali_kelas`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `id_penerima` (`id_penerima`);

--
-- Indexes for table `pembinaan_bk`
--
ALTER TABLE `pembinaan_bk`
  ADD PRIMARY KEY (`id_pembinaan`),
  ADD KEY `nisn` (`nisn`),
  ADD KEY `id_guru_bk` (`id_guru_bk`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`nisn`),
  ADD UNIQUE KEY `qr_code_token` (`qr_code_token`),
  ADD KEY `id_kelas` (`id_kelas`),
  ADD KEY `id_orang_tua` (`id_orang_tua`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absensi`
--
ALTER TABLE `absensi`
  MODIFY `id_absensi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id_kelas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pembinaan_bk`
--
ALTER TABLE `pembinaan_bk`
  MODIFY `id_pembinaan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `absensi`
--
ALTER TABLE `absensi`
  ADD CONSTRAINT `absensi_ibfk_1` FOREIGN KEY (`nisn`) REFERENCES `siswa` (`nisn`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `kelas`
--
ALTER TABLE `kelas`
  ADD CONSTRAINT `kelas_ibfk_1` FOREIGN KEY (`id_wali_kelas`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`id_penerima`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pembinaan_bk`
--
ALTER TABLE `pembinaan_bk`
  ADD CONSTRAINT `pembinaan_bk_ibfk_1` FOREIGN KEY (`nisn`) REFERENCES `siswa` (`nisn`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `pembinaan_bk_ibfk_2` FOREIGN KEY (`id_guru_bk`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `siswa_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `siswa_ibfk_2` FOREIGN KEY (`id_orang_tua`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

-- --------------------------------------------------------

--
-- Table structure for table `push_subscriptions`
--

CREATE TABLE IF NOT EXISTS `push_subscriptions` (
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
  KEY `id_user` (`id_user`),
  CONSTRAINT `push_subscriptions_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan_presensi`
--

CREATE TABLE IF NOT EXISTS `pengaturan_presensi` (
  `id` int(11) NOT NULL DEFAULT 1,
  `batas_hadir` time NOT NULL DEFAULT '07:20:00',
  `batas_toleransi` time NOT NULL DEFAULT '07:30:00',
  `zona_waktu` enum('WIB','WITA','WIT') NOT NULL DEFAULT 'WITA',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `pengaturan_presensi` (`id`, `batas_hadir`, `batas_toleransi`, `zona_waktu`) VALUES
(1, '07:20:00', '07:30:00', 'WITA');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
