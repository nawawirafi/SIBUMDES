# SIBUMDES Kabupaten Polewali Mandar

**Sistem Informasi Penjualan Hasil Tani & Ternak Multi-Desa Berbasis BUMDes — Kabupaten Polewali Mandar**

[![Model Kerja: NaRa Flow v3.0](https://img.shields.io/badge/Model%20Kerja-NaRa%20Flow%20v3.0-0f766e)](./RULES.md)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B%20MVC%20Murni-1e40af)](./public/index.php)
[![Release v1.0.0](https://img.shields.io/badge/Rilis-v1.0.0-d97706)](./CHANGELOG.md)

Platform terpadu pemasaran hasil pertanian dan peternakan seluruh desa di **Kabupaten Polewali Mandar** dengan arsitektur **Multi-Tenant (`desa_id`)**, **Kurasi Kualitas & Penetapan Margin BUMDes**, **Penguncian Stok Anti-Double-Booking (`Row Locking`)**, serta **Laporan Buku Kas & Bagi Hasil Warga Transparan**.

---

## 1. Empat Titik Kontrol Utama Arsitektur

| No | Titik Kontrol | Fungsi Keamanan & Operasional Desa |
| :-: | :--- | :--- |
| **1** | **Isolasi Multi-Tenant `desa_id`** | Setiap query baca, ubah, kurasi, verifikasi bayar, dan buku kas pada peran `admin_bumdes` maupun `warga` difilter mutlak dari `$_SESSION['pengguna']['desa_id']` di server. |
| **2** | **Kurasi Fisik & Margin BUMDes** | Produk warga wajib berstatus awal `menunggu_verifikasi`, dikompres fotonya secara otomatis, diperiksa fisik & kesehatannya oleh Admin BUMDes (`perlu_revisi` atau `tayang` + `margin_bumdes`). |
| **3** | **Penguncian Stok (`Row Locking`)** | Checkout dieksekusi di dalam transaksi database dengan `SELECT ... FOR UPDATE` untuk mencegah *double-booking* stok terbatas (mis. 1 ekor sapi kurban) serta melepas kunci otomatis saat batal/kedaluwarsa. |
| **4** | **Pemisahan Margin & Buku Kas Otomatis** | Saat pembeli mengonfirmasi barang diterima (`selesai`, terkunci permanen / *no hard delete*), sistem otomatis memisahkan **Hak Bersih Warga** dan **Margin Jasa Kelola BUMDes** ke `buku_kas_bumdes`. |

---

## 2. Struktur Direktori Proyek

```text
SIBUMDES/
├── .github/
│   ├── ISSUE_TEMPLATE/             # Template Issue Fitur & Bug NaRa Flow v3.0
│   ├── workflows/ci-check.yml      # CI Quality Gate: proteksi .env, php -l, scan debug
│   └── pull_request_template.md    # Checklist Quality Gate Pull Request v3.0
├── app/
│   ├── Controllers/                # Auth, SuperAdmin, Bumdes, Warga, Katalog, Pesanan
│   ├── Core/                       # Env, Database, Session, Csrf, Auth, Router, Helpers, WA, GD
│   └── Models/                     # Desa, Pengguna, Produk, Pesanan, BukuKas, NotifikasiWa
├── database/
│   ├── migrations/                 # Skema SQL append-only (001 s/d 003)
│   └── seeders/                    # Data awal realistis desa & produk Polewali Mandar
├── docs/
│   ├── ARSITEKTUR_FLOWCHART.md     # Pemetaan 4 alur Flowchart SIBUMDES Polman
│   └── UI_UX_GUIDELINES.md         # Standar Design System Zamrud Agrikultur & UX
├── public/
│   ├── css/style.css               # Design Tokens CSS3 & tata letak responsif 360px-1280px+
│   ├── js/app.js                   # Interaksi Vanilla JS (kalkulator DP, form dinamis, modal)
│   ├── uploads/                    # Direktori unggahan foto produk & bukti bayar terkompresi
│   └── index.php                   # Front Controller utama aplikasi
├── views/                          # Template tampilan HTML5 semantik bebas XSS
├── .env.example                    # Contoh konfigurasi lingkungan lokal
├── CHANGELOG.md                    # Riwayat rilis versi (Keep a Changelog + SemVer)
├── README.md                       # Panduan instalasi & operasional
└── RULES.md                        # Pedoman kerja, keamanan, dan aturan bisnis NaRa Flow v3.0
```

---

## 3. Panduan Instalasi & Menjalankan di Lokal

### Prasyarat
- **PHP 8.1 / 8.2+** dengan ekstensi `pdo_mysql`, `gd`, `fileinfo`, dan `mbstring` (misal melalui Laragon / XAMPP / PHP CLI).
- **MySQL 8.0+ / MariaDB 10.4+** (mesin `InnoDB`).

### Langkah Instalasi
1. **Clone Repositori**:
   ```bash
   git clone https://github.com/nawawirafi/SIBUMDES.git
   cd SIBUMDES
   ```
2. **Siapkan File `.env`**:
   Salin `.env.example` menjadi `.env` dan sesuaikan konfigurasi database lokal Anda:
   ```bash
   cp .env.example .env
   ```
3. **Buat Database & Jalankan Migrasi Berurutan**:
   Buat database `sibumdes_polman` di MySQL/MariaDB, lalu impor file migrasi *append-only* dan seeder secara berurutan:
   ```bash
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS sibumdes_polman CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p sibumdes_polman < database/migrations/001_skema_awal_desa_dan_pengguna.sql
   mysql -u root -p sibumdes_polman < database/migrations/002_skema_produk_dan_kurasi.sql
   mysql -u root -p sibumdes_polman < database/migrations/003_skema_pesanan_dan_bagi_hasil.sql
   mysql -u root -p sibumdes_polman < database/seeders/001_data_awal_polman.sql
   ```
4. **Jalankan Server Aplikasi**:
   ```bash
   php -S localhost:8000 -t public
   ```
   *(Atau di Windows cukup klik dua kali **`jalankan-lokal.bat`**. Jika belum menjalankan server MySQL lokal, Anda juga dapat mengubah `DB_CONNECTION=sqlite` pada file `.env` — sistem akan menginisialisasi skema dan data awal Polewali Mandar secara otomatis!)*

   Buka `http://localhost:8000` di peramban Anda.

---

## 4. Akun Demo Pengujian Multi-Peran (Seeder Lokal)

Seluruh akun demo di bawah menggunakan kata sandi uji lokal: **`password`** *(tersedia juga tombol isi cepat di halaman Masuk)*:

| Peran Sistem | Nama Pengguna & Desa | Email Login | Fokus Pengujian |
| :--- | :--- | :--- | :--- |
| **Super Admin Kabupaten** | Pengelola Kab. Polman | `superadmin@sibumdes-polman.id` | Pendaftaran desa baru, SK BUMDes, akun Admin BUMDes & pantauan kabupaten |
| **Admin BUMDes (`desa_id #1`)** | BUMDes Bumiayu (Wonomulyo) | `admin.bumiayu@sibumdes-polman.id` | Kurasi produk Bumiayu, margin, verifikasi bayar, mediasi & buku kas |
| **Admin BUMDes (`desa_id #2`)** | BUMDes Bonde (Campalagian) | `admin.bonde@sibumdes-polman.id` | Uji silang isolasi `desa_id` (terpisah penuh dari data Desa Bumiayu) |
| **Admin BUMDes (`desa_id #3`)** | BUMDes Riso (Tapango) | `admin.riso@sibumdes-polman.id` | Uji alur Konfigurasi Awal rekening/QRIS & aktivasi isolasi desa |
| **Warga Petani (`desa_id #1`)** | Pak Amiruddin (Bumiayu) | `amir.tani@warga-polman.id` | Input produk Stok Siap / Pre-Order, revisi kurasi & pantau bagi hasil |
| **Pembeli Umum** | Andi Tenri (Polewali) | `pembeli@warga-polman.id` | Filter katalog, checkout *row locking*, DP/QRIS/COD & konfirmasi selesai |

---

## 5. Disiplin Pengembangan (NaRa Flow v3.0)

Pengembangan lanjutan pada repositori ini wajib mematuhi prinsip **`1 Issue · 1 Branch · 1 PR`** sesuai [`RULES.md`](./RULES.md):
1. Buat Issue spesifikasi di GitHub menggunakan template NaRa Flow v3.0.
2. Buat branch fitur terpisah dari `main` (`feat/issue-X-...`, `ui/issue-X-...`, `fix/issue-X-...`).
3. Pastikan lolos seluruh Quality Gate v3.0 (isolasi sesi `desa_id`, Prepared Statements, XSS escaping, CSRF token, responsif mobile-first, bebas debug, dan CI `ci-check.yml` hijau).
4. Buka Pull Request dan gabungkan ke `main` dengan **Squash and merge**.
