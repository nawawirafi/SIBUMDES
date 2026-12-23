<?php
declare(strict_types=1);

use function App\Core\e;
use function App\Core\format_tanggal;
use function App\Core\route_url;
use function App\Core\rupiah;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-success">Tahap 4.4 &amp; 4.5 Flowchart • Transparansi Keuangan Warga</span>
            <h1 class="page-title">Laporan Bagi Hasil &amp; Pencairan Hak Warga</h1>
            <p class="text-muted">Setiap pesanan yang selesai otomatis memisahkan <strong>Hak Bersih Warga</strong> dan <strong>Margin Jasa Kelola BUMDes</strong> secara transparan.</p>
        </div>
        <a href="<?= e(route_url('warga/dashboard')) ?>" class="btn btn-outline">&larr; Panel Warga</a>
    </div>

    <div class="stats-grid stats-grid-3">
        <article class="stat-card">
            <span class="stat-label">Total Hak Bersih Tercatat</span>
            <strong class="stat-value"><?= e(rupiah($ringkasan['total_hak_bersih'])) ?></strong>
            <small class="stat-meta">100% harga dasar warga tanpa potongan tersembunyi</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Sudah Dicairkan BUMDes</span>
            <strong class="stat-value text-success"><?= e(rupiah($ringkasan['sudah_dicairkan'])) ?></strong>
            <small class="stat-meta">Telah diterima oleh warga pemasok</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Menunggu Jadwal Pencairan</span>
            <strong class="stat-value"><?= e(rupiah($ringkasan['belum_dicairkan'])) ?></strong>
            <small class="stat-meta">Siap dicairkan bendahara BUMDes desa</small>
        </article>
    </div>

    <div class="card card-pad" style="margin-top: 1.75rem;">
        <h2 class="section-title" style="margin-bottom: 1rem;">Rincian Buku Bagi Hasil Komoditas Saya</h2>

        <?php if ($riwayatKas === []): ?>
            <div class="empty-state">
                <h3>Belum Ada Riwayat Transaksi Selesai</h3>
                <p>Data pemisahan dana otomatis akan tercatat di sini segera setelah pesanan pembeli selesai diserahterimakan.</p>
                <a href="<?= e(route_url('warga/pesanan')) ?>" class="btn btn-outline">Cek Pesanan Aktif</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No. Referensi Kas</th>
                            <th>Pesanan &amp; Produk</th>
                            <th>Total Bayar Pembeli</th>
                            <th>Hak Bersih Warga</th>
                            <th>Margin Jasa BUMDes</th>
                            <th>Status Pencairan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayatKas as $k): ?>
                            <tr>
                                <td>
                                    <code><?= e((string) $k['nomor_referensi']) ?></code><br>
                                    <small class="text-muted"><?= e(format_tanggal((string) $k['dicatat_pada'], true)) ?></small>
                                </td>
                                <td>
                                    <strong><?= e((string) $k['nama_produk']) ?></strong><br>
                                    <small class="text-muted"><?= e((string) $k['kode_pesanan']) ?> • <?= e((string) $k['jumlah']) ?> satuan</small>
                                </td>
                                <td><?= e(rupiah($k['total_transaksi'])) ?></td>
                                <td><strong class="text-success"><?= e(rupiah($k['hak_bersih_warga'])) ?></strong></td>
                                <td><?= e(rupiah($k['margin_jasa_bumdes'])) ?></td>
                                <td>
                                    <?php if ($k['status_pencairan_warga'] === 'sudah_dicairkan'): ?>
                                        <span class="badge badge-success">Sudah Dicairkan</span><br>
                                        <small class="text-muted"><?= e(format_tanggal((string) $k['tanggal_pencairan'])) ?></small>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Menunggu Pencairan</span>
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
