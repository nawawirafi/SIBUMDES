<?php
declare(strict_types=1);

use function App\Core\base_url;
use function App\Core\e;
use function App\Core\format_tanggal;
use function App\Core\label_satuan;
use function App\Core\route_url;
use function App\Core\rupiah;

/** @var array<string, mixed> $item */
$stokHabis = (int) $item['stok_tersedia'] <= 0;
$isTernak = ($item['kategori'] ?? '') === 'ternak';
$isPreOrder = ($item['jenis_penawaran'] ?? '') === 'pre_order';
?>
<article class="product-card">
    <a href="<?= e(route_url('produk/detail', ['slug' => (string) $item['slug_produk']])) ?>" class="product-media">
        <?php if (!empty($item['foto_produk'])): ?>
            <img
                src="<?= e(base_url((string) $item['foto_produk'])) ?>"
                alt="<?= e((string) $item['nama_produk']) ?>"
                loading="lazy"
            >
        <?php else: ?>
            <div class="product-placeholder <?= $isTernak ? 'placeholder-ternak' : 'placeholder-tani' ?>" aria-hidden="true">
                <?php if ($isTernak): ?>
                    <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="M19 7l2-3-3 1-2-2H8L6 5 3 4l2 3v5c0 4 3 7 7 7s7-3 7-7V7z"/>
                        <circle cx="9.5" cy="11" r="1"/>
                        <circle cx="14.5" cy="11" r="1"/>
                        <path d="M10 15h4"/>
                    </svg>
                <?php else: ?>
                    <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="M12 22V10"/>
                        <path d="M12 13C7 13 4 9 4 4c5 0 8 3 8 9z"/>
                        <path d="M12 16c5 0 8-4 8-9-5 0-8 3-8 9z"/>
                    </svg>
                <?php endif; ?>
                <span><?= $isTernak ? 'Ternak Terkurasi BUMDes' : 'Hasil Tani Segar Desa' ?></span>
            </div>
        <?php endif; ?>

        <div class="product-badges">
            <span class="badge <?= $isPreOrder ? 'badge-info' : 'badge-success' ?>">
                <?= $isPreOrder ? 'Pre-Order Panen' : 'Stok Siap' ?>
            </span>
            <span class="badge badge-dark"><?= $isTernak ? 'Ternak' : 'Tani' ?></span>
        </div>
    </a>

    <div class="product-body">
        <div class="product-village">
            <a href="<?= e(route_url('desa/etalase', ['slug' => (string) $item['slug_desa']])) ?>">
                <?= e((string) $item['nama_desa']) ?> • Kec. <?= e((string) $item['kecamatan']) ?>
            </a>
        </div>

        <h3 class="product-title">
            <a href="<?= e(route_url('produk/detail', ['slug' => (string) $item['slug_produk']])) ?>">
                <?= e((string) $item['nama_produk']) ?>
            </a>
        </h3>

        <?php if ($isTernak && !empty($item['ras_ternak'])): ?>
            <p class="product-spec">
                <?= e((string) $item['ras_ternak']) ?> • <?= e((string) $item['umur_ternak']) ?> • <?= e((string) $item['berat_ternak_kg']) ?> kg
            </p>
        <?php elseif ($isPreOrder && !empty($item['estimasi_panen'])): ?>
            <p class="product-spec">
                Estimasi Panen: <strong><?= e(format_tanggal((string) $item['estimasi_panen'])) ?></strong>
            </p>
        <?php else: ?>
            <p class="product-spec">
                Terverifikasi: <?= e((string) $item['nama_bumdes']) ?>
            </p>
        <?php endif; ?>

        <div class="product-price-row">
            <div>
                <strong class="product-price"><?= e(rupiah($item['harga_tayang'])) ?></strong>
                <span class="product-unit">/ <?= e(label_satuan((string) $item['satuan'])) ?></span>
            </div>
            <div class="product-stock">
                <?php if ($stokHabis): ?>
                    <span class="badge badge-danger">Stok Dikunci / Habis</span>
                <?php else: ?>
                    <span class="stock-pill">Tersedia <?= e((string) $item['stok_tersedia']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <a href="<?= e(route_url('produk/detail', ['slug' => (string) $item['slug_produk']])) ?>" class="btn <?= $stokHabis ? 'btn-outline' : 'btn-primary' ?> btn-block btn-sm">
            <?= $stokHabis ? 'Lihat Detail Status Stok' : 'Lihat Detail & Pesan' ?>
        </a>
    </div>
</article>
