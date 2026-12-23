-- ============================================================================
-- Seeder 001: Data Awal Realistis SIBUMDES Kabupaten Polewali Mandar
-- Catatan   : Seluruh akun demo uji lokal menggunakan kata sandi: password
-- ============================================================================

SET NAMES utf8mb4;

INSERT INTO `desa` (
    `id`, `kode_desa`, `nama_desa`, `kecamatan`, `slug`, `nama_bumdes`, `nomor_sk_bumdes`,
    `deskripsi_desa`, `nama_bank`, `nomor_rekening`, `atas_nama_rekening`, `qris_info`,
    `kontak_whatsapp`, `titik_kumpul`, `alamat_kantor`, `persen_dp_default`, `status_isolasi`
) VALUES
(
    1, 'PLM-WNO-001', 'Desa Bumiayu', 'Wonomulyo', 'desa-bumiayu-wonomulyo',
    'BUMDes Maju Mandiri Bumiayu', 'SK-BUMDES/140/018/WNO/2026',
    'Sentra beras unggulan, hortikultura segar, dan penggemukan sapi potong terpadu di Kecamatan Wonomulyo.',
    'Bank Sulselbar', '041-202-0009182-1', 'BUMDes Maju Mandiri Bumiayu',
    'QRIS Resmi: BUMDES MAJU MANDIRI BUMIAYU (NMID: ID2026041001)',
    '6281241001101', 'Aula Titik Kumpul BUMDes Bumiayu (Depan Balai Desa)',
    'Jl. Poros Wonomulyo Km. 3, Desa Bumiayu, Kec. Wonomulyo, Kab. Polewali Mandar',
    30, 'aktif'
),
(
    2, 'PLM-CMP-002', 'Desa Bonde', 'Campalagian', 'desa-bonde-campalagian',
    'BUMDes Sipamandar Bonde', 'SK-BUMDES/140/024/CMP/2026',
    'Pusat komoditas kelapa dalam, pisang tandan Mandar, dan peternakan kambing kurban pesisir Campalagian.',
    'BRI Unit Campalagian', '4972-01-029384-53-9', 'BUMDes Sipamandar Bonde',
    'QRIS Resmi: BUMDES SIPAMANDAR BONDE (NMID: ID2026041002)',
    '6281241002202', 'Gudang Agribisnis BUMDes Bonde (Samping Pasar Campalagian)',
    'Jl. Trans Sulawesi Poros Majene, Desa Bonde, Kec. Campalagian, Kab. Polewali Mandar',
    30, 'aktif'
),
(
    3, 'PLM-TPG-003', 'Desa Riso', 'Tapango', 'desa-riso-tapango',
    'BUMDes Berkah Tani Riso', 'SK-BUMDES/140/009/TPG/2026',
    'Kawasan perkebunan kakao, buah-buahan pegunungan, dan ternak kambing etawa Kecamatan Tapango.',
    NULL, NULL, NULL, NULL, '6281241003303', NULL,
    'Desa Riso, Kec. Tapango, Kab. Polewali Mandar',
    30, 'konfigurasi_awal'
);

