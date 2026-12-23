<?php
declare(strict_types=1);

/**
 * Front Controller Utama — SIBUMDES Kabupaten Polewali Mandar
 * Arsitektur PHP 8.x MVC Murni (NaRa Flow v3.0)
 */

$basePath = dirname(__DIR__);

// Autoloader PSR-4 ringan untuk namespace App\
spl_autoload_register(static function (string $class) use ($basePath): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = $basePath . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once $basePath . '/app/Core/Helpers.php';

use App\Core\Env;
use App\Core\Router;
use App\Core\Session;

Env::load($basePath);
date_default_timezone_set(Env::get('APP_TIMEZONE', 'Asia/Makassar'));
Session::start();

$router = new Router();

// Pendaftaran rute modul yang tersedia secara bertahap sesuai arsitektur MVC
if (class_exists(\App\Controllers\KatalogController::class)) {
    $router->get('beranda', \App\Controllers\KatalogController::class, 'beranda');
    $router->get('katalog', \App\Controllers\KatalogController::class, 'indeks');
    $router->get('produk/detail', \App\Controllers\KatalogController::class, 'detail');
    $router->get('desa/etalase', \App\Controllers\KatalogController::class, 'etalaseDesa');
    $router->get('desa/daftar', \App\Controllers\KatalogController::class, 'daftarDesa');
}

if (class_exists(\App\Controllers\AuthController::class)) {
    $router->get('auth/masuk', \App\Controllers\AuthController::class, 'formMasuk');
    $router->post('auth/masuk', \App\Controllers\AuthController::class, 'prosesMasuk');
    $router->get('auth/daftar', \App\Controllers\AuthController::class, 'formDaftar');
    $router->post('auth/daftar', \App\Controllers\AuthController::class, 'prosesDaftar');
    $router->post('auth/keluar', \App\Controllers\AuthController::class, 'keluar');
}

if (class_exists(\App\Controllers\SuperAdminController::class)) {
    $router->get('superadmin/dashboard', \App\Controllers\SuperAdminController::class, 'dashboard');
    $router->get('superadmin/desa/tambah', \App\Controllers\SuperAdminController::class, 'formTambahDesa');
    $router->post('superadmin/desa/simpan', \App\Controllers\SuperAdminController::class, 'simpanDesa');
    $router->post('superadmin/desa/status', \App\Controllers\SuperAdminController::class, 'ubahStatusDesa');
}

if (class_exists(\App\Controllers\BumdesController::class)) {
    $router->get('bumdes/dashboard', \App\Controllers\BumdesController::class, 'dashboard');
    $router->get('bumdes/konfigurasi', \App\Controllers\BumdesController::class, 'formKonfigurasi');
    $router->post('bumdes/konfigurasi', \App\Controllers\BumdesController::class, 'simpanKonfigurasi');
    $router->get('bumdes/kurasi', \App\Controllers\BumdesController::class, 'daftarKurasi');
    $router->post('bumdes/kurasi/setujui', \App\Controllers\BumdesController::class, 'setujuiProduk');
    $router->post('bumdes/kurasi/revisi', \App\Controllers\BumdesController::class, 'mintaRevisi');
    $router->get('bumdes/pesanan', \App\Controllers\BumdesController::class, 'daftarPesanan');
    $router->post('bumdes/pesanan/verifikasi-bayar', \App\Controllers\BumdesController::class, 'verifikasiPembayaran');
    $router->post('bumdes/pesanan/batalkan', \App\Controllers\BumdesController::class, 'batalkanPesanan');
    $router->post('bumdes/pesanan/serah-terima', \App\Controllers\BumdesController::class, 'tandaiSiapSerahTerima');
    $router->post('bumdes/pesanan/mediasi', \App\Controllers\BumdesController::class, 'simpanMediasi');
    $router->get('bumdes/buku-kas', \App\Controllers\BumdesController::class, 'bukuKas');
    $router->post('bumdes/buku-kas/cairkan', \App\Controllers\BumdesController::class, 'cairkanHakWarga');
}

if (class_exists(\App\Controllers\WargaController::class)) {
    $router->get('warga/dashboard', \App\Controllers\WargaController::class, 'dashboard');
    $router->get('warga/produk/tambah', \App\Controllers\WargaController::class, 'formTambahProduk');
    $router->post('warga/produk/simpan', \App\Controllers\WargaController::class, 'simpanProduk');
    $router->get('warga/produk/edit', \App\Controllers\WargaController::class, 'formEditProduk');
    $router->post('warga/produk/perbarui', \App\Controllers\WargaController::class, 'perbaruiProduk');
    $router->get('warga/pesanan', \App\Controllers\WargaController::class, 'pesananMasuk');
    $router->get('warga/bagi-hasil', \App\Controllers\WargaController::class, 'laporanBagiHasil');
}

if (class_exists(\App\Controllers\PesananController::class)) {
    $router->post('pesanan/checkout', \App\Controllers\PesananController::class, 'checkout');
    $router->get('pesanan/detail', \App\Controllers\PesananController::class, 'detail');
    $router->get('pesanan/saya', \App\Controllers\PesananController::class, 'pesananSaya');
    $router->post('pesanan/konfirmasi-bayar', \App\Controllers\PesananController::class, 'unggahKonfirmasiBayar');
    $router->post('pesanan/konfirmasi-terima', \App\Controllers\PesananController::class, 'konfirmasiDiterima');
    $router->post('pesanan/lapor-kendala', \App\Controllers\PesananController::class, 'laporkanKendala');
}

try {
    $router->dispatch();
} catch (\Throwable $exception) {
    http_response_code(503);
    $errorView = $basePath . '/views/errors/503.php';
    $pesanKesalahan = $exception->getMessage();
    if (is_file($errorView)) {
        require $errorView;
    } else {
        echo htmlspecialchars($pesanKesalahan, ENT_QUOTES, 'UTF-8');
    }
}
