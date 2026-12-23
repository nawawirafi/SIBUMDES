---
name: NaRa Flow v3.0 — Fitur & Tugas
about: Template spesifikasi fitur atau peningkatan UI/UX berbasis NaRa Flow v3.0 (1 Issue · 1 Branch · 1 PR)
title: "[FEAT] "
labels: ["enhancement"]
assignees: ""
---

## 1. Tujuan & Kebutuhan Pengguna
<!-- Jelaskan masalah yang ingin diselesaikan, peran pengguna yang terdampak, dan hasil akhir yang ingin dicapai. -->


---

## 2. Ruang Lingkup & Rencana Branch
- **Rencana Nama Branch**: `feat/issue-<X>-<deskripsi-singkat>`

### In-Scope (Termasuk Dikerjakan)
- 
- 

### Out-of-Scope (Tidak Termasuk)
- 

---

## 3. Spesifikasi UI/UX & Pengalaman Pengguna
- [ ] **Mobile-First & Responsif**: Tampil rapi mulai dari layar ponsel (`360px`), tablet (`768px`), hingga desktop (`1280px+`) dengan area sentuh minimal `44x44px`.
- [ ] **Konsistensi Design System**: Mengikuti token warna, tipografi, spasi, dan gaya komponen proyek (`docs/UI_UX_GUIDELINES.md`).
- [ ] **Kelengkapan UX State**: Memiliki *Empty State* informatif (bila data kosong), *Badge Status* yang jelas, *Toast/Flash Feedback*, label form eksplisit, dan retensi isian (*old input*) saat validasi gagal.
- [ ] *Tidak menyentuh antarmuka (perubahan murni backend / konfigurasi / dokumentasi).*

---

## 4. Dampak Database & Aturan Bisnis / Isolasi Akses
- [ ] Selaras dengan `RULES.md` proyek SIBUMDES Polewali Mandar.
- [ ] **Database**: Tidak ada perubahan skema / Menggunakan file migrasi *append-only* baru bernomor urut berikutnya di `database/migrations/` *(dilarang mengubah migrasi lama)*.
- [ ] **Isolasi Hak Akses**: Setiap aksi baca/ubah/verifikasi/hapus difilter ketat berdasarkan `desa_id` dari sesi server (bukan dari parameter URL/input form).
- [ ] Aturan bisnis spesifik terkait Issue ini:
  - 

---

## 5. Acceptance Criteria
- [ ] **Happy Path**: 
- [ ] **Skenario Gagal / Edge Case**: 
- [ ] **Kualitas UI/UX**: Antarmuka bersih, responsif, kontras mudah dibaca, dan ramah pengguna.
- [ ] **Keamanan**: Validasi server-side, *prepared statements*, *XSS escaping*, proteksi CSRF, dan bebas `.env`/kredensial.
- [ ] **Kebersihan Kode & CI**: Bebas sisa debug (`var_dump`/`print_r`/`dd`/`console.log`), lolos lint sintaks, dan pipeline CI hijau.
