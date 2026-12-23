<?php
declare(strict_types=1);

use function App\Core\e;
use function App\Core\route_url;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-success">Jaringan Multi-Tenant Kabupaten Polewali Mandar</span>
            <h1 class="page-title">Etalase Resmi BUMDes Desa</h1>
            <p class="text-muted">Setiap desa memiliki ruang etalase mandiri yang dikelola oleh BUMDes resmi berlegalitas SK Desa.</p>
        </div>
    </div>

    <form method="GET" action="<?= e(route_url('desa/daftar')) ?>" class="card card-pad" style="margin-bottom: 1.75rem;">
        <input type="hidden" name="r" value="desa/daftar">
        <div class="input-action-row" style="max-width: 520px;">
            <label for="pilih_kec" class="sr-only">Filter berdasarkan kecamatan</label>
            <select id="pilih_kec" name="kecamatan" class="form-control">
                <option value="">Semua Kecamatan di Polewali Mandar</option>
                <?php foreach ($daftarKecamatan as $kec): ?>
                    <option value="<?= e($kec) ?>" <?= $kecamatanTerpilih === $kec ? 'selected' : '' ?>>Kecamatan <?= e($kec) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($kecamatanTerpilih !== ''): ?>
                <a href="<?= e(route_url('desa/daftar')) ?>" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($daftarDesa === []): ?>
        <div class="card card-pad">
            <div class="empty-state">
                <h3>Belum Ada BUMDes Aktif pada Kecamatan Ini</h3>
                <p>Pilih kecamatan lain atau lihat seluruh etalase desa aktif di Kabupaten Polewali Mandar.</p>
                <a href="<?= e(route_url('desa/daftar')) ?>" class="btn btn-primary">Lihat Semua Desa Aktif</a>
            </div>
        </div>
    <?php else: ?>
        <div class="village-grid">
            <?php foreach ($daftarDesa as $d): ?>
                <article class="card card-pad village-card">
                    <div class="village-card-top">
                        <span class="badge badge-success">Kec. <?= e((string) $d['kecamatan']) ?></span>
                        <code><?= e((string) $d['kode_desa']) ?></code>
                    </div>
                    <h2><?= e((string) $d['nama_desa']) ?></h2>
                    <p class="village-bumdes"><?= e((string) $d['nama_bumdes']) ?></p>
                    <p class="text-muted" style="font-size: 0.9rem;"><?= e((string) ($d['deskripsi_desa'] ?? 'Etalase resmi hasil pertanian dan peternakan desa.')) ?></p>
                    <p class="text-muted" style="font-size: 0.83rem;">
                        <strong>Titik Kumpul:</strong> <?= e((string) ($d['titik_kumpul'] ?? '-')) ?>
                    </p>
                    <div class="village-card-foot">
                        <span><strong><?= e((string) $d['jumlah_produk_tayang']) ?></strong> Komoditas Tayang</span>
                        <a href="<?= e(route_url('desa/etalase', ['slug' => (string) $d['slug']])) ?>" class="btn btn-primary btn-sm">Kunjungi Etalase</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
