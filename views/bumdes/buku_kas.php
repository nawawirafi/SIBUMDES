<?php
declare(strict_types=1);

use App\Core\Csrf;
use function App\Core\e;
use function App\Core\format_tanggal;
use function App\Core\route_url;
use function App\Core\rupiah;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-success">Tahap 4.4 &amp; 4.5 Flowchart • Titik Kontrol #4 Transparansi Desa</span>
            <h1 class="page-title">Buku Kas BUMDes &amp; Pencairan Bagi Hasil Warga</h1>
            <p class="text-muted">
                Laporan keuangan transparan <strong><?= e((string) ($desa['nama_bumdes'] ?? 'BUMDes')) ?></strong> (<code>desa_id #<?= e((string) ($desa['id'] ?? '')) ?></code>).
                Setiap catatan berasal dari transaksi terkunci selesai dan tidak dapat dihapus (<em>immutable audit</em>).
            </p>
        </div>
        <a href="<?= e(route_url('bumdes/dashboard')) ?>" class="btn btn-outline">&larr; Dashboard BUMDes</a>
    </div>

    <div class="stats-grid">
        <article class="stat-card">
            <span class="stat-label">Total Nilai Transaksi Selesai</span>
            <strong class="stat-value"><?= e(rupiah($ringkasan['total_transaksi'])) ?></strong>
            <small class="stat-meta"><?= e((string) $ringkasan['jumlah_catatan']) ?> Transaksi terkunci selesai</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Total Hak Bersih Warga</span>
            <strong class="stat-value"><?= e(rupiah($ringkasan['total_hak_warga'])) ?></strong>
            <small class="stat-meta">Telah cair: <?= e(rupiah($ringkasan['sudah_dicairkan_rp'])) ?></small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Menunggu Dicairkan ke Warga</span>
            <strong class="stat-value text-warning"><?= e(rupiah($ringkasan['belum_dicairkan_rp'])) ?></strong>
            <small class="stat-meta">Siap disalurkan ke petani/peternak</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Pendapatan Margin Jasa BUMDes</span>
            <strong class="stat-value text-success"><?= e(rupiah($ringkasan['total_margin'])) ?></strong>
            <small class="stat-meta">Pendapatan asli unit usaha BUMDes</small>
        </article>
    </div>

    <div class="card card-pad" style="margin-top: 1.75rem;">
        <h2 class="section-title" style="margin-bottom: 1rem;">Jurnal Pemisahan Dana Otomatis &amp; Jadwal Pencairan</h2>

        <?php if ($daftarKas === []): ?>
            <div class="empty-state">
                <h3>Buku Kas Masih Kosong</h3>
                <p>Pemisahan otomatis Hak Bersih Warga dan Margin Jasa Kelola BUMDes akan langsung tercatat di sini saat pesanan dikonfirmasi selesai oleh pembeli.</p>
                <a href="<?= e(route_url('bumdes/pesanan')) ?>" class="btn btn-outline">Lihat Daftar Pesanan</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Referensi &amp; Tanggal</th>
                            <th>Pesanan &amp; Komoditas</th>
                            <th>Warga Pemasok</th>
                            <th>Total Bayar</th>
                            <th>Hak Bersih Warga</th>
                            <th>Margin BUMDes</th>
                            <th>Status &amp; Aksi Pencairan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarKas as $k): ?>
                            <tr>
                                <td>
                                    <code><?= e((string) $k['nomor_referensi']) ?></code><br>
                                    <small class="text-muted"><?= e(format_tanggal((string) $k['dicatat_pada'], true)) ?></small>
                                </td>
                                <td>
                                    <strong><?= e((string) $k['kode_pesanan']) ?></strong><br>
                                    <small><?= e((string) $k['nama_produk']) ?> (<?= e((string) $k['jumlah']) ?> <?= e((string) $k['satuan']) ?>)</small>
                                </td>
                                <td>
                                    <strong><?= e((string) $k['nama_warga']) ?></strong><br>
                                    <small class="text-muted">WA: <?= e((string) $k['wa_warga']) ?></small>
                                </td>
                                <td><?= e(rupiah($k['total_transaksi'])) ?></td>
                                <td><strong class="text-success"><?= e(rupiah($k['hak_bersih_warga'])) ?></strong></td>
                                <td><strong><?= e(rupiah($k['margin_jasa_bumdes'])) ?></strong></td>
                                <td>
                                    <?php if ($k['status_pencairan_warga'] === 'sudah_dicairkan'): ?>
                                        <span class="badge badge-success">Sudah Dicairkan</span><br>
                                        <small class="text-muted"><?= e(format_tanggal((string) $k['tanggal_pencairan'], true)) ?></small>
                                    <?php else: ?>
                                        <form method="POST" action="<?= e(route_url('bumdes/buku-kas/cairkan')) ?>" class="inline-form">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="kas_id" value="<?= e((string) $k['id']) ?>">
                                            <input type="hidden" name="catatan_kas" value="Dicairkan penuh kepada <?= e((string) $k['nama_warga']) ?> oleh bendahara BUMDes.">
                                            <button
                                                type="submit"
                                                class="btn btn-primary btn-sm"
                                                data-confirm="Catat pencairan Hak Bersih Warga sebesar <?= e(rupiah($k['hak_bersih_warga'])) ?> kepada <?= e((string) $k['nama_warga']) ?>?"
                                            >Cairkan Hak Warga</button>
                                        </form>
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
