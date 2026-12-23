<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ImageCompressor;
use App\Core\Session;
use App\Core\WhatsAppHelper;
use App\Models\NotifikasiWaModel;
use App\Models\PesananModel;
use App\Models\ProdukModel;
use function App\Core\label_metode_pembayaran;
use function App\Core\label_metode_serah_terima;
use function App\Core\rupiah;

/**
 * Controller Pemesanan, Anti-Double-Booking Checkout, Konfirmasi Bayar & Penerimaan Pembeli.
 */
final class PesananController extends Controller
{
    public function checkout(): void
    {
        $produkId = (int) ($_POST['produk_id'] ?? 0);
        $this->verifyCsrf('katalog');

        $produkModel = new ProdukModel();
        $produk = $produkModel->cariTayangDetail($produkId);

        if ($produk === null) {
            Session::flash('bahaya', 'Produk tidak tersedia untuk dipesan.');
            $this->redirect('katalog');
        }

        $pengguna = Auth::user();
        $input = [
            'nama_pembeli'        => trim((string) ($_POST['nama_pembeli'] ?? ($pengguna['nama_lengkap'] ?? ''))),
            'whatsapp_pembeli'    => trim((string) ($_POST['whatsapp_pembeli'] ?? ($pengguna['nomor_whatsapp'] ?? ''))),
            'alamat_pembeli'      => trim((string) ($_POST['alamat_pembeli'] ?? '')),
            'jumlah'              => trim((string) ($_POST['jumlah'] ?? '1')),
            'metode_serah_terima' => trim((string) ($_POST['metode_serah_terima'] ?? 'ambil_titik_kumpul')),
            'metode_pembayaran'   => trim((string) ($_POST['metode_pembayaran'] ?? 'qris_transfer')),
        ];

        Session::saveOldInput($input);
        $errors = [];

        if (mb_strlen($input['nama_pembeli']) < 3) {
            $errors['nama_pembeli'] = 'Nama lengkap pembeli minimal 3 karakter.';
        }

        $digitsWa = preg_replace('/\D+/', '', $input['whatsapp_pembeli']) ?? '';
        if (strlen($digitsWa) < 10 || strlen($digitsWa) > 15) {
            $errors['whatsapp_pembeli'] = 'Nomor WhatsApp pembeli harus 10–15 digit angka.';
        }

        if (mb_strlen($input['alamat_pembeli']) < 5) {
            $errors['alamat_pembeli'] = 'Tuliskan alamat desa / patokan lokasi / catatan serah terima minimal 5 karakter.';
        }

        $jumlahInt = filter_var($input['jumlah'], FILTER_VALIDATE_INT);
        if ($jumlahInt === false || $jumlahInt < 1) {
            $errors['jumlah'] = 'Jumlah pesanan minimal 1 satuan.';
        }

        if (!in_array($input['metode_serah_terima'], ['ambil_titik_kumpul', 'kurir_desa', 'ambil_kandang'], true)) {
            $errors['metode_serah_terima'] = 'Pilih metode serah terima yang tersedia.';
        } elseif ($input['metode_serah_terima'] === 'ambil_kandang' && $produk['kategori'] !== 'ternak') {
            $errors['metode_serah_terima'] = 'Ambil langsung di kandang warga khusus untuk komoditas Ternak.';
        }

        if (!in_array($input['metode_pembayaran'], ['dp_ternak_preorder', 'qris_transfer', 'cod_lokal'], true)) {
            $errors['metode_pembayaran'] = 'Pilih metode pembayaran yang valid.';
        } elseif (
            $input['metode_pembayaran'] === 'dp_ternak_preorder' &&
            $produk['kategori'] !== 'ternak' &&
            $produk['jenis_penawaran'] !== 'pre_order'
        ) {
            $errors['metode_pembayaran'] = 'Skema DP khusus untuk komoditas Ternak atau Pre-Order Panen.';
        }

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::flash('bahaya', 'Mohon lengkapi rincian pemesanan yang ditandai.');
            $this->redirect('produk/detail', ['slug' => (string) $produk['slug_produk']]);
        }

