---
name: NaRa Flow v3.0 — Laporan Bug & Celah Keamanan/UI
about: Template pelaporan bug fungsional, kerusakan tampilan UI/UX, atau temuan keamanan/isolasi akses (1 Issue · 1 Branch · 1 PR)
title: "[BUG] "
labels: ["bug"]
assignees: ""
---

## 1. Deskripsi Masalah
<!-- Jelaskan kesalahan logika, tampilan rusak, atau celah akses yang ditemukan. -->


## 2. Kategori Dampak
- [ ] Fungsional / Logika Bisnis
- [ ] Tampilan UI/UX / Responsivitas Mobile-Desktop
- [ ] **Kritis — Keamanan (SQLi, XSS, CSRF) / Pelanggaran Isolasi Hak Akses `desa_id`**

---

## 3. Langkah Reproduksi
1. Masuk / akses sebagai peran: `...`
2. Buka halaman atau jalankan aksi: `...`
3. Masukkan data / ubah ukuran layar: `...`
4. Amati hasil yang muncul.

## 4. Hasil Aktual vs Hasil yang Diharapkan
- **Hasil Aktual**: 
- **Hasil yang Diharapkan**: 

---

## 5. Ruang Lingkup Perbaikan & Acceptance Criteria
- **Rencana Nama Branch**: `fix/issue-<X>-<deskripsi-singkat>`
- [ ] Masalah utama teratasi tanpa menimbulkan regresi pada fitur lain.
- [ ] Skenario batas (*edge case*) dan uji isolasi hak akses `desa_id` telah diverifikasi ulang.
- [ ] Bebas sisa fungsi debug dan lolos pemeriksaan CI (`ci-check.yml`).
