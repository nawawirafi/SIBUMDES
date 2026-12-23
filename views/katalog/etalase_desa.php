<?php
declare(strict_types=1);

use App\Core\WhatsAppHelper;
use function App\Core\e;
use function App\Core\route_url;
?>
<section class="village-banner">
    <div class="container">
        <span class="badge badge-success">Etalase Resmi BUMDes • <?= e((string) $desa['kode_desa']) ?></span>
        <h1 class="page-title" style="color: #fff; margin-top: 0.6rem;"><?= e((string) $desa['nama_bumdes']) ?></h1>
        <p style="color: rgba(255,255,255,0.9); max-width: 740px;">
            <strong><?= e((string) $desa['nama_desa']) ?>, Kecamatan <?= e((string) $desa['kecamatan']) ?>, Kabupaten Polewali Mandar</strong><br>
            <?= e((string) ($desa['deskripsi_desa'] ?? '')) ?>
        </p>
        <div class="village-meta-bar">
            <span>SK Legalitas: <strong><?= e((string) $desa['nomor_sk_bumdes']) ?></strong></span>
            <span>Titik Kumpul: <strong><?= e((string) ($desa['titik_kumpul'] ?? '-')) ?></strong></span>
            <?php if (!empty($desa['kontak_whatsapp'])): ?>
                <a
                    href="<?= e(WhatsAppHelper::buildUrl((string) $desa['kontak_whatsapp'], 'Halo Admin ' . $desa['nama_bumdes'] . ', saya ingin bertanya mengenai komoditas di Etalase SIBUMDES.')) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-wa btn-sm"
                >Hubungi WA BUMDes</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="container section-pad">
    <div class="section-head">
        <div>
            <h2 class="section-title">Katalog Komoditas <?= e((string) $desa['nama_desa']) ?> (<?= count($daftarProduk) ?>)</h2>
            <p class="text-muted">Seluruh produk di bawah ini dikelola dan dijamin kualitasnya oleh <?= e((string) $desa['nama_bumdes']) ?>.</p>
        </div>
        <a href="<?= e(route_url('desa/daftar')) ?>" class="btn btn-outline">&larr; Semua Etalase Desa</a>
    </div>

    <?php if ($daftarProduk === []): ?>
        <div class="card card-pad">
            <div class="empty-state">
                <h3>Belum Ada Komoditas Tayang di Desa Ini</h3>
                <p>Produk warga <?= e((string) $desa['nama_desa']) ?> yang telah selesai diverifikasi BUMDes akan segera hadir di halaman ini.</p>
                <a href="<?= e(route_url('katalog')) ?>" class="btn btn-primary">Jelajahi Portal Kabupaten</a>
            </div>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($daftarProduk as $item): ?>
                <?php require __DIR__ . '/_kartu_produk.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
