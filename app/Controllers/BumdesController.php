<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\DesaModel;
use App\Models\NotifikasiWaModel;
use App\Models\ProdukModel;
use function App\Core\rupiah;

/**
 * Controller Panel Admin BUMDes Desa — Terisolasi Ketat Berbasis Sesi Server (desa_id).
 * Mengelola Konfigurasi Desa (Alur 1), Kurasi & Margin Produk (Alur 2),
 * Verifikasi Pembayaran & Mediasi (Alur 3–4), serta Buku Kas Bagi Hasil (Alur 4).
 */
final class BumdesController extends Controller
{
    public function dashboard(): void
    {
        $this->requireRole(['admin_bumdes']);
        $sessionDesaId = $this->requireSessionDesaId();

        $desaModel = new DesaModel();
        $desa = $desaModel->cariById($sessionDesaId);
        if ($desa === null) {
            Session::flash('bahaya', 'Data desa tidak ditemukan.');
            $this->redirect('beranda');
        }

        $produkModel = new ProdukModel();
        $statProduk = $produkModel->statistikProdukDesa($sessionDesaId);
        $antreanKurasi = $produkModel->daftarKurasiDesa($sessionDesaId, 'menunggu_verifikasi');

        $statKas = [
            'total_transaksi'    => 0.0,
            'total_hak_warga'    => 0.0,
            'total_margin'       => 0.0,
            'belum_dicairkan_rp' => 0.0,
        ];
        $statPesanan = [
            'menunggu_bayar'  => 0,
            'diproses_bumdes' => 0,
            'mediasi_kendala' => 0,
            'selesai'         => 0,
        ];

        if (class_exists(\App\Models\BukuKasModel::class)) {
            $kasModel = new \App\Models\BukuKasModel();
            $statKas = $kasModel->ringkasanDesa($sessionDesaId);
        }
        if (class_exists(\App\Models\PesananModel::class)) {
            $pesananModel = new \App\Models\PesananModel();
            $pesananModel->lepaskanKunciStokKedaluwarsa();
            $statPesanan = $pesananModel->statistikPesananDesa($sessionDesaId);
        }

        $waModel = new NotifikasiWaModel();
        $logWa = $waModel->terbaruByDesa($sessionDesaId, 6);

        $this->view('bumdes/dashboard', [
            'judul'         => 'Dashboard ' . $desa['nama_bumdes'],
            'desa'          => $desa,
            'statProduk'    => $statProduk,
            'statPesanan'   => $statPesanan,
            'statKas'       => $statKas,
            'antreanKurasi' => $antreanKurasi,
            'logWa'         => $logWa,
        ]);
    }

    public function formKonfigurasi(): void
    {
        $this->requireRole(['admin_bumdes']);
        $sessionDesaId = $this->requireSessionDesaId();

        $desaModel = new DesaModel();
        $desa = $desaModel->cariById($sessionDesaId);
        if ($desa === null) {
            Session::flash('bahaya', 'Identitas desa tidak ditemukan.');
            $this->redirect('beranda');
        }

        $this->view('bumdes/konfigurasi', [
            'judul' => 'Konfigurasi Rekening, QRIS & Titik Kumpul BUMDes',
            'desa'  => $desa,
        ]);
    }

