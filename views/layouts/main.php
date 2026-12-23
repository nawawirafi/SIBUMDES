<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use function App\Core\base_url;
use function App\Core\e;
use function App\Core\route_url;

$judulHalaman = isset($judul) && $judul !== ''
    ? $judul . ' — SIBUMDES Polewali Mandar'
    : 'SIBUMDES Polewali Mandar — Platform Hasil Tani & Ternak Multi-Desa';
$ruteAktif = isset($_GET['r']) ? trim((string) $_GET['r'], '/') : 'beranda';
if ($ruteAktif === '') {
    $ruteAktif = 'beranda';
}
$peran = Auth::role();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Platform Terpadu Penjualan Hasil Tani & Ternak Multi-Desa Berbasis BUMDes Kabupaten Polewali Mandar dengan Isolasi Data Desa, Kurasi Kualitas, Anti-Double-Booking, dan Bagi Hasil Transparan.">
    <title><?= e($judulHalaman) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('css/style.css')) ?>">
</head>
<body>
    <a class="skip-link" href="#konten-utama">Langsung ke konten utama</a>

    <header class="site-header">
        <div class="topbar">
            <div class="container topbar-inner">
                <span class="topbar-badge">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Portal Resmi BUMDes Multi-Desa • Kabupaten Polewali Mandar
                </span>
                <?php if ($penggunaAktif !== null): ?>
                    <span class="topbar-context">
                        Peran: <strong><?= e(strtoupper(str_replace('_', ' ', (string) $penggunaAktif['peran']))) ?></strong>
                        <?php if (!empty($penggunaAktif['nama_desa'])): ?>
                            • Isolasi Sesi: <strong><?= e((string) $penggunaAktif['nama_desa']) ?> (ID #<?= e((string) $penggunaAktif['desa_id']) ?>)</strong>
                        <?php endif; ?>
                    </span>
                <?php else: ?>
                    <span class="topbar-context">Kurasi Kualitas BUMDes • Stok Terkunci Aman • Bagi Hasil Transparan</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="container navbar">
            <a href="<?= e(route_url('beranda')) ?>" class="brand" aria-label="Beranda SIBUMDES Polewali Mandar">
                <span class="brand-logo" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2L3 7v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V7l-9-5z"/>
                        <path d="M8 14c1.5-2.5 4-4 8-4-1 3.5-3 6-6.5 6.5"/>
                        <path d="M9 17l3-3"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong>SIBUMDES Polman</strong>
                    <small>Tani &amp; Ternak Multi-Desa</small>
                </span>
            </a>

            <button type="button" class="nav-toggle" id="btn-nav-toggle" aria-expanded="false" aria-controls="nav-utama" aria-label="Buka menu navigasi">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>

            <nav class="nav-menu" id="nav-utama" aria-label="Navigasi Utama">
                <a href="<?= e(route_url('beranda')) ?>" class="nav-link <?= $ruteAktif === 'beranda' ? 'active' : '' ?>">Beranda</a>
                <a href="<?= e(route_url('katalog')) ?>" class="nav-link <?= str_starts_with($ruteAktif, 'katalog') || str_starts_with($ruteAktif, 'produk/') ? 'active' : '' ?>">Katalog Polman</a>
                <a href="<?= e(route_url('desa/daftar')) ?>" class="nav-link <?= str_starts_with($ruteAktif, 'desa/') ? 'active' : '' ?>">Etalase BUMDes</a>

                <?php if ($peran === 'super_admin'): ?>
                    <a href="<?= e(route_url('superadmin/dashboard')) ?>" class="nav-link nav-link-role <?= str_starts_with($ruteAktif, 'superadmin/') ? 'active' : '' ?>">Panel Kabupaten</a>
                <?php elseif ($peran === 'admin_bumdes'): ?>
                    <a href="<?= e(route_url('bumdes/dashboard')) ?>" class="nav-link nav-link-role <?= $ruteAktif === 'bumdes/dashboard' ? 'active' : '' ?>">Dashboard BUMDes</a>
                    <a href="<?= e(route_url('bumdes/kurasi')) ?>" class="nav-link <?= str_starts_with($ruteAktif, 'bumdes/kurasi') ? 'active' : '' ?>">Kurasi Produk</a>
                    <a href="<?= e(route_url('bumdes/pesanan')) ?>" class="nav-link <?= str_starts_with($ruteAktif, 'bumdes/pesanan') ? 'active' : '' ?>">Pesanan</a>
                    <a href="<?= e(route_url('bumdes/buku-kas')) ?>" class="nav-link <?= str_starts_with($ruteAktif, 'bumdes/buku-kas') ? 'active' : '' ?>">Buku Kas</a>
                <?php elseif ($peran === 'warga'): ?>
                    <a href="<?= e(route_url('warga/dashboard')) ?>" class="nav-link nav-link-role <?= $ruteAktif === 'warga/dashboard' ? 'active' : '' ?>">Panel Warga</a>
                    <a href="<?= e(route_url('warga/produk/tambah')) ?>" class="nav-link <?= str_starts_with($ruteAktif, 'warga/produk') ? 'active' : '' ?>">Jual Hasil</a>
                    <a href="<?= e(route_url('warga/pesanan')) ?>" class="nav-link <?= $ruteAktif === 'warga/pesanan' ? 'active' : '' ?>">Pesanan</a>
                    <a href="<?= e(route_url('warga/bagi-hasil')) ?>" class="nav-link <?= $ruteAktif === 'warga/bagi-hasil' ? 'active' : '' ?>">Bagi Hasil</a>
                <?php endif; ?>

                <?php if ($penggunaAktif !== null): ?>
                    <a href="<?= e(route_url('pesanan/saya')) ?>" class="nav-link <?= str_starts_with($ruteAktif, 'pesanan/') ? 'active' : '' ?>">Pesanan Saya</a>
                    <div class="nav-auth">
                        <span class="user-chip" title="<?= e((string) $penggunaAktif['email']) ?>">
                            <?= e((string) $penggunaAktif['nama_lengkap']) ?>
                        </span>
                        <form method="POST" action="<?= e(route_url('auth/keluar')) ?>" class="inline-form">
                            <?= Csrf::field() ?>
                            <button type="submit" class="btn btn-outline btn-sm">Keluar</button>
                        </form>
                    </div>
                <?php else: ?>
                    <a href="<?= e(route_url('pesanan/saya')) ?>" class="nav-link <?= str_starts_with($ruteAktif, 'pesanan/') ? 'active' : '' ?>">Lacak Pesanan</a>
                    <div class="nav-auth">
                        <a href="<?= e(route_url('auth/masuk')) ?>" class="btn btn-outline btn-sm">Masuk</a>
                        <a href="<?= e(route_url('auth/daftar')) ?>" class="btn btn-primary btn-sm">Daftar Akun</a>
                    </div>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <?php if (is_array($flash) && !empty($flash['pesan'])): ?>
        <div class="container flash-wrapper" role="status" aria-live="polite">
            <div class="toast-alert toast-<?= e($flash['tipe'] ?? 'info') ?>" id="flash-toast">
                <div class="toast-body">
                    <strong>
                        <?php
                        echo match ($flash['tipe'] ?? 'info') {
                            'sukses'     => 'Berhasil!',
                            'peringatan' => 'Perhatian:',
                            'bahaya'     => 'Kendala Validasi:',
                            default      => 'Informasi:',
                        };
                        ?>
                    </strong>
                    <span><?= e((string) $flash['pesan']) ?></span>
                    <?php if (!empty($flash['wa_url']) && $flash['wa_url'] !== '#'): ?>
                        <a href="<?= e((string) $flash['wa_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-wa btn-sm">
                            <?= e((string) ($flash['wa_label'] ?? 'Kirim Notifikasi WhatsApp')) ?>
                        </a>
                    <?php endif; ?>
                </div>
                <button type="button" class="toast-close" aria-label="Tutup notifikasi" data-dismiss-toast>&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <main id="konten-utama" class="main-content">
        <?= $kontenUtama ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div>
                <div class="footer-brand">
                    <strong>SIBUMDES Kabupaten Polewali Mandar</strong>
                </div>
                <p class="footer-desc">
                    Platform terpadu pemasaran hasil pertanian dan peternakan multi-desa berbasis BUMDes sebagai agregator kualitas, penjamin ketersediaan stok, dan pengelola laporan bagi hasil transparan.
                </p>
            </div>
            <div>
                <h3 class="footer-heading">4 Titik Kontrol Sistem</h3>
                <ul class="footer-list">
                    <li>Isolasi Multi-Tenant <code>desa_id</code> berbasis sesi server</li>
                    <li>Kurasi Fisik &amp; Penetapan Margin BUMDes</li>
                    <li>Anti-Double-Booking (Database Row Locking)</li>
                    <li>Pemisahan Otomatis Hak Warga &amp; Buku Kas</li>
                </ul>
            </div>
            <div>
                <h3 class="footer-heading">Akses Cepat</h3>
                <ul class="footer-list">
                    <li><a href="<?= e(route_url('katalog')) ?>">Portal Katalog Polewali Mandar</a></li>
                    <li><a href="<?= e(route_url('desa/daftar')) ?>">Daftar Etalase BUMDes Desa</a></li>
                    <li><a href="<?= e(route_url('pesanan/saya')) ?>">Pelacakan &amp; Konfirmasi Pesanan</a></li>
                    <li><a href="<?= e(route_url('auth/masuk')) ?>">Portal Pengelola &amp; Warga Desa</a></li>
                </ul>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>&copy; <?= date('Y') ?> SIBUMDES Kabupaten Polewali Mandar • Sulawesi Barat</span>
            <span>Standar Rekayasa Perangkat Lunak: <strong>NaRa Flow v3.0</strong></span>
        </div>
    </footer>

    <!-- Dialog Konfirmasi Aksi Sensitif -->
    <div class="modal-backdrop" id="modal-konfirmasi" hidden aria-hidden="true">
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-judul">
            <h3 id="modal-judul">Konfirmasi Tindakan</h3>
            <p id="modal-pesan">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" id="btn-modal-batal">Batal</button>
                <button type="button" class="btn btn-danger" id="btn-modal-lanjut">Ya, Lanjutkan</button>
            </div>
        </div>
    </div>

    <script src="<?= e(base_url('js/app.js')) ?>" defer></script>
</body>
</html>
