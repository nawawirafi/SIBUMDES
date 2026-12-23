## Ringkasan Perubahan (Definition of Done)
<!-- Jelaskan secara ringkas solusi fungsional, keamanan, atau peningkatan UI/UX pada Pull Request ini. -->

- 
- 

**Daftar File Utama yang Diubah / Dibuat:**
- 

**Dampak Database / Konfigurasi:**
- Tidak ada dampak database/konfigurasi *(atau sebutkan file migrasi/seeder baru yang ditambahkan tanpa mengubah migrasi lama)*

---

## Referensi Issue
<!-- Wajib isi nomor Issue agar otomatis tertutup saat Pull Request di-merge ke main. -->

closes #

---

## Cara Uji Lokal
<!-- Jelaskan langkah uji manual untuk memverifikasi happy path, skenario gagal, tampilan responsif, dan batas hak akses. -->

1. 
2. 
3. 

---

## Checklist Quality Gate NaRa Flow v3.0

### 1. Fungsional & Ruang Lingkup
- [ ] Skenario *happy path* berjalan sesuai seluruh *Acceptance Criteria* pada Issue.
- [ ] Skenario gagal / *edge case* & input tidak valid ditangani dengan pesan berbahasa Indonesia yang jelas.
- [ ] `git status`, `git diff`, dan tab *Files Changed* telah ditinjau agar perubahan fokus pada **1 Issue**.

### 2. Keamanan & Isolasi Hak Akses
- [ ] Validasi *server-side*, *prepared statements* (anti SQLi), *XSS escaping*, dan proteksi token **CSRF** telah diterapkan (bila berlaku).
- [ ] Filter hak akses/kepemilikan data menggunakan identitas `desa_id` & `pengguna_id` dari sesi server (bukan parameter URL/form) dan telah diuji silang antar peran/desa (bila berlaku).
- [ ] Bebas kredensial, password, token, API key, atau file `.env` di dalam kode maupun commit.

### 3. Standar UI/UX & Ramah Pengguna
- [ ] Tata letak rapi dan responsif (*mobile-first*: layar ponsel `360px`, tablet `768px`, hingga desktop `1280px+`) atau N/A bila perubahan non-UI.
- [ ] Formulir memiliki label jelas, mempertahankan isian lama (*old input*) saat validasi gagal, serta dilengkapi umpan balik (*toast/alert*), *status badge*, dan *empty state* yang baik (bila berlaku).

### 4. Kebersihan Kode, CI & Persiapan Merge
- [ ] Seluruh sisa debug (`var_dump()`, `print_r()`, `dd()`, `die()`, `console.log()`, dll.) telah dihapus.
- [ ] Tidak menambah package/framework eksternal tanpa izin dan tidak menimpa file migrasi lama.
- [ ] Pipeline GitHub Actions (`ci-check.yml`) berstatus **Hijau (Pass)**.
- [ ] Siap digabungkan ke `main` menggunakan **Squash and merge**, perbarui `CHANGELOG.md` bila rilis, dan hapus branch fitur setelah merge.