    public function simpanKonfigurasi(): void
    {
        $this->requireRole(['admin_bumdes']);
        $this->verifyCsrf('bumdes/konfigurasi');
        $sessionDesaId = $this->requireSessionDesaId();

        $input = [
            'nama_bank'          => trim((string) ($_POST['nama_bank'] ?? '')),
            'nomor_rekening'     => trim((string) ($_POST['nomor_rekening'] ?? '')),
            'atas_nama_rekening' => trim((string) ($_POST['atas_nama_rekening'] ?? '')),
            'qris_info'          => trim((string) ($_POST['qris_info'] ?? '')),
            'kontak_whatsapp'    => trim((string) ($_POST['kontak_whatsapp'] ?? '')),
            'persen_dp_default'  => trim((string) ($_POST['persen_dp_default'] ?? '30')),
            'titik_kumpul'       => trim((string) ($_POST['titik_kumpul'] ?? '')),
            'alamat_kantor'      => trim((string) ($_POST['alamat_kantor'] ?? '')),
            'deskripsi_desa'     => trim((string) ($_POST['deskripsi_desa'] ?? '')),
        ];

        Session::saveOldInput($input);
        $errors = [];

        if ($input['nama_bank'] === '') {
            $errors['nama_bank'] = 'Nama bank resmi BUMDes wajib diisi.';
        }
        if ($input['nomor_rekening'] === '') {
            $errors['nomor_rekening'] = 'Nomor rekening resmi BUMDes wajib diisi.';
        }
        if ($input['atas_nama_rekening'] === '') {
            $errors['atas_nama_rekening'] = 'Nama pemilik rekening BUMDes wajib diisi.';
        }
        if ($input['qris_info'] === '') {
            $errors['qris_info'] = 'Identitas merchant QRIS resmi desa wajib diisi.';
        }

        $digitsWa = preg_replace('/\D+/', '', $input['kontak_whatsapp']) ?? '';
        if (strlen($digitsWa) < 10 || strlen($digitsWa) > 15) {
            $errors['kontak_whatsapp'] = 'Nomor WhatsApp resmi BUMDes harus 10–15 digit angka.';
        }

        $dp = filter_var($input['persen_dp_default'], FILTER_VALIDATE_INT);
        if ($dp === false || $dp < 10 || $dp > 80) {
            $errors['persen_dp_default'] = 'Persentase DP harus berada pada rentang 10% hingga 80%.';
        }

        if (mb_strlen($input['titik_kumpul']) < 5) {
            $errors['titik_kumpul'] = 'Lokasi titik kumpul resmi serah terima desa wajib diisi.';
        }
        if (mb_strlen($input['alamat_kantor']) < 5) {
            $errors['alamat_kantor'] = 'Alamat kantor BUMDes wajib diisi.';
        }

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::flash('bahaya', 'Konfigurasi BUMDes belum lengkap. Mohon periksa kolom yang ditandai.');
            $this->redirect('bumdes/konfigurasi');
        }

        $desaModel = new DesaModel();
        $desaModel->simpanKonfigurasiBumdes($sessionDesaId, [
            'deskripsi_desa'     => $input['deskripsi_desa'] !== '' ? $input['deskripsi_desa'] : null,
            'nama_bank'          => $input['nama_bank'],
            'nomor_rekening'     => $input['nomor_rekening'],
            'atas_nama_rekening' => $input['atas_nama_rekening'],
            'qris_info'          => $input['qris_info'],
            'kontak_whatsapp'    => $input['kontak_whatsapp'],
            'titik_kumpul'       => $input['titik_kumpul'],
            'alamat_kantor'      => $input['alamat_kantor'],
            'persen_dp_default'  => (int) $dp,
        ]);

        $desaTerbaru = $desaModel->cariById($sessionDesaId);
        if ($desaTerbaru !== null) {
            Auth::refreshDesaMeta(
                (string) $desaTerbaru['nama_desa'],
                (string) $desaTerbaru['nama_bumdes'],
                (string) $desaTerbaru['slug'],
                (string) $desaTerbaru['status_isolasi']
            );
        }

