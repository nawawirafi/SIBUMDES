<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\DesaModel;
use App\Models\PesananModel;
use App\Models\ProdukModel;
use function App\Core\daftar_kecamatan_polman;
use function App\Core\daftar_satuan_produk;

/**
 * Controller Portal Publik Kabupaten Polewali Mandar, Katalog Multi-Filter, dan Etalase Desa.
 */
final class KatalogController extends Controller
{
    public function beranda(): void
    {
        $pesananModel = new PesananModel();
        $pesananModel->lepaskanKunciStokKedaluwarsa();

        $desaModel = new DesaModel();
        $statistik = $desaModel->statistikKabupaten();
        $desaAktif = $desaModel->semuaDesa('aktif');

        $produkModel = new ProdukModel();
        $produkUnggulan = $produkModel->katalogTayang([], 6);

        $this->view('katalog/beranda', [
            'judul'          => 'Beranda Portal Hasil Tani & Ternak Multi-Desa',
            'statistik'      => $statistik,
            'desaAktif'      => $desaAktif,
            'produkUnggulan' => $produkUnggulan,
        ]);
    }

    public function indeks(): void
    {
        $pesananModel = new PesananModel();
        $pesananModel->lepaskanKunciStokKedaluwarsa();

        $filter = [
            'q'               => trim((string) ($_GET['q'] ?? '')),
            'desa_id'         => (int) ($_GET['desa_id'] ?? 0),
            'kecamatan'       => trim((string) ($_GET['kecamatan'] ?? '')),
            'kategori'        => trim((string) ($_GET['kategori'] ?? '')),
            'satuan'          => trim((string) ($_GET['satuan'] ?? '')),
            'jenis_penawaran' => trim((string) ($_GET['jenis_penawaran'] ?? '')),
        ];

        $produkModel = new ProdukModel();
        $daftarProduk = $produkModel->katalogTayang($filter);

        $desaModel = new DesaModel();
        $daftarDesa = $desaModel->semuaDesa('aktif');

        $this->view('katalog/indeks', [
            'judul'           => 'Katalog Tani & Ternak Kabupaten Polewali Mandar',
            'filter'          => $filter,
            'daftarProduk'    => $daftarProduk,
            'daftarDesa'      => $daftarDesa,
            'daftarKecamatan' => daftar_kecamatan_polman(),
            'daftarSatuan'    => daftar_satuan_produk(),
        ]);
    }

    public function detail(): void
    {
        $pesananModel = new PesananModel();
        $pesananModel->lepaskanKunciStokKedaluwarsa();

        $id = (int) ($_GET['id'] ?? 0);
        $slug = trim((string) ($_GET['slug'] ?? ''));

        $produkModel = new ProdukModel();
        $produk = $produkModel->cariTayangDetail($id, $slug);

        if ($produk === null) {
            Session::flash('peringatan', 'Produk tidak ditemukan atau belum disetujui tayang oleh BUMDes.');
            $this->redirect('katalog');
        }

        $this->view('katalog/detail', [
            'judul'  => (string) $produk['nama_produk'],
            'produk' => $produk,
        ]);
    }

    public function daftarDesa(): void
    {
        $kecamatan = trim((string) ($_GET['kecamatan'] ?? ''));
        $desaModel = new DesaModel();
        $daftarDesa = $desaModel->semuaDesa('aktif', $kecamatan !== '' ? $kecamatan : null);

        $this->view('katalog/daftar_desa', [
            'judul'             => 'Daftar Etalase Resmi BUMDes Desa se-Polewali Mandar',
            'daftarDesa'        => $daftarDesa,
            'kecamatanTerpilih' => $kecamatan,
            'daftarKecamatan'   => daftar_kecamatan_polman(),
        ]);
    }

    public function etalaseDesa(): void
    {
        $slug = trim((string) ($_GET['slug'] ?? ''));
        $desaModel = new DesaModel();
        $desa = $desaModel->cariBySlug($slug);

        if ($desa === null || $desa['status_isolasi'] !== 'aktif') {
            Session::flash('peringatan', 'Etalase desa tersebut belum aktif atau tidak ditemukan.');
            $this->redirect('desa/daftar');
        }

        $produkModel = new ProdukModel();
        $daftarProduk = $produkModel->katalogTayang(['desa_id' => (int) $desa['id']]);

        $this->view('katalog/etalase_desa', [
            'judul'        => 'Etalase ' . $desa['nama_bumdes'] . ' (' . $desa['nama_desa'] . ')',
            'desa'         => $desa,
            'daftarProduk' => $daftarProduk,
        ]);
    }
}
