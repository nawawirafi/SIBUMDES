# Changelog

Seluruh perubahan penting pada proyek **SIBUMDES Kabupaten Polewali Mandar** didokumentasikan dalam file ini.

Format dokumen ini mengacu pada [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/),
dan penomoran versi mematuhi [Semantic Versioning](https://semver.org/lang/id/).

## [1.0.1] - 2026-12-24

### Added
- Auto-bootstrap skema & data awal otomatis (`app/Core/SqliteBootstrap.php`) untuk mode pratinjau instan lokal (`DB_CONNECTION=sqlite`) tanpa mengubah migrasi MySQL/MariaDB.
- Skrip peluncur cepat Windows (`jalankan-lokal.bat`) untuk kemudahan menjalankan server lokal siap pakai.

## [1.0.0] - 2026-12-24

### Added
- **Fondasi NaRa Flow v3.0**: Konfigurasi `RULES.md` khusus SIBUMDES Polewali Mandar, `docs/UI_UX_GUIDELINES.md`, `docs/ARSITEKTUR_FLOWCHART.md`, template Issue & Pull Request v3.0, `.env.example`, `.gitignore`, dan pipeline CI GitHub Actions (`.github/workflows/ci-check.yml`).
- **Skema Database Multi-Tenant & Core MVC (`Issue #1`)**:
  - Migrasi SQL *append-only* `001_skema_awal_desa_dan_pengguna.sql`, `002_skema_produk_dan_kurasi.sql`, dan `003_skema_pesanan_dan_bagi_hasil.sql`.
  - Seeder data awal realistis Kabupaten Polewali Mandar (`001_data_awal_polman.sql`).
  - Lapisan Core MVC PHP 8.x murni (`Env`, `Database`, `Session`, `Csrf`, `Auth`, `ImageCompressor`, `WhatsAppHelper`, `Helpers`, `Controller`, `Router`).
- **Pendaftaran Desa Baru, Autentikasi Multi-Peran & Isolasi `desa_id` (`Issue #2`)**:
  - Panel Super Admin Kabupaten untuk mendaftarkan desa baru, nomor SK BUMDes, `kode_desa`, `slug` etalase desa, serta pembuatan akun Admin BUMDes.
  - Konfigurasi Awal Admin BUMDes (rekening/QRIS resmi desa, kontak WhatsApp, titik kumpul serah terima, persentase DP) dan aktivasi isolasi sesi `desa_id`.
  - Autentikasi multi-peran (`super_admin`, `admin_bumdes`, `warga`, `pembeli`) beserta registrasi mandiri warga terikat desa aktif.
- **Input Produk Warga Dinamis, Kompresi Foto & Kurasi Margin BUMDes (`Issue #3`)**:
  - Formulir pengajuan hasil tani & ternak warga (`Stok Siap` dan `Pre-Order Panen`) dengan satuan dinamis (`kg`, `ikat`, `karung`, `tandan`, `ekor`, `bobot_hidup`), atribut wajib ternak, dan estimasi tanggal panen.
  - Kompresi foto unggahan otomatis berbasis GD PHP dan pencatatan log/tautan Notifikasi WhatsApp ke Admin BUMDes & Warga.
  - Panel Kurasi Admin BUMDes untuk meminta revisi (`perlu_revisi`) atau menyetujui penayangan (`tayang`) disertai penetapan `margin_bumdes`.
- **Portal Katalog Polman, Checkout Anti-Double-Booking, Pembayaran & Buku Kas Bagi Hasil (`Issue #4`)**:
  - Portal Katalog Kabupaten Polewali Mandar dengan filter desa, kecamatan, kategori, satuan, dan status penawaran, serta Etalase Resmi masing-masing BUMDes Desa.
  - Mekanisme Checkout dengan transaksi atomik & *Row Locking* (`SELECT ... FOR UPDATE`) serta pelepasan otomatis stok pesanan kedaluwarsa.
  - Dukungan 3 skema pembayaran realistis: **DP Ternak / Pre-Order**, **QRIS / Transfer Resmi BUMDes**, dan **COD Lokal**.
  - Alur serah terima (Titik Kumpul BUMDes, Kurir Desa, Kandang Warga), mediasi kendala, penguncian permanen transaksi `selesai` (*no hard delete*), serta Pemisahan Dana Otomatis (**Hak Bersih Warga** & **Margin Jasa Kelola BUMDes**) ke Buku Kas Transparan.
  - Design System CSS modern bertema Zamrud Agrikultur (`public/css/style.css`) dan interaksi Vanilla JS responsif mobile-first (`public/js/app.js`).
