# Pedoman Standar UI/UX — SIBUMDES Polewali Mandar (NaRa Flow v3.0)

Dokumen ini menjadi acuan wajib agar seluruh halaman **SIBUMDES Kabupaten Polewali Mandar** tampil **modern, estetik, responsif, dan sangat mudah digunakan (*user-friendly*)** oleh petani, peternak, pengelola BUMDes, Super Admin Kabupaten, serta masyarakat pembeli tanpa bergantung pada framework CSS berat.

---

## 1. Fondasi Design Tokens (`public/css/style.css`)

SIBUMDES menggunakan palet **Zamrud Agrikultur & Emas Panen Mandar** dengan kontras WCAG AA (`>= 4.5:1`):

```css
:root {
  /* Palet Warna Utama — Zamrud Agrikultur & Emas Panen */
  --color-primary: #0f766e;
  --color-primary-hover: #115e59;
  --color-primary-dark: #134e4a;
  --color-primary-soft: #ccfbf1;
  --color-accent: #d97706;
  --color-accent-hover: #b45309;
  --color-accent-soft: #fef3c7;

  /* Permukaan & Teks */
  --color-bg: #f8fafc;
  --color-surface: #ffffff;
  --color-surface-muted: #f1f5f9;
  --color-border: #e2e8f0;
  --color-text: #0f172a;
  --color-text-muted: #475569;

  /* Warna Status Semantik */
  --color-success-bg: #dcfce7;
  --color-success-text: #166534;
  --color-warning-bg: #fef3c7;
  --color-warning-text: #92400e;
  --color-danger-bg: #fee2e2;
  --color-danger-text: #991b1b;
  --color-info-bg: #dbeafe;
  --color-info-text: #1e40af;

  /* Tipografi, Radius, Bayangan & Transisi */
  --font-sans: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  --radius-sm: 8px;
  --radius-md: 12px;
  --radius-lg: 16px;
  --radius-xl: 24px;
  --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.06);
  --shadow-md: 0 8px 24px rgba(15, 23, 42, 0.08);
  --shadow-lg: 0 16px 36px rgba(15, 23, 42, 0.12);
  --transition-fast: 180ms cubic-bezier(0.4, 0, 0.2, 1);
}
```

---

## 2. Prinsip Tata Letak & Responsivitas Mobile-First

1. **Breakpoint Terstandar**:
   - **Mobile (`360px` – `767px`)**: Tata letak 1 kolom rapi, drawer navigasi mobile mudah dijangkau ibu jari, tombol aksi penuh `>= 44px`, dan tabel keuangan/pesanan terbungkus wrapper responsif bebas pecah.
   - **Tablet (`768px` – `1023px`)**: Grid katalog dan metrik 2 kolom.
   - **Desktop (`1024px` – `1280px+`)**: Container terpusat (`max-width: 1240px`), grid katalog 3–4 kolom, panel ringkasan metrik 4 kolom, serta tata letak split-panel pada halaman detail produk & checkout.
2. **Ergonomi Sentuh & Keterbacaan**:
   - Tinggi minimal tombol, tautan navigasi, dan input adalah `44px`.
   - Ukuran font seluruh elemen `<input>`, `<select>`, dan `<textarea>` minimal `16px` (`1rem`) agar perangkat seluler tidak melakukan *auto-zoom* mendadak.

---

## 3. Standar Formulir Dinamis & Pencegahan Kesalahan

1. **Label Eksplisit & Petunjuk Kontekstual**: Setiap input wajib memiliki `<label for="...">` di atasnya, tanda bintang wajib (`*`), dan teks bantu singkat (contoh: rincian bobot ternak atau format nomor WhatsApp `08...` / `628...`).
2. **Interaksi Kondisional Cerdas**:
   - Saat warga memilih kategori **Ternak**, bagian atribut wajib ternak (*Ras, Umur, Jenis Kelamin, Berat Hidup, Status Kesehatan*) otomatis aktif dan ditandai wajib.
   - Saat warga memilih **Tani + Pre-Order Panen**, kolom *Estimasi Tanggal Panen* otomatis tampil dan wajib diisi.
   - Saat pembeli memilih skema **DP Ternak / Pre-Order**, kalkulator ringkasan checkout otomatis menampilkan rincian DP dan sisa pelunasan secara transparan.
3. **Retensi Isian (*Old Input Retention*)**: Bila validasi server gagal, seluruh isian sebelumnya tetap dipertahankan dengan aman (*escaped*) disertai pesan kesalahan spesifik di dekat kolom bermasalah.

---

## 4. Kelengkapan Visual States Wajib

- **Badge / Pill Status**:
  - `Menunggu Verifikasi` / `Menunggu Bayar`: kuning hangat (`--color-warning-bg` / `--color-warning-text`)
  - `Tayang` / `Selesai` / `Isolasi Aktif` / `Sudah Dicairkan`: hijau zamrud (`--color-success-bg` / `--color-success-text`)
  - `Diproses BUMDes` / `Siap Serah Terima`: biru informatif (`--color-info-bg` / `--color-info-text`)
  - `Perlu Revisi` / `Mediasi Kendala` / `Dibatalkan`: merah lembut (`--color-danger-bg` / `--color-danger-text`)
- **Empty State Estetik**: Ikon SVG ilustrasi ringan + judul ramah + deskripsi singkat + tombol CTA relevan.
- **Toast / Flash Feedback**: Notifikasi mengambang/banner jelas yang dapat ditutup setelah setiap aksi mutasi data, dilengkapi tombol cepat kirim WhatsApp bila sistem menghasilkan notifikasi WA ke Admin/Warga.
- **Dialog Konfirmasi Aksi Sensitif**: Konfirmasi eksplisit sebelum membatalkan pesanan, meminta revisi kurasi, atau mengunci penyelesaian transaksi final.
