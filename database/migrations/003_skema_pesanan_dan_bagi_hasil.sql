-- ============================================================================
-- Migrasi 003: Skema Pesanan (Row Locking), Buku Kas Bagi Hasil & Log WA
-- Proyek     : SIBUMDES Kabupaten Polewali Mandar
-- Standar    : NaRa Flow v3.0 (Append-Only Migration — DILARANG DIUBAH ULANG)
-- ============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `pesanan` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_pesanan` VARCHAR(40) NOT NULL,
    `token_akses` VARCHAR(64) NOT NULL,
    `desa_id` INT UNSIGNED NOT NULL,
    `produk_id` INT UNSIGNED NOT NULL,
    `warga_id` INT UNSIGNED NOT NULL,
    `pembeli_id` INT UNSIGNED NULL,
    `nama_pembeli` VARCHAR(120) NOT NULL,
    `whatsapp_pembeli` VARCHAR(25) NOT NULL,
    `alamat_pembeli` TEXT NOT NULL,
    `jumlah` INT UNSIGNED NOT NULL,
    `harga_dasar_satuan` DECIMAL(14,2) NOT NULL,
    `margin_bumdes_satuan` DECIMAL(14,2) NOT NULL,
    `harga_jual_satuan` DECIMAL(14,2) NOT NULL,
    `total_hak_warga` DECIMAL(15,2) NOT NULL,
    `total_margin_bumdes` DECIMAL(15,2) NOT NULL,
    `total_bayar` DECIMAL(15,2) NOT NULL,
    `metode_serah_terima` ENUM('ambil_titik_kumpul', 'kurir_desa', 'ambil_kandang') NOT NULL,
    `metode_pembayaran` ENUM('dp_ternak_preorder', 'qris_transfer', 'cod_lokal') NOT NULL,
    `nominal_dp` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `sisa_pelunasan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `jadwal_pelunasan` DATE NULL,
    `bukti_pembayaran` VARCHAR(255) NULL,
    `catatan_pembayaran` TEXT NULL,
    `batas_waktu_bayar` DATETIME NOT NULL,
    `status_pesanan` ENUM('menunggu_bayar', 'diproses_bumdes', 'siap_serah_terima', 'mediasi_kendala', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu_bayar',
    `catatan_kendala` TEXT NULL,
    `catatan_mediasi` TEXT NULL,
    `dikunci_selesai` TINYINT(1) NOT NULL DEFAULT 0,
    `selesai_pada` DATETIME NULL,
    `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `diperbarui_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pesanan_kode` (`kode_pesanan`),
    KEY `idx_pesanan_desa_status` (`desa_id`, `status_pesanan`),
    KEY `idx_pesanan_warga` (`warga_id`, `status_pesanan`),
    KEY `idx_pesanan_pembeli` (`pembeli_id`),
    KEY `idx_pesanan_kedaluwarsa` (`status_pesanan`, `batas_waktu_bayar`),
    CONSTRAINT `fk_pesanan_desa` FOREIGN KEY (`desa_id`) REFERENCES `desa` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_pesanan_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_pesanan_warga` FOREIGN KEY (`warga_id`) REFERENCES `pengguna` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_pesanan_pembeli` FOREIGN KEY (`pembeli_id`) REFERENCES `pengguna` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `buku_kas_bumdes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `desa_id` INT UNSIGNED NOT NULL,
    `pesanan_id` INT UNSIGNED NOT NULL,
    `warga_id` INT UNSIGNED NOT NULL,
    `nomor_referensi` VARCHAR(45) NOT NULL,
    `total_transaksi` DECIMAL(15,2) NOT NULL,
    `hak_bersih_warga` DECIMAL(15,2) NOT NULL,
    `margin_jasa_bumdes` DECIMAL(15,2) NOT NULL,
    `status_pencairan_warga` ENUM('belum_dicairkan', 'sudah_dicairkan') NOT NULL DEFAULT 'belum_dicairkan',
    `tanggal_pencairan` DATETIME NULL,
    `dicairkan_oleh` INT UNSIGNED NULL,
    `catatan_kas` TEXT NULL,
    `dicatat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_kas_pesanan` (`pesanan_id`),
    UNIQUE KEY `uq_kas_referensi` (`nomor_referensi`),
    KEY `idx_kas_desa_pencairan` (`desa_id`, `status_pencairan_warga`),
    KEY `idx_kas_warga` (`warga_id`),
    CONSTRAINT `fk_kas_desa` FOREIGN KEY (`desa_id`) REFERENCES `desa` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_kas_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_kas_warga` FOREIGN KEY (`warga_id`) REFERENCES `pengguna` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_kas_pencair` FOREIGN KEY (`dicairkan_oleh`) REFERENCES `pengguna` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `log_notifikasi_wa` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `desa_id` INT UNSIGNED NOT NULL,
    `produk_id` INT UNSIGNED NULL,
    `pesanan_id` INT UNSIGNED NULL,
    `tujuan_peran` VARCHAR(40) NOT NULL,
    `nama_penerima` VARCHAR(120) NOT NULL,
    `nomor_tujuan` VARCHAR(25) NOT NULL,
    `pesan_notifikasi` TEXT NOT NULL,
    `tautan_wa` TEXT NOT NULL,
    `dibuat_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_wa_desa` (`desa_id`, `dibuat_pada`),
    CONSTRAINT `fk_wa_desa` FOREIGN KEY (`desa_id`) REFERENCES `desa` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
