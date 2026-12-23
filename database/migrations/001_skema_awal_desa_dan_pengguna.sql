-- ============================================================================
-- Migrasi 001: Skema Awal Desa (Multi-Tenant BUMDes) & Pengguna Multi-Peran
-- Proyek     : SIBUMDES Kabupaten Polewali Mandar
-- Standar    : NaRa Flow v3.0 (Append-Only Migration — DILARANG DIUBAH ULANG)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `desa` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_desa` VARCHAR(30) NOT NULL,
    `nama_desa` VARCHAR(120) NOT NULL,
    `kecamatan` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(140) NOT NULL,
    `nama_bumdes` VARCHAR(150) NOT NULL,
    `nomor_sk_bumdes` VARCHAR(100) NOT NULL,
    `deskripsi_desa` TEXT NULL,
    `nama_bank` VARCHAR(80) NULL,
    `nomor_rekening` VARCHAR(60) NULL,
    `atas_nama_rekening` VARCHAR(120) NULL,
    `qris_info` VARCHAR(255) NULL,
    `kontak_whatsapp` VARCHAR(25) NULL,
    `titik_kumpul` VARCHAR(255) NULL,
    `alamat_kantor` TEXT NULL,
    `persen_dp_default` TINYINT UNSIGNED NOT NULL DEFAULT 30,
    `status_isolasi` ENUM('konfigurasi_awal', 'aktif', 'nonaktif') NOT NULL DEFAULT 'konfigurasi_awal',
    `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `diperbarui_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_desa_kode` (`kode_desa`),
    UNIQUE KEY `uq_desa_slug` (`slug`),
    KEY `idx_desa_kecamatan_status` (`kecamatan`, `status_isolasi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengguna` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `desa_id` INT UNSIGNED NULL,
    `nama_lengkap` VARCHAR(120) NOT NULL,
    `email` VARCHAR(140) NOT NULL,
    `nomor_whatsapp` VARCHAR(25) NOT NULL,
    `kata_sandi_hash` VARCHAR(255) NOT NULL,
    `peran` ENUM('super_admin', 'admin_bumdes', 'warga', 'pembeli') NOT NULL,
    `alamat_detail` TEXT NULL,
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `diperbarui_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pengguna_email` (`email`),
    KEY `idx_pengguna_desa_peran` (`desa_id`, `peran`),
    CONSTRAINT `fk_pengguna_desa` FOREIGN KEY (`desa_id`) REFERENCES `desa` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
