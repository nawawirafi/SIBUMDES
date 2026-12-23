# RULES.md — Pedoman Kerja, Standar UI/UX, Quality Gate & Guardrails Agen AI

> **Proyek: SIBUMDES Kabupaten Polewali Mandar | Model Kerja: NaRa Flow v3.0 (1 Issue · 1 Branch · 1 PR) | Tools: Google Antigravity + GitHub**

## 1. Identitas Model Kerja
- **Nama Model Kerja**: **NaRa Flow v3.0** (*Nawawi Rafi Flow*)
- **Prinsip Utama**: Solo Issue-to-PR (**1 Issue · 1 Branch · 1 PR**)
- **Alur 5 Fase**:
  `1. Spec, UI/UX Plan & Issue` -> `2. Branch & Eksekusi di Antigravity` -> `3. Quality Gate, Audit UI/UX & Isolasi Akses` -> `4. GitHub CI/CD & PR` -> `5. Release, CHANGELOG & Cleanup`
- **Tools Utama**: **Google Antigravity + GitHub (`https://github.com/nawawirafi/SIBUMDES`)**

---

## 2. Konvensi Branch & Commit

### A. Branch Naming Convention
Setiap tugas wajib dikerjakan pada branch terpisah dari `main` dengan format `<tipe>/issue-<X>-<deskripsi-singkat>` (huruf kecil, dipisah tanda hubung):
- `feat/issue-X-...` — Penambahan fitur baru
- `ui/issue-X-...` — Peningkatan antarmuka, tata letak responsif, atau komponen UX
- `fix/issue-X-...` — Perbaikan bug, validasi, atau celah keamanan
- `docs/issue-X-...` — Pembaruan dokumentasi atau panduan
- `refactor/issue-X-...` — Refaktorisasi kode tanpa mengubah perilaku fungsional
- `chore/issue-X-...` — Pemeliharaan konfigurasi, CI/CD, atau rilis

### B. Conventional Commits
Semua pesan commit wajib mengikuti format **Conventional Commits**:
```text
<tipe>: <ringkasan singkat dalam Bahasa Indonesia> (closes #X)
```
Prefiks yang didukung: `feat:`, `ui:`, `fix:`, `docs:`, `refactor:`, `chore:`.  
Cantumkan `closes #X` pada pesan commit dan deskripsi Pull Request agar Issue tertutup otomatis saat PR digabungkan melalui **Squash and merge**.

---

## 3. Standar Wajib UI/UX Modern, Menarik & User-Friendly

Setiap halaman dan komponen di **SIBUMDES** wajib memenuhi standar pengalaman pengguna berikut (rincian teknis tersedia di [`docs/UI_UX_GUIDELINES.md`](./docs/UI_UX_GUIDELINES.md)):

1. **Design System Terpusat (`CSS Custom Properties`)**:
   - Gunakan token desain konsisten pada `:root` untuk palet warna zamrud agrikultur (`#0f766e`) dan emas panen (`#d97706`), permukaan latar bersih, teks kontras tinggi, dan status semantik (`sukses`/`peringatan`/`bahaya`/`info`).
2. **Desain Mobile-First & Responsif Penuh**:
   - Antarmuka wajib tampil proporsional, bebas elemen bertumpuk atau scroll horizontal liar mulai dari layar ponsel (`360px`), tablet (`768px`), hingga desktop lebar (`1280px+`).
   - Area sentuh tombol, tautan aksi, dan navigasi minimal `44x44px`, dengan ukuran teks input minimal `16px`.
3. **Kemudahan Formulir & Pencegahan Kesalahan**:
   - Setiap input wajib memiliki `<label>` eksplisit di atasnya, petunjuk pengisian singkat, pesan error ramah pengguna tepat di dekat kolom terkait, serta mempertahankan isian yang sudah benar (*old input retention*) saat validasi gagal.
4. **Kelengkapan Visual State & Umpan Balik Interaktif**:
   - Sediakan **Empty State** informatif disertai tombol aksi (*Call-to-Action*) saat tabel/daftar masih kosong.
   - Sediakan **Badge/Pill Status** berwarna kontras untuk membedakan status kurasi produk maupun transaksi secara instan.
   - Sediakan **Notifikasi/Toast** setelah aksi berhasil atau gagal, serta **Dialog Konfirmasi** yang jelas sebelum aksi sensitif.