        Session::clearOldInput();
        Session::flash('sukses', 'Konfigurasi BUMDes tersimpan dan Isolasi Data desa_id #' . $sessionDesaId . ' telah AKTIF! Desa siap menerima input produk warga.');
        $this->redirect('bumdes/dashboard');
    }

    public function daftarKurasi(): void
    {
        $this->requireRole(['admin_bumdes']);
        $sessionDesaId = $this->requireSessionDesaId();

        $statusFilter = isset($_GET['status']) ? trim((string) $_GET['status']) : '';
        $allowed = ['menunggu_verifikasi', 'perlu_revisi', 'tayang', 'arsip'];
        if (!in_array($statusFilter, $allowed, true)) {
            $statusFilter = '';
        }

        $produkModel = new ProdukModel();
        $daftarProduk = $produkModel->daftarKurasiDesa($sessionDesaId, $statusFilter !== '' ? $statusFilter : null);

        $desaModel = new DesaModel();
        $desa = $desaModel->cariById($sessionDesaId);

        $this->view('bumdes/kurasi', [
            'judul'        => 'Kurasi Kualitas & Margin Produk Warga',
            'desa'         => $desa,
            'daftarProduk' => $daftarProduk,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function setujuiProduk(): void
    {
        $this->requireRole(['admin_bumdes']);
        $this->verifyCsrf('bumdes/kurasi');

        $sessionDesaId = $this->requireSessionDesaId();
        $adminId = (int) Auth::id();
        $produkId = (int) ($_POST['produk_id'] ?? 0);
        $marginRaw = trim((string) ($_POST['margin_bumdes'] ?? ''));

        if ($produkId <= 0 || !is_numeric($marginRaw) || (float) $marginRaw < 0) {
            Session::flash('bahaya', 'Masukkan nominal margin jasa kelola BUMDes yang valid (minimal Rp 0).');
            $this->redirect('bumdes/kurasi');
        }

        $marginBumdes = (float) $marginRaw;
        $produkModel = new ProdukModel();
        $produk = $produkModel->cariUntukKurasiDesa($produkId, $sessionDesaId);

        if ($produk === null) {
            Session::flash('bahaya', 'Pelanggaran isolasi dicegah: produk tidak ditemukan pada ruang data desa Anda.');
            $this->redirect('bumdes/kurasi');
        }

        $berhasil = $produkModel->setujuiDanTetapkanMargin($produkId, $sessionDesaId, $adminId, $marginBumdes);
        if (!$berhasil) {
            Session::flash('bahaya', 'Gagal menyetujui penayangan produk.');
            $this->redirect('bumdes/kurasi');
        }

        $hargaTayang = (float) $produk['harga_dasar_warga'] + $marginBumdes;
        $pesanWa = sprintf(
            "[SIBUMDES POLMAN]\nHalo %s, pengajuan produk *%s* telah DISETUJUI oleh Admin BUMDes!\n\n- Harga Dasar Warga: %s\n- Margin Jasa BUMDes: %s\n- Harga Tayang Katalog: %s\n\nProduk kini TAYANG di Etalase Desa & Portal Kabupaten Polewali Mandar.",
            (string) $produk['nama_warga'],
            (string) $produk['nama_produk'],
            rupiah($produk['harga_dasar_warga']),
            rupiah($marginBumdes),
            rupiah($hargaTayang)
        );

        $waModel = new NotifikasiWaModel();
        $waUrl = $waModel->catat(
            $sessionDesaId,
            'warga',
            (string) $produk['nama_warga'],
            (string) $produk['wa_warga'],
            $pesanWa,
            $produkId,
            null
        );

        Session::flash(
            'sukses',
            'Produk "' . $produk['nama_produk'] . '" resmi TAYANG dengan harga katalog ' . rupiah($hargaTayang) . ' (termasuk margin BUMDes ' . rupiah($marginBumdes) . ').',
            $waUrl,
            'Kabari Warga via WhatsApp'
        );
        $this->redirect('bumdes/kurasi');
    }

    public function mintaRevisi(): void
    {
        $this->requireRole(['admin_bumdes']);
        $this->verifyCsrf('bumdes/kurasi');

        $sessionDesaId = $this->requireSessionDesaId();
        $adminId = (int) Auth::id();
        $produkId = (int) ($_POST['produk_id'] ?? 0);
        $catatan = trim((string) ($_POST['catatan_revisi'] ?? ''));

        if ($produkId <= 0 || mb_strlen($catatan) < 5) {
            Session::flash('bahaya', 'Wajib menuliskan alasan/catatan revisi minimal 5 karakter untuk warga.');
            $this->redirect('bumdes/kurasi');
        }

        $produkModel = new ProdukModel();
        $produk = $produkModel->cariUntukKurasiDesa($produkId, $sessionDesaId);

        if ($produk === null) {
            Session::flash('bahaya', 'Pelanggaran isolasi dicegah: produk bukan milik warga desa Anda.');
            $this->redirect('bumdes/kurasi');
        }

        $produkModel->mintaRevisiProduk($produkId, $sessionDesaId, $adminId, $catatan);

        // Tahap 2.4 Flowchart: Notifikasi WA ke warga untuk kembali memperbaiki data
        $pesanWa = sprintf(
            "[SIBUMDES POLMAN — PERLU REVISI]\nHalo %s, pengajuan produk *%s* memerlukan perbaikan sebelum dapat ditayangkan oleh BUMDes.\n\nCatatan Kurasi Admin BUMDes:\n\"%s\"\n\nSilakan masuk ke Panel Warga SIBUMDES untuk memperbarui data produk Anda.",
            (string) $produk['nama_warga'],
            (string) $produk['nama_produk'],
            $catatan
        );

        $waModel = new NotifikasiWaModel();
        $waUrl = $waModel->catat(
            $sessionDesaId,
            'warga',
            (string) $produk['nama_warga'],
            (string) $produk['wa_warga'],
            $pesanWa,
            $produkId,
            null
        );

        Session::flash(
            'peringatan',
            'Status produk "' . $produk['nama_produk'] . '" diubah menjadi Perlu Revisi beserta catatan kurasi untuk warga.',
            $waUrl,
            'Kirim Catatan Revisi via WA'
        );
        $this->redirect('bumdes/kurasi');
    }

    public function daftarPesanan(): void
    {
        $this->requireRole(['admin_bumdes']);
        $sessionDesaId = $this->requireSessionDesaId();

        if (!class_exists(\App\Models\PesananModel::class)) {
            Session::flash('info', 'Modul pesanan sedang disiapkan.');
            $this->redirect('bumdes/dashboard');
        }

        $statusFilter = isset($_GET['status']) ? trim((string) $_GET['status']) : '';
        $pesananModel = new \App\Models\PesananModel();
        $pesananModel->lepaskanKunciStokKedaluwarsa();
        $daftarPesanan = $pesananModel->pesananByDesa($sessionDesaId, $statusFilter !== '' ? $statusFilter : null);

        $this->view('bumdes/pesanan', [
            'judul'         => 'Verifikasi Pembayaran, Serah Terima & Mediasi Pesanan',
            'daftarPesanan' => $daftarPesanan,
            'statusFilter'  => $statusFilter,
        ]);
    }

    public function verifikasiPembayaran(): void
    {
        $this->requireRole(['admin_bumdes']);
        $this->verifyCsrf('bumdes/pesanan');
        $sessionDesaId = $this->requireSessionDesaId();
        $pesananId = (int) ($_POST['pesanan_id'] ?? 0);

        if (!class_exists(\App\Models\PesananModel::class)) {
            $this->redirect('bumdes/dashboard');
        }

        $pesananModel = new \App\Models\PesananModel();
        $hasil = $pesananModel->konfirmasiPembayaranBumdes($pesananId, $sessionDesaId);

        if (!$hasil['sukses']) {
            Session::flash('bahaya', (string) $hasil['pesan']);
            $this->redirect('bumdes/pesanan');
        }

        $pesanan = $hasil['pesanan'];
        $pesanWaWarga = sprintf(
            "[SIBUMDES — PESANAN DIPROSES]\nHalo %s, pembayaran pesanan *%s* telah TERKONFIRMASI oleh Admin BUMDes!\n\nProduk: %s (%d satuan)\nMetode Serah Terima: %s\nHak Bersih Anda: %s\n\nMohon segera siapkan komoditas untuk serah terima.",
            (string) $pesanan['nama_warga'],
            (string) $pesanan['kode_pesanan'],
            (string) $pesanan['nama_produk'],
            (int) $pesanan['jumlah'],
            (string) $pesanan['metode_serah_terima'],
            rupiah($pesanan['total_hak_warga'])
        );

        $waModel = new NotifikasiWaModel();
        $waUrl = $waModel->catat(
            $sessionDesaId,
            'warga',
            (string) $pesanan['nama_warga'],
            (string) $pesanan['wa_warga'],
            $pesanWaWarga,
            (int) $pesanan['produk_id'],
            $pesananId
        );

        Session::flash(
            'sukses',
            'Pembayaran pesanan ' . $pesanan['kode_pesanan'] . ' terkonfirmasi! Status berubah menjadi Diproses BUMDes.',
            $waUrl,
            'Instruksikan Warga Siapkan Barang via WA'
        );
        $this->redirect('bumdes/pesanan');
    }

    public function batalkanPesanan(): void
    {
        $this->requireRole(['admin_bumdes']);
        $this->verifyCsrf('bumdes/pesanan');
        $sessionDesaId = $this->requireSessionDesaId();
        $pesananId = (int) ($_POST['pesanan_id'] ?? 0);
        $alasan = trim((string) ($_POST['alasan_batal'] ?? 'Pembayaran tidak terkonfirmasi / melewati batas waktu.'));

        if (!class_exists(\App\Models\PesananModel::class)) {
            $this->redirect('bumdes/dashboard');
        }

        $pesananModel = new \App\Models\PesananModel();
        $hasil = $pesananModel->batalkanDanLepasStok($pesananId, $sessionDesaId, $alasan);

        if (!$hasil['sukses']) {
            Session::flash('bahaya', (string) $hasil['pesan']);
            $this->redirect('bumdes/pesanan');
        }

        Session::flash('peringatan', (string) $hasil['pesan']);
        $this->redirect('bumdes/pesanan');
    }

    public function tandaiSiapSerahTerima(): void
    {
        $this->requireRole(['admin_bumdes']);
        $this->verifyCsrf('bumdes/pesanan');
        $sessionDesaId = $this->requireSessionDesaId();
        $pesananId = (int) ($_POST['pesanan_id'] ?? 0);

        if (!class_exists(\App\Models\PesananModel::class)) {
            $this->redirect('bumdes/dashboard');
        }

        $pesananModel = new \App\Models\PesananModel();
        $hasil = $pesananModel->ubahKeSiapSerahTerima($pesananId, $sessionDesaId);

        if (!$hasil['sukses']) {
            Session::flash('bahaya', (string) $hasil['pesan']);
            $this->redirect('bumdes/pesanan');
        }

        $pesanan = $hasil['pesanan'];
        $pesanWaPembeli = sprintf(
            "[SIBUMDES — SIAP SERAH TERIMA]\nHalo %s, pesanan *%s* (%s) telah siap untuk serah terima!\n\nSetelah barang diterima & sesuai, silakan tekan *Konfirmasi Barang Diterima* pada halaman Lacak Pesanan SIBUMDES.",
            (string) $pesanan['nama_pembeli'],
            (string) $pesanan['kode_pesanan'],
            (string) $pesanan['nama_produk']
        );

        $waModel = new NotifikasiWaModel();
        $waUrl = $waModel->catat(
            $sessionDesaId,
            'pembeli',
            (string) $pesanan['nama_pembeli'],
            (string) $pesanan['whatsapp_pembeli'],
            $pesanWaPembeli,
            (int) $pesanan['produk_id'],
            $pesananId
        );

        Session::flash(
            'sukses',
            'Pesanan ' . $pesanan['kode_pesanan'] . ' ditandai Siap Serah Terima.',
            $waUrl,
            'Kabari Pembeli via WhatsApp'
        );
        $this->redirect('bumdes/pesanan');
    }

    public function simpanMediasi(): void
    {
        $this->requireRole(['admin_bumdes']);
        $this->verifyCsrf('bumdes/pesanan');
        $sessionDesaId = $this->requireSessionDesaId();
        $pesananId = (int) ($_POST['pesanan_id'] ?? 0);
        $catatanMediasi = trim((string) ($_POST['catatan_mediasi'] ?? ''));

        if ($pesananId <= 0 || mb_strlen($catatanMediasi) < 5) {
            Session::flash('bahaya', 'Tuliskan hasil solusi mediasi minimal 5 karakter.');
            $this->redirect('bumdes/pesanan');
        }

        if (!class_exists(\App\Models\PesananModel::class)) {
            $this->redirect('bumdes/dashboard');
        }

        $pesananModel = new \App\Models\PesananModel();
        $berhasil = $pesananModel->catatHasilMediasi($pesananId, $sessionDesaId, $catatanMediasi);

        if (!$berhasil) {
            Session::flash('bahaya', 'Gagal menyimpan mediasi: pastikan pesanan berada pada ruang desa Anda dan belum dikunci selesai.');
            $this->redirect('bumdes/pesanan');
        }

        Session::flash('sukses', 'Resolusi mediasi BUMDes tersimpan dan status dikembalikan ke Siap Serah Terima agar pembeli dapat mengonfirmasi penyelesaian.');
        $this->redirect('bumdes/pesanan');
    }

    public function bukuKas(): void
    {
        $this->requireRole(['admin_bumdes']);
        $sessionDesaId = $this->requireSessionDesaId();

        if (!class_exists(\App\Models\BukuKasModel::class)) {
            Session::flash('info', 'Modul Buku Kas sedang disiapkan.');
            $this->redirect('bumdes/dashboard');
        }

        $desaModel = new DesaModel();
        $desa = $desaModel->cariById($sessionDesaId);

        $kasModel = new \App\Models\BukuKasModel();
        $ringkasan = $kasModel->ringkasanDesa($sessionDesaId);
        $daftarKas = $kasModel->daftarBukuKasDesa($sessionDesaId);

        $this->view('bumdes/buku_kas', [
            'judul'     => 'Buku Kas Transparan & Pencairan Bagi Hasil Warga',
            'desa'      => $desa,
            'ringkasan' => $ringkasan,
            'daftarKas' => $daftarKas,
        ]);
    }

    public function cairkanHakWarga(): void
    {
        $this->requireRole(['admin_bumdes']);
        $this->verifyCsrf('bumdes/buku-kas');
        $sessionDesaId = $this->requireSessionDesaId();
        $adminId = (int) Auth::id();
        $kasId = (int) ($_POST['kas_id'] ?? 0);
        $catatan = trim((string) ($_POST['catatan_kas'] ?? 'Hak bersih warga telah dicairkan secara transparan oleh BUMDes.'));

        if (!class_exists(\App\Models\BukuKasModel::class)) {
            $this->redirect('bumdes/dashboard');
        }

        $kasModel = new \App\Models\BukuKasModel();
        $hasil = $kasModel->tandaiPencairanWarga($kasId, $sessionDesaId, $adminId, $catatan);

        if (!$hasil['sukses']) {
            Session::flash('bahaya', (string) $hasil['pesan']);
            $this->redirect('bumdes/buku-kas');
        }

        $item = $hasil['kas'];
        $pesanWa = sprintf(
            "[SIBUMDES — PENCAIRAN HAK WARGA]\nHalo %s, dana hak bersih penjualan Anda sebesar *%s* (Ref: %s) telah DICAIRKAN oleh BUMDes!\n\nCatatan: %s\nTerima kasih telah bermitra bersama BUMDes.",
            (string) $item['nama_warga'],
            rupiah($item['hak_bersih_warga']),
            (string) $item['nomor_referensi'],
            $catatan
        );

        $waModel = new NotifikasiWaModel();
        $waUrl = $waModel->catat(
            $sessionDesaId,
            'warga',
            (string) $item['nama_warga'],
            (string) $item['wa_warga'],
            $pesanWa,
            null,
            (int) $item['pesanan_id']
        );

        Session::flash(
            'sukses',
            'Pencairan hak bersih warga sebesar ' . rupiah($item['hak_bersih_warga']) . ' berhasil dicatat pada Buku Kas Desa.',
            $waUrl,
            'Kirim Bukti Pencairan via WA'
        );
        $this->redirect('bumdes/buku-kas');
    }
}