        $pesananModel = new PesananModel();
        $hasil = $pesananModel->buatPesananDenganRowLocking([
            'produk_id'           => $produkId,
            'pembeli_id'          => Auth::id(),
            'nama_pembeli'        => $input['nama_pembeli'],
            'whatsapp_pembeli'    => $input['whatsapp_pembeli'],
            'alamat_pembeli'      => $input['alamat_pembeli'],
            'jumlah'              => (int) $jumlahInt,
            'metode_serah_terima' => $input['metode_serah_terima'],
            'metode_pembayaran'   => $input['metode_pembayaran'],
        ]);

        if (!$hasil['sukses']) {
            Session::flash('peringatan', (string) ($hasil['pesan'] ?? 'Stok komoditas tidak mencukupi.'));
            $this->redirect('katalog');
        }

        $kodePesanan = (string) $hasil['kode_pesanan'];
        $tokenAkses = (string) $hasil['token_akses'];

        // Simpan token akses ke sesi browser pembeli agar mudah melacak pesanan tanpa kehilangan akses
        $_SESSION['pesanan_tamu'][$kodePesanan] = $tokenAkses;
        Session::clearOldInput();

        $detailBaru = $pesananModel->cariDetailByKode($kodePesanan);
        $waUrl = null;
        if ($detailBaru !== null && !empty($detailBaru['wa_bumdes'])) {
            $pesanWa = sprintf(
                "[SIBUMDES — PESANAN BARU %s]\nHalo Admin %s, saya telah membuat pesanan:\n\n- Kode: *%s*\n- Produk: %s (%d satuan)\n- Total: %s\n- Pembayaran: %s\n- Serah Terima: %s\n\nMohon arahan verifikasi selanjutnya.",
                $kodePesanan,
                (string) $detailBaru['nama_bumdes'],
                $kodePesanan,
                (string) $detailBaru['nama_produk'],
                (int) $detailBaru['jumlah'],
                rupiah($detailBaru['total_bayar']),
                label_metode_pembayaran((string) $detailBaru['metode_pembayaran']),
                label_metode_serah_terima((string) $detailBaru['metode_serah_terima'])
            );
            $waModel = new NotifikasiWaModel();
            $waUrl = $waModel->catat(
                (int) $detailBaru['desa_id'],
                'admin_bumdes',
                (string) $detailBaru['nama_bumdes'],
                (string) $detailBaru['wa_bumdes'],
                $pesanWa,
                $produkId,
                (int) $detailBaru['id']
            );
        }

