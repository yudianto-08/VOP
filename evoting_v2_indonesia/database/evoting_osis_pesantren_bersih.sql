-- =====================================================================
-- BASIS DATA BERSIH: E-Voting OSIS & Pesantren Terpadu (Versi 2.0)
-- Bahasa: Indonesia
-- Catatan: Basis data ini bersih dari data uji, log lama, kandidat,
--          pemilih, maupun suara. Hanya berisi struktur tabel bersih
--          dan akun Administrator & Panitia (nama, peran, kata sandi).
-- Kata sandi bawaan untuk login awal: password
-- (WAJIB segera diganti melalui menu Kelola Panitia setelah login!)
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE DATABASE IF NOT EXISTS `evoting_osis_pesantren`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `evoting_osis_pesantren`;

-- ---------------------------------------------------------------------
-- 1. Tabel: pengguna (Hanya Admin & Panitia: Nama, Pengguna, Kata Sandi)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `suara`;
DROP TABLE IF EXISTS `log_audit`;
DROP TABLE IF EXISTS `percobaan_login`;
DROP TABLE IF EXISTS `pengaturan`;
DROP TABLE IF EXISTS `pemilih`;
DROP TABLE IF EXISTS `kandidat`;
DROP TABLE IF EXISTS `pengguna`;
DROP VIEW IF EXISTS `v_hasil_osis`;
DROP VIEW IF EXISTS `v_hasil_pesantren`;

CREATE TABLE `pengguna` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `nama_pengguna` varchar(50) NOT NULL,
  `kata_sandi` varchar(255) NOT NULL,
  `peran` enum('admin','panitia') NOT NULL DEFAULT 'panitia',
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nama_pengguna` (`nama_pengguna`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal bersih: Hanya akun Admin & Panitia
-- Hash bcrypt di bawah setara dengan kata sandi awal: password
INSERT INTO `pengguna` (`id`, `nama_lengkap`, `nama_pengguna`, `kata_sandi`, `peran`) VALUES
(1, 'Administrator Utama', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'Panitia Pemilihan', 'panitia1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'panitia');

-- ---------------------------------------------------------------------
-- 2. Tabel: kandidat (Kosong / Bersih - Mendukung Foto Kandidat)
-- ---------------------------------------------------------------------
CREATE TABLE `kandidat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `jenis_pemilihan` enum('osis','pesantren') NOT NULL,
  `nomor_urut` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `kelas` varchar(30) DEFAULT NULL,
  `visi` text DEFAULT NULL,
  `misi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kandidat_nomor` (`jenis_pemilihan`, `nomor_urut`),
  KEY `idx_kandidat_jenis` (`jenis_pemilihan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Tabel: pemilih (Kosong / Bersih - Mendukung Impor Excel Tervalidasi)
-- ---------------------------------------------------------------------
CREATE TABLE `pemilih` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nis_nim` varchar(30) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `jenis_pemilihan` enum('osis','pesantren') NOT NULL,
  `kata_sandi` varchar(255) NOT NULL,
  `sudah_memilih` tinyint(1) NOT NULL DEFAULT 0,
  `waktu_memilih` timestamp NULL DEFAULT NULL,
  `token_sesi` varchar(255) DEFAULT NULL,
  `token_kedaluwarsa` timestamp NULL DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nis_nim` (`nis_nim`),
  KEY `idx_pemilih_jenis` (`jenis_pemilihan`),
  KEY `idx_pemilih_status` (`sudah_memilih`),
  KEY `idx_pemilih_token` (`token_sesi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Tabel: suara (Kosong / Bersih - Enkripsi AES-256-CBC + Bukti Hash)
-- ---------------------------------------------------------------------
CREATE TABLE `suara` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pemilih_id` int(11) NOT NULL,
  `kandidat_id` int(11) NOT NULL,
  `jenis_pemilihan` enum('osis','pesantren') NOT NULL,
  `suara_terenkripsi` text NOT NULL,
  `kode_verifikasi` varchar(64) NOT NULL,
  `waktu_memilih` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_suara_pemilih` (`pemilih_id`, `jenis_pemilihan`),
  UNIQUE KEY `uq_kode_verifikasi` (`kode_verifikasi`),
  KEY `idx_suara_jenis` (`jenis_pemilihan`),
  KEY `idx_suara_kandidat` (`kandidat_id`),
  CONSTRAINT `fk_suara_pemilih` FOREIGN KEY (`pemilih_id`) REFERENCES `pemilih` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_suara_kandidat` FOREIGN KEY (`kandidat_id`) REFERENCES `kandidat` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Tabel: pengaturan (Kosong / Bersih - Form Diisi Sendiri oleh Admin)
-- ---------------------------------------------------------------------
CREATE TABLE `pengaturan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kunci` varchar(60) NOT NULL,
  `nilai` text DEFAULT NULL,
  `diperbarui_pada` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengaturan_kunci` (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Tabel: log_audit (Kosong / Bersih)
-- ---------------------------------------------------------------------
CREATE TABLE `log_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pengguna_id` int(11) DEFAULT NULL,
  `peran` varchar(20) DEFAULT NULL,
  `aksi` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `alamat_ip` varchar(45) DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_pengguna` (`pengguna_id`),
  KEY `idx_audit_aksi` (`aksi`),
  KEY `idx_audit_waktu` (`dibuat_pada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. Tabel: percobaan_login (Kosong / Bersih - Anti Brute-Force)
-- ---------------------------------------------------------------------
CREATE TABLE `percobaan_login` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `identitas` varchar(60) NOT NULL,
  `alamat_ip` varchar(45) NOT NULL,
  `waktu_percobaan` timestamp NOT NULL DEFAULT current_timestamp(),
  `berhasil` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_percobaan_id` (`identitas`, `waktu_percobaan`),
  KEY `idx_percobaan_ip` (`alamat_ip`, `waktu_percobaan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Tampilan (Views) Rekap Hasil Real-Time
-- ---------------------------------------------------------------------
CREATE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `v_hasil_osis` AS
SELECT
  `k`.`id` AS `id`,
  `k`.`nomor_urut` AS `nomor_urut`,
  `k`.`nama_lengkap` AS `nama_lengkap`,
  `k`.`kelas` AS `kelas`,
  `k`.`foto` AS `foto`,
  COUNT(`s`.`id`) AS `total_suara`
FROM `kandidat` `k`
LEFT JOIN `suara` `s`
  ON `k`.`id` = `s`.`kandidat_id` AND `s`.`jenis_pemilihan` = 'osis'
WHERE `k`.`jenis_pemilihan` = 'osis'
GROUP BY `k`.`id`
ORDER BY `k`.`nomor_urut` ASC;

CREATE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW `v_hasil_pesantren` AS
SELECT
  `k`.`id` AS `id`,
  `k`.`nomor_urut` AS `nomor_urut`,
  `k`.`nama_lengkap` AS `nama_lengkap`,
  `k`.`kelas` AS `kelas`,
  `k`.`foto` AS `foto`,
  COUNT(`s`.`id`) AS `total_suara`
FROM `kandidat` `k`
LEFT JOIN `suara` `s`
  ON `k`.`id` = `s`.`kandidat_id` AND `s`.`jenis_pemilihan` = 'pesantren'
WHERE `k`.`jenis_pemilihan` = 'pesantren'
GROUP BY `k`.`id`
ORDER BY `k`.`nomor_urut` ASC;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
