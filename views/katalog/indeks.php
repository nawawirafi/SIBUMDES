<?php
declare(strict_types=1);

use function App\Core\e;
use function App\Core\route_url;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-success">Tahap 3.1 Flowchart • Pencarian Multi-Filter</span>
            <h1 class="page-title">Portal Katalog Kabupaten Polewali Mandar</h1>
            <p class="text-muted">Telusuri komoditas hasil pertanian dan peternakan yang telah lulus verifikasi kualitas Admin BUMDes dari berbagai desa.</p>
        </div>
    </div>

    <form method="GET" action="<?= e(route_url('katalog')) ?>" class="card card-pad filter-bar" role="search">
        <input type="hidden" name="r" value="katalog">
        <div class="filter-grid">
            <div class="form-group">
                <label for="f_q" class="form-label">Kata Kunci</label>
                <input type="search" id="f_q" name="q" value="<?= e((string) $filter['q']) ?>" class="form-control" placeholder="Sapi, beras, jagung, kambing...">
            </div>

            <div class="form-group">
                <label for="f_desa" class="form-label">Desa BUMDes</label>
                <select id="f_desa" name="desa_id" class="form-control">
                    <option value="">Semua Desa Aktif</option>
                    <?php foreach ($daftarDesa as $d): ?>
                        <option value="<?= e((string) $d['id']) ?>" <?= (int) $filter['desa_id'] === (int) $d['id'] ? 'selected' : '' ?>>
                            <?= e((string) $d['nama_desa']) ?> (<?= e((string) $d['kecamatan']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="f_kec" class="form-label">Kecamatan</label>
                <select id="f_kec" name="kecamatan" class="form-control">
                    <option value="">Seluruh Polewali Mandar</option>
                    <?php foreach ($daftarKecamatan as $kec): ?>
                        <option value="<?= e($kec) ?>" <?= $filter['kecamatan'] === $kec ? 'selected' : '' ?>><?= e($kec) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="f_kat" class="form-label">Kategori</label>
                <select id="f_kat" name="kategori" class="form-control">
                    <option value="">Tani &amp; Ternak</option>
                    <option value="tani" <?= $filter['kategori'] === 'tani' ? 'selected' : '' ?>>Hasil Tani</option>
                    <option value="ternak" <?= $filter['kategori'] === 'ternak' ? 'selected' : '' ?>>Hasil Ternak</option>
                </select>
            </div>

            <div class="form-group">
                <label for="f_satuan" class="form-label">Satuan</label>
                <select id="f_satuan" name="satuan" class="form-control">
                    <option value="">Semua Satuan</option>
                    <?php foreach ($daftarSatuan as $kodeSat => $namaSat): ?>
                        <option value="<?= e($kodeSat) ?>" <?= $filter['satuan'] === $kodeSat ? 'selected' : '' ?>><?= e($namaSat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="f_jenis" class="form-label">Status Penawaran</label>
                <select id="f_jenis" name="jenis_penawaran" class="form-control">
                    <option value="">Stok Siap &amp; Pre-Order</option>
                    <option value="stok_siap" <?= $filter['jenis_penawaran'] === 'stok_siap' ? 'selected' : '' ?>>Stok Siap</option>
                    <option value="pre_order" <?= $filter['jenis_penawaran'] === 'pre_order' ? 'selected' : '' ?>>Pre-Order Panen</option>
                </select>
            </div>
        </div>

        <div class="filter-actions">
            <span class="text-muted">Menampilkan <strong><?= count($daftarProduk) ?></strong> komoditas terkurasi</span>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= e(route_url('katalog')) ?>" class="btn btn-outline btn-sm">Reset Filter</a>
                <button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
            </div>
        </div>
    </form>

    <div style="margin-top: 1.75rem;">
        <?php if ($daftarProduk === []): ?>
            <div class="card card-pad">
                <div class="empty-state">
                    <h3>Komoditas Tidak Ditemukan</h3>
                    <p>Belum ada produk tayang yang cocok dengan kombinasi filter pencarian Anda.</p>
                    <a href="<?= e(route_url('katalog')) ?>" class="btn btn-primary">Tampilkan Semua Produk</a>
                </div>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($daftarProduk as $item): ?>
                    <?php require __DIR__ . '/_kartu_produk.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
