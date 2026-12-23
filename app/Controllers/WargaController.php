<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ImageCompressor;
use App\Core\Session;
use App\Models\DesaModel;
use App\Models\NotifikasiWaModel;
use App\Models\PenggunaModel;
use App\Models\ProdukModel;
use function App\Core\daftar_satuan_produk;
use function App\Core\rupiah;

/**
 * Controller Portal Warga (Petani & Peternak) — Alur 2 & Alur 4 Flowchart SIBUMDES.
 * Seluruh operasi terikat ketat pada Auth::id() dan Auth::desaId() dari sesi server.
 */
final class WargaController extends Controller
{
    public function dashboard(): void
    {
        $this->requireRole(['warga']);
        $wargaId = (int) Auth::id();
        $desaId = $this->requireSessionDesaId();

        $produkModel = new ProdukModel();
        $daftarProduk = $produkModel->produkMilikWarga($wargaId, $desaId);

        $desaModel = new DesaModel();
        $desa = $desaModel->cariById($desaId);

        $ringkasanBagiHasil = [
            'total_hak_bersih' => 0.0,
            'sudah_dicairkan'  => 0.0,
            'belum_dicairkan'  => 0.0,
        ];
        $jumlahPesananAktif = 0;

        if (class_exists(\App\Models\BukuKasModel::class)) {
            $kasModel = new \App\Models\BukuKasModel();
            $ringkasanBagiHasil = $kasModel->ringkasanWarga($wargaId, $desaId);
        }
        if (class_exists(\App\Models\PesananModel::class)) {
            $pesananModel = new \App\Models\PesananModel();
            $jumlahPesananAktif = count($pesananModel->pesananUntukWarga($wargaId, $desaId));
        }

        $this->view('warga/dashboard', [
            'judul'              => 'Panel Warga Petani & Peternak',
            'desa'               => $desa,
            'daftarProduk'       => $daftarProduk,
            'ringkasanBagiHasil' => $ringkasanBagiHasil,
            'jumlahPesananAktif' => $jumlahPesananAktif,
        ]);
    }

    public function formTambahProduk(): void
    {
        $this->requireRole(['warga']);
        $desaId = $this->requireSessionDesaId();

        $desaModel = new DesaModel();
        $desa = $desaModel->cariById($desaId);

        $this->view('warga/form_produk', [
            'judul'        => 'Ajukan Hasil Tani / Ternak ke BUMDes',
            'modeEdit'     => false,
            'produk'       => null,
            'desa'         => $desa,
            'daftarSatuan' => daftar_satuan_produk(),
        ]);
    }

    public function simpanProduk(): void
    {
        $this->requireRole(['warga']);
        $this->verifyCsrf('warga/produk/tambah');

        $wargaId = (int) Auth::id();
        $desaId = $this->requireSessionDesaId();

        [$validData, $errors] = $this->validasiInputProduk(null);

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::flash('bahaya', 'Pengajuan produk belum lengkap. Mohon periksa kolom yang ditandai merah.');
            $this->redirect('warga/produk/tambah');
        }

        $produkModel = new ProdukModel();
        $produkId = $produkModel->buatProdukWarga($desaId, $wargaId, $validData);

        // Tahap 2.3 Flowchart: Kirim / catat notifikasi WhatsApp otomatis ke Admin BUMDes
        $waUrl = $this->kirimNotifWaKeAdminBumdes($desaId, $produkId, (string) $validData['nama_produk'], (float) $validData['harga_dasar_warga'], false);

