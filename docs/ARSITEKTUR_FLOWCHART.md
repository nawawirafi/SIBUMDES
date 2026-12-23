# Dokumentasi Arsitektur & Flowchart SIBUMDES Kabupaten Polewali Mandar

Dokumen ini memetakan spesifikasi **`Flowchart Sistem Penjualan Tani & Ternak Multi-Desa BUMDes Polman.pdf`** ke dalam modul teknis aplikasi **SIBUMDES**.

---

## 1. Ringkasan Arsitektur Multi-Tenant

Platform **SIBUMDES** menyatukan seluruh desa di Kabupaten Polewali Mandar dalam satu portal terpusat namun tetap mengisolasi ruang kerja operasional setiap desa melalui identitas **`desa_id`**:
- **Super Admin Kabupaten (`super_admin`)**: Mendaftarkan desa baru, memvalidasi nomor SK BUMDes, membuat identitas `kode_desa` & `slug` etalase desa, membuat akun Admin BUMDes, serta memantau statistik agregat tingkat kabupaten.
- **Admin BUMDes (`admin_bumdes`)**: Mengatur rekening/QRIS resmi desa, kontak WhatsApp, dan titik kumpul serah terima; melakukan kurasi produk warga & penetapan margin jasa kelola BUMDes; memverifikasi pembayaran; memediasi kendala; serta mengelola Buku Kas & pencairan bagi hasil warga di desanya sendiri.
- **Warga Petani / Peternak (`warga`)**: Mengajukan produk Stok Siap atau Pre-Order Panen dengan satuan dinamis, merevisi pengajuan sesuai catatan kurasi BUMDes, menyiapkan pesanan berstatus `diproses_bumdes`, dan memantau transparansi hak bersih warga.
- **Pembeli (`pembeli` / Publik)**: Menelusuri portal Kabupaten Polewali Mandar maupun etalase masing-masing desa, melakukan pemesanan dengan proteksi anti-double-booking, mengonfirmasi pembayaran (DP Ternak/PO, QRIS/Transfer, COD Lokal), serta mengonfirmasi penerimaan barang atau meminta mediasi BUMDes.

---

## 2. Empat Alur Utama Sistem

### Alur 1 — Pendaftaran Desa Baru & Isolasi Data
1. Super Admin masuk ke dashboard tingkat Kabupaten Polewali Mandar.
2. Super Admin mengisi data profil desa, kecamatan, nama BUMDes, nomor SK BUMDes, serta akun awal Admin BUMDes.
3. Sistem menghasilkan `kode_desa` unik (mis. `PLM-CMP-001`), `slug` etalase desa, dan `desa_id`.
4. Admin BUMDes masuk dan melengkapi konfigurasi awal: rekening/QRIS resmi desa, nomor WhatsApp operasional, dan lokasi titik kumpul serah terima.
5. Sistem mengaktifkan status isolasi operasional desa (`status_isolasi = 'aktif'`) dan mengunci seluruh query operasional berbasis `$_SESSION['pengguna']['desa_id']`.

### Alur 2 — Input, Kurasi & Verifikasi Produk Warga
1. Warga masuk dan memilih jenis penawaran: **Stok Siap** (`stok_siap`) atau **Pre-Order Panen** (`pre_order`).
2. Warga mengisi nama produk, kategori (`tani`/`ternak`), satuan dinamis (`kg`, `ikat`, `karung`, `tandan`, `ekor`, `bobot_hidup`), dan harga dasar warga:
   - Khusus **Ternak**: wajib mengisi ras, umur, jenis kelamin, berat hidup (kg), dan status kesehatan.
   - Khusus **Tani Pre-Order**: wajib mengisi estimasi tanggal panen.
3. Sistem mengompres foto produk secara otomatis (GD PHP), menyimpan produk berstatus `menunggu_verifikasi` dengan `desa_id` dari sesi warga, dan membuat notifikasi WhatsApp ke Admin BUMDes.
4. Admin BUMDes memeriksa keabsahan fisik & kewajaran harga:
   - **Tidak Valid**: Admin memberi catatan revisi -> status `perlu_revisi` -> notifikasi WA ke warga untuk memperbaiki pengajuan.
   - **Valid**: Admin menetapkan `margin_bumdes` -> sistem menghitung `harga_tayang = harga_dasar_warga + margin_bumdes` -> status `tayang` di etalase desa dan portal Kabupaten Polewali Mandar.

### Alur 3 — Pemesanan, Anti-Double-Booking & Pembayaran
1. Pembeli memfilter katalog berdasarkan desa, kecamatan, kategori, satuan, dan jenis penawaran, lalu memilih jumlah serta metode serah terima (`ambil_titik_kumpul`, `kurir_desa`, atau `ambil_kandang`).
2. Saat Checkout ditekan, sistem membuka transaksi database dan menjalankan **Row Locking (`SELECT ... FOR UPDATE`)** pada baris produk terkait (sekaligus melepaskan stok dari pesanan kedaluwarsa yang melewati batas waktu bayar):
   - Jika stok habis atau sedang dikunci pembeli lain: batalkan transaksi dan tampilkan peringatan ramah.
   - Jika stok mencukupi: kurangi `stok_tersedia`, tambahkan `stok_terkunci`, dan simpan pesanan berstatus `menunggu_bayar`.
3. Pembeli menyelesaikan instruksi pembayaran sesuai skema yang dipilih (**DP Ternak / Pre-Order**, **QRIS / Transfer Resmi BUMDes**, atau **COD Lokal**).
4. Admin BUMDes memverifikasi pembayaran:
   - **Tidak Lunas / Kedaluwarsa**: pesanan `dibatalkan` dan kunci stok dilepas kembali ke `stok_tersedia`.
   - **Terkonfirmasi / COD Valid**: status menjadi `diproses_bumdes`, disertai notifikasi WhatsApp otomatis ke Admin BUMDes dan Warga pemasok.

### Alur 4 — Serah Terima, Penyelesaian & Laporan Bagi Hasil
1. Warga menyiapkan komoditas panen atau ternak untuk pesanan `diproses_bumdes`, lalu status diperbarui ke `siap_serah_terima` saat siap diserahkan melalui titik kumpul, kurir desa, atau kandang warga.
2. Pembeli melakukan konfirmasi penerimaan:
   - Bila ada ketidaksesuaian, pembeli mengajukan kendala (`mediasi_kendala`) untuk dimediasi Admin BUMDes.
   - Bila barang sesuai & diterima, transaksi dikunci permanen sebagai `selesai` (`dikunci_selesai = 1`, tidak dapat diubah atau dihapus).
3. Sistem secara otomatis memisahkan **Hak Bersih Warga** dan **Margin Jasa Kelola BUMDes**, mencatatnya ke **`buku_kas_bumdes`**, dan menyediakan pelacakan pencairan hak warga secara transparan.
