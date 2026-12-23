-- ============================================================================
-- Migrasi 002: Skema Produk Hasil Tani & Ternak Warga beserta Kurasi BUMDes
-- Proyek     : SIBUMDES Kabupaten Polewali Mandar
-- Standar    : NaRa Flow v3.0 (Append-Only Migration — DILARANG DIUBAH ULANG)
-- ============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `produk` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `desa_id` INT UNSIGNED NOT NULL,
    `warga_id` INT UNSIGNED NOT NULL,
    `kode_produk` VARCHAR(35) NOT NULL,
    `nama_produk` VARCHAR(160) NOT NULL,
    `slug_produk` VARCHAR(180) NOT NULL,
    `jenis_penawaran` ENUM('stok_siap', 'pre_order') NOT NULL DEFAULT 'stok_siap',
    `kategori` ENUM('tani', 'ternak') NOT NULL,
    `satuan` ENUM('kg', 'ikat', 'karung', 'tandan', 'ekor', 'bobot_hidup') NOT NULL,
    `deskripsi` TEXT NOT NULL,
    `foto_produk` VARCHAR(255) NULL,
    `harga_dasar_warga` DECIMAL(14,2) NOT NULL,
    `margin_bumdes` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `harga_tayang` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `stok_tersedia` INT UNSIGNED NOT NULL DEFAULT 1,
    `stok_terkunci` INT UNSIGNED NOT NULL DEFAULT 0,
    `ras_ternak` VARCHAR(100) NULL,
    `umur_ternak` VARCHAR(60) NULL,
    `jenis_kelamin_ternak` ENUM('jantan', 'betina') NULL,
    `berat_ternak_kg` DECIMAL(8,2) NULL,
    `status_kesehatan` VARCHAR(160) NULL,
    `estimasi_panen` DATE NULL,
    `lokasi_kandang_lahan` VARCHAR(200) NULL,
    `status_kurasi` ENUM('menunggu_verifikasi', 'perlu_revisi', 'tayang', 'arsip') NOT NULL DEFAULT 'menunggu_verifikasi',
    `catatan_revisi` TEXT NULL,
    `diverifikasi_oleh` INT UNSIGNED NULL,
    `diverifikasi_pada` DATETIME NULL,
    `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `diperbarui_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_produk_kode` (`kode_produk`),
    UNIQUE KEY `uq_produk_slug` (`slug_produk`),
    KEY `idx_produk_desa_kurasi` (`desa_id`, `status_kurasi`),
    KEY `idx_produk_filter_katalog` (`status_kurasi`, `kategori`, `jenis_penawaran`, `satuan`),
    KEY `idx_produk_warga` (`warga_id`),
    CONSTRAINT `fk_produk_desa` FOREIGN KEY (`desa_id`) REFERENCES `desa` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_produk_warga` FOREIGN KEY (`warga_id`) REFERENCES `pengguna` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_produk_verifikator` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