5. **Aksesibilitas & Kecepatan Muat**:
   - Gunakan HTML5 semantik (`<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<footer>`), kontras teks minimal standar WCAG AA (`4.5:1`), atribut `alt` pada gambar, `aria-label` pada tombol ikon, dan `loading="lazy"` pada gambar katalog.

---

## 4. Standar Skema Database & Isolasi Hak Akses

1. **Migrasi Append-Only**: Perubahan skema database wajib dikelola menggunakan file migrasi bernomor urut (`001_...sql`, `002_...sql`, dst.) di `database/migrations/` dan data awal di `database/seeders/`. **Dilarang keras mengedit atau menimpa file migrasi lama.**
2. **Isolasi Akses Berbasis Sesi Server (`desa_id`)**: Setiap query baca, ubah, verifikasi kurasi, verifikasi pembayaran, maupun laporan kas yang terikat desa/kepemilikan wajib mengambil `desa_id` dan `id` pengguna langsung dari **`$_SESSION` server**, bukan dari parameter URL (`GET`) atau input form (`POST`).
3. **Perlindungan Jejak Audit**: Data transaksi atau catatan buku kas yang sudah berstatus final (`selesai`) dikunci permanen (`dikunci_selesai = 1`) dan dilarang dihapus permanen (*no hard delete*).

---

## 5. Quality Gate Wajib v3.0 Sebelum Pull Request

1. **Fungsional & Sintaks**:
   - Skenario normal (*happy path*) dan skenario gagal (*edge case*, input kosong/tidak valid, stok habis/terkunci, akses lintas desa ditolak) berjalan sesuai *Acceptance Criteria*.
   - Seluruh kode lolos pemeriksa sintaks (`php -l`) dan bebas error.