-- Kata sandi demo seluruh akun di bawah untuk pengujian lokal: password
INSERT INTO `pengguna` (
    `id`, `desa_id`, `nama_lengkap`, `email`, `nomor_whatsapp`, `kata_sandi_hash`, `peran`, `alamat_detail`, `status_aktif`
) VALUES
(1, NULL, 'Pengelola Kabupaten Polman', 'superadmin@sibumdes-polman.id', '628114400001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin', 'Dinas PMD Kab. Polewali Mandar, Jl. Manunggal No. 11 Pekkabata', 1),
(2, 1, 'Rahmat Hidayat (Admin Bumiayu)', 'admin.bumiayu@sibumdes-polman.id', '6281241001101', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin_bumdes', 'Kantor BUMDes Bumiayu, Kec. Wonomulyo', 1),
(3, 2, 'Nurwahidah Mandar (Admin Bonde)', 'admin.bonde@sibumdes-polman.id', '6281241002202', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin_bumdes', 'Kantor BUMDes Bonde, Kec. Campalagian', 1),
(4, 3, 'Syamsul Alam (Admin Riso)', 'admin.riso@sibumdes-polman.id', '6281241003303', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin_bumdes', 'Kantor Desa Riso, Kec. Tapango', 1),
(5, 1, 'Pak Amiruddin (Petani Bumiayu)', 'amir.tani@warga-polman.id', '6285242110001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'warga', 'Dusun Sidodadi, Desa Bumiayu, Wonomulyo', 1),
(6, 1, 'H. Baharuddin (Peternak Bumiayu)', 'bahar.ternak@warga-polman.id', '6285242110002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'warga', 'Dusun Mekar Sari, Desa Bumiayu, Wonomulyo', 1),
(7, 2, 'Daengappe (Peternak & Tani Bonde)', 'pappe.bonde@warga-polman.id', '6285242220001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'warga', 'Dusun Pappang, Desa Bonde, Campalagian', 1),
(8, NULL, 'Andi Tenri (Pembeli Polewali)', 'pembeli@warga-polman.id', '6281355990011', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pembeli', 'Kel. Pekkabata, Kec. Polewali, Kab. Polewali Mandar', 1);

INSERT INTO `produk` (
    `id`, `desa_id`, `warga_id`, `kode_produk`, `nama_produk`, `slug_produk`,
    `jenis_penawaran`, `kategori`, `satuan`, `deskripsi`, `foto_produk`,
    `harga_dasar_warga`, `margin_bumdes`, `harga_tayang`, `stok_tersedia`, `stok_terkunci`,
    `ras_ternak`, `umur_ternak`, `jenis_kelamin_ternak`, `berat_ternak_kg`, `status_kesehatan`,
    `estimasi_panen`, `lokasi_kandang_lahan`, `status_kurasi`, `catatan_revisi`, `diverifikasi_oleh`, `diverifikasi_pada`
) VALUES
(
    1, 1, 5, 'PRD-WNO-0001', 'Beras Kepala Pandan Wangi Wonomulyo (Karung 25 Kg)', 'beras-kepala-pandan-wangi-wonomulyo-25kg',
    'stok_siap', 'tani', 'karung',
    'Beras putih bersih hasil gilingan padi segar sawah irigasi teknis Bumiayu Wonomulyo, bebas pemutih dan pulen.',
    NULL, 310000.00, 15000.00, 325000.00, 24, 0,
    NULL, NULL, NULL, NULL, NULL,
    NULL, 'Gudang Penggilingan Dusun Sidodadi, Bumiayu', 'tayang', NULL, 2, NOW()
),
(
    2, 1, 6, 'PRD-WNO-0002', 'Sapi Bali Jantan Siap Kurban & Akikah Pilihan', 'sapi-bali-jantan-siap-kurban-bumiayu',
    'stok_siap', 'ternak', 'ekor',
    'Sapi Bali jantan peliharaan pakan rumput gajah segar, sehat, lincah, dan telah diperiksa petugas kesehatan hewan kecamatan.',
    NULL, 16500000.00, 750000.00, 17250000.00, 1, 0,
    'Sapi Bali Murni', '26 Bulan', 'jantan', 315.00, 'Sehat Aktif — Bebas PMK & Bersertifikat SKKH Puskeswan',
    NULL, 'Kandang Kelompok Ternak Mekar Sari, Desa Bumiayu', 'tayang', NULL, 2, NOW()
),
(
    3, 1, 5, 'PRD-WNO-0003', 'Jagung Manis Pipil Segar Panen Raya (Pre-Order)', 'jagung-manis-pipil-preorder-bumiayu',
    'pre_order', 'tani', 'kg',
    'Pre-order panen jagung manis varietas unggul langsung dari lahan kelompok tani Bumiayu, cocok untuk usaha kuliner dan pakan.',
    NULL, 6500.00, 1000.00, 7500.00, 350, 0,
    NULL, NULL, NULL, NULL, NULL,
    DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Lahan Blok B2 Sawah Bumiayu', 'tayang', NULL, 2, NOW()
),
(
    4, 2, 7, 'PRD-CMP-0001', 'Kambing Kacang Mandar Jantan Sehat Siap Potong', 'kambing-kacang-mandar-jantan-bonde',
    'stok_siap', 'ternak', 'ekor',
    'Kambing Kacang asli pesisir Campalagian dengan daging padat rendah lemak, dipelihara semi-intensif.',
    NULL, 2400000.00, 150000.00, 2550000.00, 3, 0,
    'Kambing Kacang Mandar', '15 Bulan', 'jantan', 32.50, 'Sehat, vaksinasi lengkap, nafsu makan prima',
    NULL, 'Kandang Dusun Pappang, Desa Bonde', 'tayang', NULL, 3, NOW()
),
(
    5, 2, 7, 'PRD-CMP-0002', 'Pisang Kepok Kuning Mandar Pilihan', 'pisang-kepok-kuning-mandar-bonde',
    'stok_siap', 'tani', 'tandan',
    'Pisang kepok tua pohon ukuran jumbo khas kebun Campalagian, sangat manis untuk olahan sanggara balanda.',
    NULL, 45000.00, 5000.00, 50000.00, 18, 0,
    NULL, NULL, NULL, NULL, NULL,
    NULL, 'Kebun Rakyat Desa Bonde, Campalagian', 'tayang', NULL, 3, NOW()
),
(
    6, 1, 5, 'PRD-WNO-0004', 'Cabai Rawit Merah Segar Petik Pagi', 'cabai-rawit-merah-segar-bumiayu',
    'stok_siap', 'tani', 'kg',
    'Cabai rawit merah pedas segar baru dipetik dari kebun warga Dusun Sidodadi, menunggu verifikasi fisik BUMDes.',
    NULL, 38000.00, 0.00, 0.00, 40, 0,
    NULL, NULL, NULL, NULL, NULL,
    NULL, 'Kebun Hortikultura Sidodadi', 'menunggu_verifikasi', NULL, NULL, NULL
);