        Session::flash(
            'sukses',
            'Stok berhasil dikunci untuk pesanan ' . $kodePesanan . '! Selesaikan konfirmasi pembayaran sebelum batas waktu berakhir.',
            $waUrl,
            'Hubungi BUMDes via WhatsApp'
        );
        $this->redirect('pesanan/detail', [
            'kode'  => $kodePesanan,
            'token' => $tokenAkses,
        ]);
    }

    public function detail(): void
    {
        $kode = trim((string) ($_GET['kode'] ?? ''));
        $tokenQuery = trim((string) ($_GET['token'] ?? ''));
        $waVerifikasi = trim((string) ($_GET['wa'] ?? ''));

        if ($kode === '') {
            $this->redirect('pesanan/saya');
        }

        $pesananModel = new PesananModel();
        $pesananModel->lepaskanKunciStokKedaluwarsa();
        $pesanan = $pesananModel->cariDetailByKode($kode);

        if ($pesanan === null) {
            Session::flash('bahaya', 'Kode pesanan "' . $kode . '" tidak ditemukan.');
            $this->redirect('pesanan/saya');
        }

        $tokenSesi = (string) ($_SESSION['pesanan_tamu'][$kode] ?? '');
        $tokenAktif = $tokenQuery !== '' ? $tokenQuery : $tokenSesi;

        // Izinkan pelacakan menggunakan pencocokan nomor WA pembeli bila dari halaman Lacak Pesanan
        if ($tokenAktif === '' && $waVerifikasi !== '') {
            $waInputNorm = WhatsAppHelper::normalizeNumber($waVerifikasi);
            $waDbNorm = WhatsAppHelper::normalizeNumber((string) $pesanan['whatsapp_pembeli']);
            if ($waInputNorm !== '' && $waInputNorm === $waDbNorm) {
                $tokenAktif = (string) $pesanan['token_akses'];
                $_SESSION['pesanan_tamu'][$kode] = $tokenAktif;
            }
        }

        $berhakAksesPenuh = $pesananModel->pembeliBerhakMengakses($pesanan, Auth::id(), $tokenAktif);
        if (
            !$berhakAksesPenuh &&
            Auth::role() === 'admin_bumdes' &&
            Auth::desaId() === (int) $pesanan['desa_id']
        ) {
            $berhakAksesPenuh = true;
        }

        if (!$berhakAksesPenuh) {
            Session::flash('peringatan', 'Masukkan nomor WhatsApp pembeli yang sesuai untuk membuka rincian pesanan ' . $kode . '.');
            $this->redirect('pesanan/saya', ['kode' => $kode]);
        }

        if ($tokenQuery !== '' && hash_equals((string) $pesanan['token_akses'], $tokenQuery)) {
            $_SESSION['pesanan_tamu'][$kode] = $tokenQuery;
        }

        $this->view('pesanan/detail', [
            'judul'      => 'Detail Pesanan ' . $pesanan['kode_pesanan'],
            'pesanan'    => $pesanan,
            'tokenAkses' => (string) $pesanan['token_akses'],
        ]);
    }

    public function pesananSaya(): void
    {
        $pesananModel = new PesananModel();
        $pesananModel->lepaskanKunciStokKedaluwarsa();

        $tamuMap = isset($_SESSION['pesanan_tamu']) && is_array($_SESSION['pesanan_tamu'])
            ? array_keys($_SESSION['pesanan_tamu'])
            : [];

        $daftarPesanan = $pesananModel->pesananPembeli(Auth::id(), $tamuMap);

        $this->view('pesanan/pesanan_saya', [
            'judul'         => 'Pelacakan & Riwayat Pesanan Saya',
            'daftarPesanan' => $daftarPesanan,
            'kodeAwal'      => trim((string) ($_GET['kode'] ?? '')),
            'tamuTokens'    => $_SESSION['pesanan_tamu'] ?? [],
        ]);
    }

    public function unggahKonfirmasiBayar(): void
    {
        $kode = trim((string) ($_POST['kode_pesanan'] ?? ''));
        $token = trim((string) ($_POST['token_akses'] ?? ''));
        $this->verifyCsrf('pesanan/saya');

        $pesananModel = new PesananModel();
        $pesanan = $pesananModel->cariDetailByKode($kode);

        if ($pesanan === null || !$pesananModel->pembeliBerhakMengakses($pesanan, Auth::id(), $token)) {
            Session::flash('bahaya', 'Akses konfirmasi pembayaran ditolak.');
            $this->redirect('pesanan/saya');
        }

        $catatan = trim((string) ($_POST['catatan_pembayaran'] ?? ''));
        $buktiPath = null;

        if (isset($_FILES['bukti_pembayaran']) && is_array($_FILES['bukti_pembayaran'])) {
            $upload = ImageCompressor::uploadAndCompress($_FILES['bukti_pembayaran'], 'bukti', 1000, 82);
            if (!$upload['sukses']) {
                Session::flash('bahaya', (string) ($upload['pesan'] ?? 'Gagal mengunggah bukti pembayaran.'));
                $this->redirect('pesanan/detail', ['kode' => $kode, 'token' => $token]);
            }
            $buktiPath = $upload['path'] ?? null;
        }

        if ($buktiPath === null && $catatan === '') {
            Session::flash('peringatan', 'Unggah foto bukti transfer/QRIS atau isi catatan referensi pembayaran.');
            $this->redirect('pesanan/detail', ['kode' => $kode, 'token' => $token]);
        }

        $pesananModel->simpanKonfirmasiBayarPembeli((int) $pesanan['id'], $buktiPath, $catatan !== '' ? $catatan : 'Bukti pembayaran telah diunggah pembeli.');

        $waUrl = null;
        if (!empty($pesanan['wa_bumdes'])) {
            $pesanWa = sprintf(
                "[KONFIRMASI BAYAR — %s]\nHalo Admin %s, saya (%s) telah mengirim konfirmasi pembayaran untuk pesanan *%s* sebesar *%s*.\nCatatan: %s\n\nMohon diverifikasi di Panel BUMDes.",
                $kode,
                (string) $pesanan['nama_bumdes'],
                (string) $pesanan['nama_pembeli'],
                $kode,
                rupiah($pesanan['metode_pembayaran'] === 'dp_ternak_preorder' ? $pesanan['nominal_dp'] : $pesanan['total_bayar']),
                $catatan !== '' ? $catatan : 'Bukti terlampir di sistem'
            );
            $waModel = new NotifikasiWaModel();
            $waUrl = $waModel->catat(
                (int) $pesanan['desa_id'],
                'admin_bumdes',
                (string) $pesanan['nama_bumdes'],
                (string) $pesanan['wa_bumdes'],
                $pesanWa,
                (int) $pesanan['produk_id'],
                (int) $pesanan['id']
            );
        }

        Session::flash(
            'sukses',
            'Konfirmasi pembayaran berhasil dikirim! Admin BUMDes akan segera memverifikasi pesanan Anda.',
            $waUrl,
            'Kabari Admin BUMDes via WA'
        );
        $this->redirect('pesanan/detail', ['kode' => $kode, 'token' => $token]);
    }

    public function konfirmasiDiterima(): void
    {
        $kode = trim((string) ($_POST['kode_pesanan'] ?? ''));
        $token = trim((string) ($_POST['token_akses'] ?? ''));
        $this->verifyCsrf('pesanan/saya');

        $pesananModel = new PesananModel();
        $pesanan = $pesananModel->cariDetailByKode($kode);

        if ($pesanan === null || !$pesananModel->pembeliBerhakMengakses($pesanan, Auth::id(), $token)) {
            Session::flash('bahaya', 'Akses konfirmasi penerimaan barang ditolak.');
            $this->redirect('pesanan/saya');
        }

        $hasil = $pesananModel->selesaikanDanCatatBagiHasil((int) $pesanan['id']);
        if (!$hasil['sukses']) {
            Session::flash('bahaya', $hasil['pesan']);
            $this->redirect('pesanan/detail', ['kode' => $kode, 'token' => $token]);
        }

        Session::flash('sukses', $hasil['pesan']);
        $this->redirect('pesanan/detail', ['kode' => $kode, 'token' => $token]);
    }

    public function laporkanKendala(): void
    {
        $kode = trim((string) ($_POST['kode_pesanan'] ?? ''));
        $token = trim((string) ($_POST['token_akses'] ?? ''));
        $kendala = trim((string) ($_POST['catatan_kendala'] ?? ''));
        $this->verifyCsrf('pesanan/saya');

        $pesananModel = new PesananModel();
        $pesanan = $pesananModel->cariDetailByKode($kode);

        if ($pesanan === null || !$pesananModel->pembeliBerhakMengakses($pesanan, Auth::id(), $token)) {
            Session::flash('bahaya', 'Akses pelaporan kendala ditolak.');
            $this->redirect('pesanan/saya');
        }

        if (mb_strlen($kendala) < 8) {
            Session::flash('peringatan', 'Jelaskan kendala ketidaksesuaian minimal 8 karakter agar mudah dimediasi Admin BUMDes.');
            $this->redirect('pesanan/detail', ['kode' => $kode, 'token' => $token]);
        }

        $berhasil = $pesananModel->laporkanKendala((int) $pesanan['id'], $kendala);
        if (!$berhasil) {
            Session::flash('bahaya', 'Kendala tidak dapat diajukan pada status pesanan saat ini.');
            $this->redirect('pesanan/detail', ['kode' => $kode, 'token' => $token]);
        }

        $waUrl = null;
        if (!empty($pesanan['wa_bumdes'])) {
            $pesanWa = sprintf(
                "[PERMINTAAN MEDIASI BUMDES — %s]\nHalo Admin %s, terdapat laporan kendala dari pembeli (%s) pada pesanan *%s*:\n\n\"%s\"\n\nMohon dilakukan mediasi sebelum transaksi ditutup.",
                $kode,
                (string) $pesanan['nama_bumdes'],
                (string) $pesanan['nama_pembeli'],
                $kode,
                $kendala
            );
            $waModel = new NotifikasiWaModel();
            $waUrl = $waModel->catat(
                (int) $pesanan['desa_id'],
                'admin_bumdes',
                (string) $pesanan['nama_bumdes'],
                (string) $pesanan['wa_bumdes'],
                $pesanWa,
                (int) $pesanan['produk_id'],
                (int) $pesanan['id']
            );
        }

        Session::flash(
            'peringatan',
            'Laporan kendala tercatat. Status pesanan masuk tahap Mediasi BUMDes hingga diselesaikan.',
            $waUrl,
            'Hubungi Mediasi BUMDes via WA'
        );
        $this->redirect('pesanan/detail', ['kode' => $kode, 'token' => $token]);
    }
}