2. **Keamanan Aplikasi**:
   - Validasi *server-side* diterapkan penuh pada seluruh input.
   - Seluruh query berparameter menggunakan *Prepared Statements* PDO (anti SQL Injection).
   - Output dinamis ke HTML menerapkan *XSS escaping* (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
   - Seluruh form dan aksi mutasi data dilindungi validasi token **CSRF**.
   - Bebas kredensial, API key, password, atau file `.env` di kode maupun staging Git.
3. **Kelayakan UI/UX**:
   - Tampilan konsisten dengan Design System, responsif di mobile & desktop, memiliki *empty state*, umpan balik aksi jelas, dan kontras teks nyaman dibaca.
4. **Kebersihan Kode & Ruang Lingkup**:
   - Seluruh sisa kode debug (`var_dump()`, `print_r()`, `dd()`, `die()`, `console.log()`, dll.) telah dihapus.
   - `git status` dan `git diff` telah ditinjau agar perubahan murni berada di dalam *In-Scope* Issue aktif.

---

## 6. Guardrails Agen AI

1. **Lindungi Konfigurasi Sensitif**: Dilarang membaca untuk dipublikasikan, mengedit, menimpa, atau menghapus `.env` maupun file kredensial lokal.
2. **Hormati Riwayat Migrasi**: Dilarang mengedit, mengganti nama, atau menimpa skrip migrasi database yang sudah ada; selalu buat file migrasi baru bernomor urut berikutnya.
3. **Tanpa Dependensi Eksternal Tanpa Izin**: Dilarang menambahkan package, library, atau framework CSS/JS eksternal (Composer/NPM/CDN) tanpa persetujuan eksplisit pemilik proyek.
4. **Disiplin `1 Issue · 1 Branch` & Kendali Git**: Jangan mencampur cakupan lintas Issue dalam satu branch fitur.

---

## 7. Definition of Done (DoD) — Laporan Wajib Akhir Sesi

Di setiap akhir sesi pengerjaan, wajib menyajikan laporan DoD terstruktur yang memuat:
1. **Daftar File yang Diubah / Dibuat**: Rincian file beserta ringkasan perubahannya.
2. **Dampak Database / Konfigurasi**: Daftar file migrasi atau seeder baru yang perlu dijalankan.
3. **Analisis Keamanan & Isolasi Akses**: Ringkasan proteksi validasi, CSRF/XSS/SQLi, dan batas isolasi `desa_id`.
4. **Ringkasan Peningkatan UI/UX**: Penjelasan aspek visual, responsivitas, dan *UX states* yang diterapkan.
5. **Langkah Uji Manual**: Panduan langkah demi langkah untuk menguji *happy path*, skenario gagal, tampilan responsif, dan batas akses di lokal.

---

## 8. Konteks Spesifik Proyek SIBUMDES Polewali Mandar

- **Nama & Tujuan Proyek**: **SIBUMDES Polewali Mandar** — Platform Terpadu Penjualan Hasil Tani & Ternak Multi-Desa Berbasis BUMDes untuk seluruh desa di Kabupaten Polewali Mandar dengan arsitektur multi-tenant (`desa_id`), kurasi kualitas oleh BUMDes, anti-double-booking stok, dan laporan bagi hasil transparan bagi warga desa.
- **Tech Stack & Arsitektur**: PHP 8.x MVC Murni (`app/Core/`, `app/Controllers/`, `app/Models/`, `views/`, `public/`) tanpa framework eksternal, Semantic HTML5, Modern CSS3 (Design Tokens, Grid, Flexbox), Vanilla JS (ES6+), dan MySQL / MariaDB InnoDB (dengan dukungan driver PDO kompatibel SQLite untuk pratinjau cepat).
- **Identitas Visual & Tema UI/UX**: Zamrud Agrikultur Segar (`#0f766e`) berpadu Aksen Emas Panen Mandar (`#d97706`), permukaan kartu bersih berlapis lembut, tipografi modern kontras tinggi, ramah digunakan petani, peternak, pengelola BUMDes, maupun pembeli umum di ponsel.
- **Konvensi Skema & Bahasa**: Primary Key `id`, nama tabel dan kolom `snake_case` Bahasa Indonesia (`desa`, `pengguna`, `produk`, `pesanan`, `buku_kas_bumdes`, `log_notifikasi_wa`), serta seluruh komentar kode, label UI, dan pesan validasi menggunakan Bahasa Indonesia yang sopan dan jelas.
- **Aturan Bisnis & Isolasi Akses Spesifik**:
  1. **Isolasi Multi-Tenant `desa_id`**: Super Admin Kabupaten mendaftarkan desa + SK BUMDes + akun Admin BUMDes. Admin BUMDes wajib melengkapi konfigurasi rekening/QRIS, WhatsApp, dan titik kumpul untuk mengaktifkan operasional desa. Seluruh aksi `admin_bumdes` dan `warga` difilter mutlak oleh `$_SESSION['pengguna']['desa_id']`.
  2. **Kurasi Kualitas & Satuan Dinamis**: Warga mengajukan produk (`stok_siap` atau `pre_order`) dengan satuan dinamis (`kg`, `ikat`, `karung`, `tandan`, `ekor`, `bobot_hidup`), kompresi foto otomatis, atribut wajib ternak (ras, umur, kelamin, berat, kesehatan) atau estimasi panen tani PO. Status awal `menunggu_verifikasi`; Admin BUMDes dapat meminta revisi (`perlu_revisi` + catatan + WA) atau menetapkan `margin_bumdes` hingga status `tayang`.
  3. **Anti-Double-Booking (`Row Locking`) & Skema Pembayaran**: Checkout menjalankan `SELECT ... FOR UPDATE` di dalam transaksi database untuk mengunci stok sementara (`menunggu_bayar`), mendukung skema **DP Ternak / Pre-Order**, **QRIS / Transfer Resmi BUMDes**, dan **COD Lokal**, serta melepas kunci stok otomatis bila pesanan dibatalkan/kedaluwarsa.
  4. **Serah Terima, Mediasi & Bagi Hasil Otomatis**: Mendukung serah terima di Titik Kumpul BUMDes, Kurir Desa/Ojek Lokal, atau Kandang Warga, disertai alur mediasi kendala. Saat transaksi dikonfirmasi `selesai`, status dikunci permanen (*no hard delete*) dan sistem otomatis memisahkan **Hak Bersih Warga** serta **Margin Jasa Kelola BUMDes** ke dalam `buku_kas_bumdes`.
