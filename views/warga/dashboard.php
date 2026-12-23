<?php
declare(strict_types=1);

use function App\Core\badge_status_kurasi;
use function App\Core\base_url;
use function App\Core\e;
use function App\Core\format_tanggal;
use function App\Core\label_satuan;
use function App\Core\route_url;
use function App\Core\rupiah;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-success">
                Ruang Warga Terisolasi • <?= e((string) ($desa['nama_desa'] ?? 'Desa')) ?> (<code>desa_id #<?= e((string) ($desa['id'] ?? '')) ?></code>)
            </span>
            <h1 class="page-title">Panel Warga Petani &amp; Peternak</h1>
            <p class="text-muted">Ajukan penawaran hasil panen atau ternak Anda ke <strong><?= e((string) ($desa['nama_bumdes'] ?? 'BUMDes')) ?></strong>, pantau status kurasi, dan cek pencairan bagi hasil transparan.</p>
        </div>
        <div class="header-actions">
            <a href="<?= e(route_url('warga/produk/tambah')) ?>" class="btn btn-primary">+ Ajukan Produk Tani / Ternak</a>
        </div>
    </div>

    <div class="stats-grid">
        <article class="stat-card">
            <span class="stat-label">Total Pengajuan Produk</span>
            <strong class="stat-value"><?= count($daftarProduk) ?> Produk</strong>
            <small class="stat-meta">Dalam ruang data <?= e((string) ($desa['nama_desa'] ?? '')) ?></small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Pesanan Masuk</span>
            <strong class="stat-value"><?= e((string) $jumlahPesananAktif) ?> Pesanan</strong>
            <small class="stat-meta"><a href="<?= e(route_url('warga/pesanan')) ?>" class="link-primary">Lihat daftar penyiapan &rarr;</a></small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Hak Bersih Sudah Cair</span>
            <strong class="stat-value"><?= e(rupiah($ringkasanBagiHasil['sudah_dicairkan'])) ?></strong>
            <small class="stat-meta">Total akumulasi: <?= e(rupiah($ringkasanBagiHasil['total_hak_bersih'])) ?></small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Menunggu Pencairan BUMDes</span>
            <strong class="stat-value"><?= e(rupiah($ringkasanBagiHasil['belum_dicairkan'])) ?></strong>
            <small class="stat-meta"><a href="<?= e(route_url('warga/bagi-hasil')) ?>" class="link-primary">Detail buku bagi hasil &rarr;</a></small>
        </article>
    </div>

    <div class="card card-pad" style="margin-top: 1.75rem;">
        <div class="section-head">
            <div>
                <h2 class="section-title">Daftar Produk &amp; Status Kurasi BUMDes</h2>
                <p class="text-muted">Produk yang ditandai <em>Perlu Revisi</em> dapat segera Anda perbaiki dan ajukan ulang.</p>
            </div>
        </div>

        <?php if ($daftarProduk === []): ?>
            <div class="empty-state">
                <h3>Belum Ada Produk yang Diajukan</h3>
                <p>Mulai pasarkan hasil pertanian atau peternakan Anda melalui etalase resmi BUMDes ke seluruh Kabupaten Polewali Mandar.</p>
                <a href="<?= e(route_url('warga/produk/tambah')) ?>" class="btn btn-primary">Ajukan Produk Pertama Saya</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Produk &amp; Kode</th>
                            <th>Kategori &amp; Penawaran</th>
                            <th>Harga Dasar Warga</th>
                            <th>Harga Tayang BUMDes</th>
                            <th>Stok / Terkunci</th>
                            <th>Status Kurasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarProduk as $p): ?>
                            <?php $badge = badge_status_kurasi((string) $p['status_kurasi']); ?>
                            <tr>
                                <td>
                                    <div class="item-cell">
                                        <?php if (!empty($p['foto_produk'])): ?>
                                            <img src="<?= e(base_url((string) $p['foto_produk'])) ?>" alt="<?= e((string) $p['nama_produk']) ?>" class="thumb-sm" loading="lazy">
                                        <?php endif; ?>
                                        <div>
                                            <strong><?= e((string) $p['nama_produk']) ?></strong><br>
                                            <code><?= e((string) $p['kode_produk']) ?></code>
                                        </div>
                                    </div>
                                    <?php if (!empty($p['catatan_revisi'])): ?>
                                        <div class="alert-box alert-danger" style="margin-top: 0.5rem; padding: 0.5rem 0.75rem; font-size: 0.85rem;">
                                            <strong>Catatan Revisi BUMDes:</strong> <?= e((string) $p['catatan_revisi']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-neutral"><?= e(ucfirst((string) $p['kategori'])) ?></span>
                                    <span class="badge <?= $p['jenis_penawaran'] === 'pre_order' ? 'badge-info' : 'badge-success' ?>">
                                        <?= $p['jenis_penawaran'] === 'pre_order' ? 'Pre-Order Panen' : 'Stok Siap' ?>
                                    </span>
                                    <?php if (!empty($p['estimasi_panen'])): ?>
                                        <br><small class="text-muted">Panen: <?= e(format_tanggal((string) $p['estimasi_panen'])) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= e(rupiah($p['harga_dasar_warga'])) ?></strong>
                                    <small class="text-muted">/ <?= e(label_satuan((string) $p['satuan'])) ?></small>
                                </td>
                                <td>
                                    <?php if ($p['status_kurasi'] === 'tayang'): ?>
                                        <strong><?= e(rupiah($p['harga_tayang'])) ?></strong><br>
                                        <small class="text-muted">Margin BUMDes: <?= e(rupiah($p['margin_bumdes'])) ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">Menunggu kurasi</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= e((string) $p['stok_tersedia']) ?></strong> <?= e(label_satuan((string) $p['satuan'])) ?>
                                    <?php if ((int) $p['stok_terkunci'] > 0): ?>
                                        <br><span class="badge badge-warning"><?= e((string) $p['stok_terkunci']) ?> Terkunci Checkout</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= e($badge['kelas']) ?>"><?= e($badge['label']) ?></span>
                                </td>
                                <td>
                                    <?php if ((int) $p['stok_terkunci'] === 0): ?>
                                        <a href="<?= e(route_url('warga/produk/edit', ['id' => (int) $p['id']])) ?>" class="btn btn-outline btn-sm">
                                            <?= $p['status_kurasi'] === 'perlu_revisi' ? 'Perbaiki & Ajukan' : 'Ubah Data' ?>
                                        </a>
                                    <?php else: ?>
                                        <small class="text-muted">Terkunci transaksi</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