        Session::clearOldInput();
        Session::flash(
            'sukses',
            'Produk "' . $validData['nama_produk'] . '" berhasil diajukan dengan status Menunggu Verifikasi Admin BUMDes.',
            $waUrl,
            'Kirim WA ke Admin BUMDes'
        );
        $this->redirect('warga/dashboard');
    }

    public function formEditProduk(): void
    {
        $this->requireRole(['warga']);
        $wargaId = (int) Auth::id();
        $desaId = $this->requireSessionDesaId();
        $produkId = (int) ($_GET['id'] ?? 0);

        $produkModel = new ProdukModel();
        $produk = $produkModel->cariMilikWarga($produkId, $wargaId, $desaId);

        if ($produk === null) {
            Session::flash('bahaya', 'Produk tidak ditemukan atau Anda tidak berhak mengubah produk warga lain.');
            $this->redirect('warga/dashboard');
        }

        if ((int) $produk['stok_terkunci'] > 0) {
            Session::flash('peringatan', 'Produk ini sedang memiliki stok terkunci dalam pesanan aktif sehingga belum dapat diubah.');
            $this->redirect('warga/dashboard');
        }

        $desaModel = new DesaModel();
        $desa = $desaModel->cariById($desaId);

        $this->view('warga/form_produk', [
            'judul'        => 'Perbaiki & Ajukan Ulang Produk Warga',
            'modeEdit'     => true,
            'produk'       => $produk,
            'desa'         => $desa,
            'daftarSatuan' => daftar_satuan_produk(),
        ]);
    }

    public function perbaruiProduk(): void
    {
        $this->requireRole(['warga']);
        $produkId = (int) ($_POST['id'] ?? 0);
        $this->verifyCsrf('warga/dashboard');

        $wargaId = (int) Auth::id();
        $desaId = $this->requireSessionDesaId();

        $produkModel = new ProdukModel();
        $produkLama = $produkModel->cariMilikWarga($produkId, $wargaId, $desaId);

        if ($produkLama === null) {
            Session::flash('bahaya', 'Akses ditolak: produk tidak ditemukan pada akun desa Anda.');
            $this->redirect('warga/dashboard');
        }

        if ((int) $produkLama['stok_terkunci'] > 0) {
            Session::flash('peringatan', 'Produk sedang dalam transaksi terkunci dan tidak dapat diedit saat ini.');
            $this->redirect('warga/dashboard');
        }

        [$validData, $errors] = $this->validasiInputProduk($produkLama['foto_produk'] ? (string) $produkLama['foto_produk'] : null);

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::flash('bahaya', 'Perbaikan produk belum dapat disimpan. Periksa kolom yang ditandai.');
            $this->redirect('warga/produk/edit', ['id' => $produkId]);
        }

        $produkModel->perbaruiProdukWarga($produkId, $desaId, $wargaId, $validData);
        $waUrl = $this->kirimNotifWaKeAdminBumdes($desaId, $produkId, (string) $validData['nama_produk'], (float) $validData['harga_dasar_warga'], true);

        Session::clearOldInput();
        Session::flash(
            'sukses',
            'Perbaikan produk berhasil disimpan dan diajukan kembali untuk diverifikasi Admin BUMDes.',
            $waUrl,
            'Kabari Revisi via WA ke BUMDes'
        );
        $this->redirect('warga/dashboard');
    }

    public function pesananMasuk(): void
    {
        $this->requireRole(['warga']);
        $wargaId = (int) Auth::id();
        $desaId = $this->requireSessionDesaId();

        $daftarPesanan = [];
        if (class_exists(\App\Models\PesananModel::class)) {
            $pesananModel = new \App\Models\PesananModel();
            $daftarPesanan = $pesananModel->pesananUntukWarga($wargaId, $desaId);
        }

        $this->view('warga/pesanan', [
            'judul'         => 'Pesanan Komoditas Saya',
            'daftarPesanan' => $daftarPesanan,
        ]);
    }

    public function laporanBagiHasil(): void
    {
        $this->requireRole(['warga']);
        $wargaId = (int) Auth::id();
        $desaId = $this->requireSessionDesaId();

        $ringkasan = [
            'total_hak_bersih' => 0.0,
            'sudah_dicairkan'  => 0.0,
            'belum_dicairkan'  => 0.0,
        ];
        $riwayatKas = [];

        if (class_exists(\App\Models\BukuKasModel::class)) {
            $kasModel = new \App\Models\BukuKasModel();
            $ringkasan = $kasModel->ringkasanWarga($wargaId, $desaId);
            $riwayatKas = $kasModel->riwayatBagiHasilWarga($wargaId, $desaId);
        }

        $this->view('warga/bagi_hasil', [
            'judul'      => 'Laporan Transparansi Hak Bersih & Pencairan Warga',
            'ringkasan'  => $ringkasan,
            'riwayatKas' => $riwayatKas,
        ]);
    }

    /**
     * Validasi menyeluruh Tahap 2.1 – 2.3 Flowchart (termasuk atribut kondisional Ternak & Tani Pre-Order).
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private function validasiInputProduk(?string $fotoLama): array
    {
        $input = [
            'nama_produk'          => trim((string) ($_POST['nama_produk'] ?? '')),
            'jenis_penawaran'      => trim((string) ($_POST['jenis_penawaran'] ?? 'stok_siap')),
            'kategori'             => trim((string) ($_POST['kategori'] ?? 'tani')),
            'satuan'               => trim((string) ($_POST['satuan'] ?? 'kg')),
            'harga_dasar_warga'    => trim((string) ($_POST['harga_dasar_warga'] ?? '')),
            'stok_tersedia'        => trim((string) ($_POST['stok_tersedia'] ?? '1')),
            'lokasi_kandang_lahan' => trim((string) ($_POST['lokasi_kandang_lahan'] ?? '')),
            'deskripsi'            => trim((string) ($_POST['deskripsi'] ?? '')),
            'ras_ternak'           => trim((string) ($_POST['ras_ternak'] ?? '')),
            'umur_ternak'          => trim((string) ($_POST['umur_ternak'] ?? '')),
            'jenis_kelamin_ternak' => trim((string) ($_POST['jenis_kelamin_ternak'] ?? '')),
            'berat_ternak_kg'      => trim((string) ($_POST['berat_ternak_kg'] ?? '')),
            'status_kesehatan'     => trim((string) ($_POST['status_kesehatan'] ?? '')),
            'estimasi_panen'       => trim((string) ($_POST['estimasi_panen'] ?? '')),
        ];

        Session::saveOldInput($input);
        $errors = [];

        if (mb_strlen($input['nama_produk']) < 4) {
            $errors['nama_produk'] = 'Nama produk minimal 4 karakter.';
        }
        if (!in_array($input['jenis_penawaran'], ['stok_siap', 'pre_order'], true)) {
            $errors['jenis_penawaran'] = 'Pilih jenis penawaran Stok Siap atau Pre-Order Panen.';
        }
        if (!in_array($input['kategori'], ['tani', 'ternak'], true)) {
            $errors['kategori'] = 'Pilih kategori Tani atau Ternak.';
        }
        if (!array_key_exists($input['satuan'], daftar_satuan_produk())) {
            $errors['satuan'] = 'Pilih satuan produk yang tersedia.';
        }

        $hargaDasar = is_numeric($input['harga_dasar_warga']) ? (float) $input['harga_dasar_warga'] : 0.0;
        if ($hargaDasar < 1000) {
            $errors['harga_dasar_warga'] = 'Masukkan harga dasar warga minimal Rp 1.000.';
        }

        $stok = filter_var($input['stok_tersedia'], FILTER_VALIDATE_INT);
        if ($stok === false || $stok < 1) {
            $errors['stok_tersedia'] = 'Jumlah stok tersedia minimal 1 satuan.';
        }

        if (mb_strlen($input['deskripsi']) < 12) {
            $errors['deskripsi'] = 'Tuliskan deskripsi kondisi produk minimal 12 karakter agar mudah dikurasi BUMDes.';
        }

        // Aturan wajib Flowchart Tahap 2.2: Jika Ternak wajib isi ras, umur, kelamin, berat, & status kesehatan
        $rasTernak = null;
        $umurTernak = null;
        $kelaminTernak = null;
        $beratTernak = null;
        $kesehatanTernak = null;

        if ($input['kategori'] === 'ternak') {
            if ($input['ras_ternak'] === '') {
                $errors['ras_ternak'] = 'Wajib mengisi ras/jenis ternak (misal: Sapi Bali, Kambing Kacang).';
            }
            if ($input['umur_ternak'] === '') {
                $errors['umur_ternak'] = 'Wajib mengisi umur ternak (misal: 18 Bulan).';
            }
            if (!in_array($input['jenis_kelamin_ternak'], ['jantan', 'betina'], true)) {
                $errors['jenis_kelamin_ternak'] = 'Pilih jenis kelamin ternak (Jantan atau Betina).';
            }
            if (!is_numeric($input['berat_ternak_kg']) || (float) $input['berat_ternak_kg'] <= 0) {
                $errors['berat_ternak_kg'] = 'Wajib mengisi estimasi berat hidup ternak dalam kg.';
            }
            if ($input['status_kesehatan'] === '') {
                $errors['status_kesehatan'] = 'Wajib mencantumkan status kesehatan ternak.';
            }

            $rasTernak = $input['ras_ternak'];
            $umurTernak = $input['umur_ternak'];
            $kelaminTernak = $input['jenis_kelamin_ternak'];
            $beratTernak = (float) $input['berat_ternak_kg'];
            $kesehatanTernak = $input['status_kesehatan'];
        }

        // Aturan wajib Flowchart Tahap 2.2: Jika Tani Pre-Order wajib isi estimasi tanggal panen
        $estimasiPanen = null;
        if ($input['jenis_penawaran'] === 'pre_order') {
            if ($input['estimasi_panen'] === '') {
                $errors['estimasi_panen'] = 'Penawaran Pre-Order wajib mencantumkan estimasi tanggal panen/siap.';
            } else {
                $tsPanen = strtotime($input['estimasi_panen']);
                if ($tsPanen === false) {
                    $errors['estimasi_panen'] = 'Format tanggal estimasi panen tidak valid.';
                } else {
                    $estimasiPanen = date('Y-m-d', $tsPanen);
                }
            }
        } elseif ($input['estimasi_panen'] !== '' && strtotime($input['estimasi_panen']) !== false) {
            $estimasiPanen = date('Y-m-d', (int) strtotime($input['estimasi_panen']));
        }

        // Kompresi foto otomatis (Tahap 2.3 Flowchart)
        $pathFoto = $fotoLama;
        if (isset($_FILES['foto_produk']) && is_array($_FILES['foto_produk'])) {
            $hasilUpload = ImageCompressor::uploadAndCompress($_FILES['foto_produk'], 'produk');
            if (!$hasilUpload['sukses']) {
                $errors['foto_produk'] = (string) ($hasilUpload['pesan'] ?? 'Gagal memproses foto produk.');
            } elseif (!empty($hasilUpload['path'])) {
                $pathFoto = $hasilUpload['path'];
            }
        }

        $validData = [
            'nama_produk'          => $input['nama_produk'],
            'jenis_penawaran'      => $input['jenis_penawaran'],
            'kategori'             => $input['kategori'],
            'satuan'               => $input['satuan'],
            'harga_dasar_warga'    => $hargaDasar,
            'stok_tersedia'        => (int) ($stok !== false ? $stok : 1),
            'lokasi_kandang_lahan' => $input['lokasi_kandang_lahan'] !== '' ? $input['lokasi_kandang_lahan'] : null,
            'deskripsi'            => $input['deskripsi'],
            'foto_produk'          => $pathFoto,
            'ras_ternak'           => $rasTernak,
            'umur_ternak'          => $umurTernak,
            'jenis_kelamin_ternak' => $kelaminTernak,
            'berat_ternak_kg'      => $beratTernak,
            'status_kesehatan'     => $kesehatanTernak,
            'estimasi_panen'       => $estimasiPanen,
        ];

        return [$validData, $errors];
    }

    private function kirimNotifWaKeAdminBumdes(int $desaId, int $produkId, string $namaProduk, float $hargaDasar, bool $isRevisi): ?string
    {
        $desaModel = new DesaModel();
        $desa = $desaModel->cariById($desaId);
        $penggunaModel = new PenggunaModel();
        $admin = $penggunaModel->adminUtamaDesa($desaId);

        $nomorTujuan = (string) ($desa['kontak_whatsapp'] ?? ($admin['nomor_whatsapp'] ?? ''));
        if ($nomorTujuan === '') {
            return null;
        }

        $warga = Auth::user();
        $namaWarga = (string) ($warga['nama_lengkap'] ?? 'Warga');
        $judulNotif = $isRevisi ? 'PENGAJUAN ULANG (REVISI) PRODUK WARGA' : 'PENGAJUAN PRODUK BARU WARGA';

        $pesan = sprintf(
            "[SIBUMDES %s]\n*%s*\n\nWarga: %s\nProduk: %s\nHarga Dasar Warga: %s\nStatus: Menunggu Verifikasi Kurasi BUMDes.\n\nMohon periksa kualitas fisik & tetapkan margin di Panel Admin BUMDes.",
            strtoupper((string) ($desa['nama_desa'] ?? 'POLMAN')),
            $judulNotif,
            $namaWarga,
            $namaProduk,
            rupiah($hargaDasar)
        );

        $waModel = new NotifikasiWaModel();
        return $waModel->catat(
            $desaId,
            'admin_bumdes',
            (string) ($admin['nama_lengkap'] ?? ($desa['nama_bumdes'] ?? 'Admin BUMDes')),
            $nomorTujuan,
            $pesan,
            $produkId,
            null
        );
    }
}
