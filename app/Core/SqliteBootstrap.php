<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Inisialisasi otomatis 6 tabel & data awal Polewali Mandar khusus apabila pengguna
 * menjalankan mode pratinjau instan lokal (DB_CONNECTION=sqlite) tanpa MySQL.
 * Tidak mengubah file migrasi MySQL/MariaDB utama di database/migrations/.
 */
final class SqliteBootstrap
{
    public static function ensureInitialized(PDO $pdo): void
    {
        $cek = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='desa'");
        if ($cek !== false && $cek->fetchColumn() !== false) {
            return;
        }

        $pdo->beginTransaction();

        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS desa (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    kode_desa TEXT NOT NULL UNIQUE,
                    nama_desa TEXT NOT NULL,
                    kecamatan TEXT NOT NULL,
                    slug TEXT NOT NULL UNIQUE,
                    nama_bumdes TEXT NOT NULL,
                    nomor_sk_bumdes TEXT NOT NULL,
                    deskripsi_desa TEXT NULL,
                    nama_bank TEXT NULL,
                    nomor_rekening TEXT NULL,
                    atas_nama_rekening TEXT NULL,
                    qris_info TEXT NULL,
                    kontak_whatsapp TEXT NULL,
                    titik_kumpul TEXT NULL,
                    alamat_kantor TEXT NULL,
                    persen_dp_default INTEGER NOT NULL DEFAULT 30,
                    status_isolasi TEXT NOT NULL DEFAULT 'konfigurasi_awal',
                    dibuat_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    diperbarui_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS pengguna (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    desa_id INTEGER NULL REFERENCES desa(id) ON DELETE SET NULL,
                    nama_lengkap TEXT NOT NULL,
                    email TEXT NOT NULL UNIQUE,
                    nomor_whatsapp TEXT NOT NULL,
                    kata_sandi_hash TEXT NOT NULL,
                    peran TEXT NOT NULL,
                    alamat_detail TEXT NULL,
                    status_aktif INTEGER NOT NULL DEFAULT 1,
                    dibuat_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    diperbarui_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS produk (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    desa_id INTEGER NOT NULL REFERENCES desa(id),
                    warga_id INTEGER NOT NULL REFERENCES pengguna(id),
                    kode_produk TEXT NOT NULL UNIQUE,
                    nama_produk TEXT NOT NULL,
                    slug_produk TEXT NOT NULL UNIQUE,
                    jenis_penawaran TEXT NOT NULL DEFAULT 'stok_siap',
                    kategori TEXT NOT NULL,
                    satuan TEXT NOT NULL,
                    deskripsi TEXT NOT NULL,
                    foto_produk TEXT NULL,
                    harga_dasar_warga REAL NOT NULL,
                    margin_bumdes REAL NOT NULL DEFAULT 0,
                    harga_tayang REAL NOT NULL DEFAULT 0,
                    stok_tersedia INTEGER NOT NULL DEFAULT 1,
                    stok_terkunci INTEGER NOT NULL DEFAULT 0,
                    ras_ternak TEXT NULL,
                    umur_ternak TEXT NULL,
                    jenis_kelamin_ternak TEXT NULL,
                    berat_ternak_kg REAL NULL,
                    status_kesehatan TEXT NULL,
                    estimasi_panen TEXT NULL,
                    lokasi_kandang_lahan TEXT NULL,
                    status_kurasi TEXT NOT NULL DEFAULT 'menunggu_verifikasi',
                    catatan_revisi TEXT NULL,
                    diverifikasi_oleh INTEGER NULL REFERENCES pengguna(id),
                    diverifikasi_pada TEXT NULL,
                    dibuat_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    diperbarui_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS pesanan (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    kode_pesanan TEXT NOT NULL UNIQUE,
                    token_akses TEXT NOT NULL,
                    desa_id INTEGER NOT NULL REFERENCES desa(id),
                    produk_id INTEGER NOT NULL REFERENCES produk(id),
                    warga_id INTEGER NOT NULL REFERENCES pengguna(id),
                    pembeli_id INTEGER NULL REFERENCES pengguna(id),
                    nama_pembeli TEXT NOT NULL,
                    whatsapp_pembeli TEXT NOT NULL,
                    alamat_pembeli TEXT NOT NULL,
                    jumlah INTEGER NOT NULL,
                    harga_dasar_satuan REAL NOT NULL,
                    margin_bumdes_satuan REAL NOT NULL,
                    harga_jual_satuan REAL NOT NULL,
                    total_hak_warga REAL NOT NULL,
                    total_margin_bumdes REAL NOT NULL,
                    total_bayar REAL NOT NULL,
                    metode_serah_terima TEXT NOT NULL,
                    metode_pembayaran TEXT NOT NULL,
                    nominal_dp REAL NOT NULL DEFAULT 0,
                    sisa_pelunasan REAL NOT NULL DEFAULT 0,
                    jadwal_pelunasan TEXT NULL,
                    bukti_pembayaran TEXT NULL,
                    catatan_pembayaran TEXT NULL,
                    batas_waktu_bayar TEXT NOT NULL,
                    status_pesanan TEXT NOT NULL DEFAULT 'menunggu_bayar',
                    catatan_kendala TEXT NULL,
                    catatan_mediasi TEXT NULL,
                    dikunci_selesai INTEGER NOT NULL DEFAULT 0,
                    selesai_pada TEXT NULL,
                    dibuat_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    diperbarui_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS buku_kas_bumdes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    desa_id INTEGER NOT NULL REFERENCES desa(id),
                    pesanan_id INTEGER NOT NULL UNIQUE REFERENCES pesanan(id),
                    warga_id INTEGER NOT NULL REFERENCES pengguna(id),
                    nomor_referensi TEXT NOT NULL UNIQUE,
                    total_transaksi REAL NOT NULL,
                    hak_bersih_warga REAL NOT NULL,
                    margin_jasa_bumdes REAL NOT NULL,
                    status_pencairan_warga TEXT NOT NULL DEFAULT 'belum_dicairkan',
                    tanggal_pencairan TEXT NULL,
                    dicairkan_oleh INTEGER NULL REFERENCES pengguna(id),
                    catatan_kas TEXT NULL,
                    dicatat_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS log_notifikasi_wa (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    desa_id INTEGER NOT NULL REFERENCES desa(id),
                    produk_id INTEGER NULL,
                    pesanan_id INTEGER NULL,
                    tujuan_peran TEXT NOT NULL,
                    nama_penerima TEXT NOT NULL,
                    nomor_tujuan TEXT NOT NULL,
                    pesan_notifikasi TEXT NOT NULL,
                    tautan_wa TEXT NOT NULL,
                    dibuat_pada TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                );
            ");

            $hashDemo = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
            $panenDuaMinggu = date('Y-m-d', strtotime('+14 days'));

            $stmtDesa = $pdo->prepare('
                INSERT INTO desa (kode_desa, nama_desa, kecamatan, slug, nama_bumdes, nomor_sk_bumdes, deskripsi_desa, nama_bank, nomor_rekening, atas_nama_rekening, qris_info, kontak_whatsapp, titik_kumpul, alamat_kantor, persen_dp_default, status_isolasi)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmtDesa->execute(['PLM-WNO-001', 'Desa Bumiayu', 'Wonomulyo', 'desa-bumiayu-wonomulyo', 'BUMDes Maju Mandiri Bumiayu', 'SK-BUMDES/140/018/WNO/2026', 'Sentra beras unggulan, hortikultura segar, dan penggemukan sapi potong terpadu di Kecamatan Wonomulyo.', 'Bank Sulselbar', '041-202-0009182-1', 'BUMDes Maju Mandiri Bumiayu', 'QRIS Resmi: BUMDES MAJU MANDIRI BUMIAYU (NMID: ID2026041001)', '6281241001101', 'Aula Titik Kumpul BUMDes Bumiayu (Depan Balai Desa)', 'Jl. Poros Wonomulyo Km. 3, Desa Bumiayu, Kec. Wonomulyo', 30, 'aktif']);
            $stmtDesa->execute(['PLM-CMP-002', 'Desa Bonde', 'Campalagian', 'desa-bonde-campalagian', 'BUMDes Sipamandar Bonde', 'SK-BUMDES/140/024/CMP/2026', 'Pusat komoditas kelapa dalam, pisang tandan Mandar, dan peternakan kambing kurban pesisir Campalagian.', 'BRI Unit Campalagian', '4972-01-029384-53-9', 'BUMDes Sipamandar Bonde', 'QRIS Resmi: BUMDES SIPAMANDAR BONDE (NMID: ID2026041002)', '6281241002202', 'Gudang Agribisnis BUMDes Bonde (Samping Pasar Campalagian)', 'Jl. Trans Sulawesi Poros Majene, Desa Bonde, Kec. Campalagian', 30, 'aktif']);
            $stmtDesa->execute(['PLM-TPG-003', 'Desa Riso', 'Tapango', 'desa-riso-tapango', 'BUMDes Berkah Tani Riso', 'SK-BUMDES/140/009/TPG/2026', 'Kawasan perkebunan kakao, buah-buahan pegunungan, dan ternak kambing etawa Kecamatan Tapango.', null, null, null, null, '6281241003303', null, 'Desa Riso, Kec. Tapango, Kab. Polewali Mandar', 30, 'konfigurasi_awal']);

            $stmtUser = $pdo->prepare('
                INSERT INTO pengguna (desa_id, nama_lengkap, email, nomor_whatsapp, kata_sandi_hash, peran, alamat_detail, status_aktif)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $stmtUser->execute([null, 'Pengelola Kabupaten Polman', 'superadmin@sibumdes-polman.id', '628114400001', $hashDemo, 'super_admin', 'Dinas PMD Kab. Polewali Mandar']);
            $stmtUser->execute([1, 'Rahmat Hidayat (Admin Bumiayu)', 'admin.bumiayu@sibumdes-polman.id', '6281241001101', $hashDemo, 'admin_bumdes', 'Kantor BUMDes Bumiayu']);
            $stmtUser->execute([2, 'Nurwahidah Mandar (Admin Bonde)', 'admin.bonde@sibumdes-polman.id', '6281241002202', $hashDemo, 'admin_bumdes', 'Kantor BUMDes Bonde']);
            $stmtUser->execute([3, 'Syamsul Alam (Admin Riso)', 'admin.riso@sibumdes-polman.id', '6281241003303', $hashDemo, 'admin_bumdes', 'Kantor Desa Riso']);
            $stmtUser->execute([1, 'Pak Amiruddin (Petani Bumiayu)', 'amir.tani@warga-polman.id', '6285242110001', $hashDemo, 'warga', 'Dusun Sidodadi, Desa Bumiayu']);
            $stmtUser->execute([1, 'H. Baharuddin (Peternak Bumiayu)', 'bahar.ternak@warga-polman.id', '6285242110002', $hashDemo, 'warga', 'Dusun Mekar Sari, Desa Bumiayu']);
            $stmtUser->execute([2, 'Daeng Pappe (Peternak & Tani Bonde)', 'pappe.bonde@warga-polman.id', '6285242220001', $hashDemo, 'warga', 'Dusun Pappang, Desa Bonde']);
            $stmtUser->execute([null, 'Andi Tenri (Pembeli Polewali)', 'pembeli@warga-polman.id', '6281355990011', $hashDemo, 'pembeli', 'Kel. Pekkabata, Kec. Polewali']);

            $stmtProd = $pdo->prepare('
                INSERT INTO produk (desa_id, warga_id, kode_produk, nama_produk, slug_produk, jenis_penawaran, kategori, satuan, deskripsi, harga_dasar_warga, margin_bumdes, harga_tayang, stok_tersedia, stok_terkunci, ras_ternak, umur_ternak, jenis_kelamin_ternak, berat_ternak_kg, status_kesehatan, estimasi_panen, lokasi_kandang_lahan, status_kurasi, diverifikasi_oleh)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmtProd->execute([1, 5, 'PRD-WNO-0001', 'Beras Kepala Pandan Wangi Wonomulyo (Karung 25 Kg)', 'beras-kepala-pandan-wangi-wonomulyo-25kg', 'stok_siap', 'tani', 'karung', 'Beras putih bersih hasil gilingan padi segar sawah irigasi teknis Bumiayu Wonomulyo, bebas pemutih dan pulen.', 310000, 15000, 325000, 24, null, null, null, null, null, null, 'Gudang Penggilingan Dusun Sidodadi, Bumiayu', 'tayang', 2]);
            $stmtProd->execute([1, 6, 'PRD-WNO-0002', 'Sapi Bali Jantan Siap Kurban & Akikah Pilihan', 'sapi-bali-jantan-siap-kurban-bumiayu', 'stok_siap', 'ternak', 'ekor', 'Sapi Bali jantan peliharaan pakan rumput gajah segar, sehat, lincah, dan telah diperiksa petugas kesehatan hewan kecamatan.', 16500000, 750000, 17250000, 1, 'Sapi Bali Murni', '26 Bulan', 'jantan', 315, 'Sehat Aktif — Bebas PMK & Bersertifikat SKKH Puskeswan', null, 'Kandang Kelompok Ternak Mekar Sari, Desa Bumiayu', 'tayang', 2]);
            $stmtProd->execute([1, 5, 'PRD-WNO-0003', 'Jagung Manis Pipil Segar Panen Raya (Pre-Order)', 'jagung-manis-pipil-preorder-bumiayu', 'pre_order', 'tani', 'kg', 'Pre-order panen jagung manis varietas unggul langsung dari lahan kelompok tani Bumiayu, cocok untuk usaha kuliner dan pakan.', 6500, 1000, 7500, 350, null, null, null, null, null, $panenDuaMinggu, 'Lahan Blok B2 Sawah Bumiayu', 'tayang', 2]);
            $stmtProd->execute([2, 7, 'PRD-CMP-0001', 'Kambing Kacang Mandar Jantan Sehat Siap Potong', 'kambing-kacang-mandar-jantan-bonde', 'stok_siap', 'ternak', 'ekor', 'Kambing Kacang asli pesisir Campalagian dengan daging padat rendah lemak, dipelihara semi-intensif.', 2400000, 150000, 2550000, 3, 'Kambing Kacang Mandar', '15 Bulan', 'jantan', 32.5, 'Sehat, vaksinasi lengkap, nafsu makan prima', null, 'Kandang Dusun Pappang, Desa Bonde', 'tayang', 3]);
            $stmtProd->execute([2, 7, 'PRD-CMP-0002', 'Pisang Kepok Kuning Mandar Pilihan', 'pisang-kepok-kuning-mandar-bonde', 'stok_siap', 'tani', 'tandan', 'Pisang kepok tua pohon ukuran jumbo khas kebun Campalagian, sangat manis untuk olahan sanggara balanda.', 45000, 5000, 50000, 18, null, null, null, null, null, null, 'Kebun Rakyat Desa Bonde, Campalagian', 'tayang', 3]);
            $stmtProd->execute([1, 5, 'PRD-WNO-0004', 'Cabai Rawit Merah Segar Petik Pagi', 'cabai-rawit-merah-segar-bumiayu', 'stok_siap', 'tani', 'kg', 'Cabai rawit merah pedas segar baru dipetik dari kebun warga Dusun Sidodadi, menunggu verifikasi fisik BUMDes.', 38000, 0, 0, 40, null, null, null, null, null, null, 'Kebun Hortikultura Sidodadi', 'menunggu_verifikasi', null]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
