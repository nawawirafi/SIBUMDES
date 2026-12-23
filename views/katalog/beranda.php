<?php
declare(strict_types=1);

use function App\Core\e;
use function App\Core\route_url;
use function App\Core\rupiah;
?>
<section class="hero-section">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="hero-pill">Kabupaten Polewali Mandar • Platform Multi-Tenant BUMDes</span>
            <h1 class="hero-title">Pasar Terpadu Hasil Tani &amp; Ternak Desa Berjaminan Kualitas BUMDes</h1>
            <p class="hero-subtitle">
                Beli hasil panen segar dan ternak pilihan langsung dari petani &amp; peternak desa di Polewali Mandar. Setiap komoditas dikurasi fisik oleh BUMDes, dilindungi penguncian stok <em>anti-double-booking</em>, dan menjamin pembagian hasil transparan bagi warga desa.
            </p>

            <form method="GET" action="<?= e(route_url('katalog')) ?>" class="hero-search" role="search">
                <input type="hidden" name="r" value="katalog">
                <label for="cari-beranda" class="sr-only">Cari komoditas tani atau ternak</label>
                <input
                    type="search"
                    id="cari-beranda"
                    name="q"
                    class="form-control"
                    placeholder="Cari beras Wonomulyo, sapi kurban, kambing Mandar, pisang..."
                >
                <button type="submit" class="btn btn-accent">Telusuri Katalog</button>
            </form>

            <div class="hero-cta-row">
                <a href="<?= e(route_url('katalog')) ?>" class="btn btn-light">Jelajahi Semua Produk</a>
                <a href="<?= e(route_url('auth/daftar')) ?>" class="btn btn-outline-light">Gabung Sebagai Warga Pemasok</a>
            </div>
        </div>

        <div class="hero-stats-panel">
            <div class="hero-stat-box">
                <span>BUMDes Desa Aktif</span>
                <strong><?= e((string) $statistik['desa_aktif']) ?> Desa</strong>
                <small>Ruang data terisolasi per <code>desa_id</code></small>
            </div>
            <div class="hero-stat-box">
                <span>Komoditas Terkurasi</span>
                <strong><?= e((string) $statistik['produk_tayang']) ?> Produk</strong>
                <small>Stok Siap &amp; Pre-Order Panen</small>
            </div>
            <div class="hero-stat-box">
                <span>Pemasok Petani &amp; Peternak</span>
                <strong><?= e((string) $statistik['total_warga']) ?> Warga</strong>
                <small>Harga dasar warga 100% utuh</small>
            </div>
            <div class="hero-stat-box">
                <span>Hak Bersih Warga Tersalurkan</span>
                <strong><?= e(rupiah($statistik['total_hak_warga'])) ?></strong>
                <small>Tercatat otomatis di Buku Kas Desa</small>
            </div>
        </div>
    </div>
</section>

<section class="container section-pad">
    <div class="section-head">
        <div>
            <span class="badge badge-success">4 Titik Kontrol Utama Sistem</span>
            <h2 class="section-title">Alur Kerja Transparan dari Desa ke Pembeli</h2>
        </div>
    </div>

    <div class="pillars-grid">
        <article class="pillar-card">
            <span class="pillar-num">01</span>
            <h3>Isolasi Data Multi-Desa</h3>
            <p>Setiap BUMDes di Polewali Mandar memiliki lingkungan kerja terisolasi melalui <code>desa_id</code> resmi dan SK legalitas desa.</p>
        </article>
        <article class="pillar-card">
            <span class="pillar-num">02</span>
            <h3>Kurasi Fisik &amp; Kesehatan</h3>
            <p>Admin BUMDes memeriksa fisik stok, sertifikat kesehatan ternak, kewajaran harga, dan menetapkan margin jasa kelola resmi.</p>
        </article>
        <article class="pillar-card">
            <span class="pillar-num">03</span>
            <h3>Anti-Double-Booking Stok</h3>
            <p>Penguncian baris database (<em>Row Locking</em>) mencegah dua pembeli memesan satu ekor sapi/kambing yang sama secara bersamaan.</p>
        </article>
        <article class="pillar-card">
            <span class="pillar-num">04</span>
            <h3>Pemisahan Bagi Hasil Otomatis</h3>
            <p>Saat serah terima selesai, sistem otomatis memisahkan Hak Bersih Warga dan Margin BUMDes ke dalam Buku Kas Transparan.</p>
        </article>
    </div>
</section>

<section class="section-muted section-pad">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="badge badge-info">Komoditas Pilihan</span>
                <h2 class="section-title">Hasil Tani &amp; Ternak Terkurasi BUMDes</h2>
                <p class="text-muted">Siap dipesan dengan skema QRIS/Transfer BUMDes, DP Ternak/Pre-Order, maupun COD Titik Kumpul Desa.</p>
            </div>
            <a href="<?= e(route_url('katalog')) ?>" class="btn btn-outline">Lihat Seluruh Katalog &rarr;</a>
        </div>

        <?php if ($produkUnggulan === []): ?>
            <div class="card card-pad">
                <div class="empty-state">
                    <h3>Belum Ada Produk Tayang</h3>
                    <p>Produk warga yang telah lulus kurasi Admin BUMDes akan tampil secara otomatis di katalog ini.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($produkUnggulan as $item): ?>
                    <?php require __DIR__ . '/_kartu_produk.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="container section-pad">
    <div class="section-head">
        <div>
            <span class="badge badge-warning">Etalase Resmi Desa</span>
            <h2 class="section-title">Jaringan BUMDes Aktif di Kabupaten Polewali Mandar</h2>
        </div>
        <a href="<?= e(route_url('desa/daftar')) ?>" class="btn btn-outline">Semua Etalase Desa &rarr;</a>
    </div>

    <?php if ($desaAktif === []): ?>
        <div class="empty-state">
            <h3>Belum Ada Etalase BUMDes Aktif</h3>
            <p>Etalase desa akan tampil segera setelah Admin BUMDes mengaktifkan konfigurasi rekening dan titik kumpul.</p>
        </div>
    <?php else: ?>
        <div class="village-grid">
            <?php foreach (array_slice($desaAktif, 0, 6) as $d): ?>
                <article class="card card-pad village-card">
                    <div class="village-card-top">
                        <span class="badge badge-success">Kec. <?= e((string) $d['kecamatan']) ?></span>
                        <code><?= e((string) $d['kode_desa']) ?></code>
                    </div>
                    <h3><?= e((string) $d['nama_desa']) ?></h3>
                    <p class="village-bumdes"><?= e((string) $d['nama_bumdes']) ?></p>
                    <p class="text-muted" style="font-size: 0.9rem;"><?= e((string) ($d['deskripsi_desa'] ?? 'Etalase resmi hasil pertanian dan peternakan masyarakat desa.')) ?></p>
                    <div class="village-card-foot">
                        <span><strong><?= e((string) $d['jumlah_produk_tayang']) ?></strong> Produk Tayang</span>
                        <a href="<?= e(route_url('desa/etalase', ['slug' => (string) $d['slug']])) ?>" class="btn btn-outline btn-sm">Buka Etalase</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
