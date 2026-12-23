<?php
declare(strict_types=1);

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
                Isolasi Sesi Terkunci: <code>desa_id #<?= e((string) $desa['id']) ?></code> • <?= e((string) $desa['kode_desa']) ?>
            </span>
            <h1 class="page-title"><?= e((string) $desa['nama_bumdes']) ?></h1>
            <p class="text-muted">
                <?= e((string) $desa['nama_desa']) ?>, Kecamatan <?= e((string) $desa['kecamatan']) ?> •
                Titik Kumpul: <strong><?= e((string) ($desa['titik_kumpul'] ?: 'Belum diatur')) ?></strong>
            </p>
        </div>
        <div class="header-actions">
            <a href="<?= e(route_url('desa/etalase', ['slug' => (string) $desa['slug']])) ?>" class="btn btn-outline">Lihat Etalase Publik</a>
            <a href="<?= e(route_url('bumdes/konfigurasi')) ?>" class="btn btn-primary">Pengaturan Rekening &amp; QRIS</a>
        </div>
    </div>

    <?php if (($desa['status_isolasi'] ?? '') === 'konfigurasi_awal'): ?>
        <div class="alert-box alert-warning" style="margin-bottom: 1.5rem;">
            <strong>Konfigurasi Awal Belum Lengkap:</strong> Etalase desa Anda belum aktif di katalog publik.
            <a href="<?= e(route_url('bumdes/konfigurasi')) ?>" class="link-primary"><strong>Lengkapi Rekening, QRIS &amp; Titik Kumpul sekarang &rarr;</strong></a>
        </div>
    <?php endif; ?>

    <div class="stats-grid">
        <article class="stat-card">
            <span class="stat-label">Antrean Kurasi Warga</span>
            <strong class="stat-value"><?= e((string) $statProduk['menunggu_verifikasi']) ?> Produk</strong>
            <small class="stat-meta"><?= e((string) $statProduk['tayang']) ?> Produk aktif tayang • <?= e((string) $statProduk['perlu_revisi']) ?> revisi</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Verifikasi Bayar &amp; Stok Kunci</span>
            <strong class="stat-value"><?= e((string) $statPesanan['menunggu_bayar']) ?> Pesanan</strong>
            <small class="stat-meta"><?= e((string) $statProduk['total_stok_terkunci']) ?> unit stok sedang dikunci aman</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Hak Bersih Warga Desa</span>
            <strong class="stat-value"><?= e(rupiah($statKas['total_hak_warga'])) ?></strong>
            <small class="stat-meta">Belum cair: <?= e(rupiah($statKas['belum_dicairkan_rp'])) ?></small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Pendapatan Margin BUMDes</span>
            <strong class="stat-value text-success"><?= e(rupiah($statKas['total_margin'])) ?></strong>
            <small class="stat-meta">Total omzet desa: <?= e(rupiah($statKas['total_transaksi'])) ?></small>
        </article>
    </div>

    <div class="split-grid" style="margin-top: 1.75rem;">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Pengajuan Produk Warga Menunggu Kurasi</h2>
                    <p class="text-muted">Verifikasi fisik &amp; tetapkan margin jasa kelola sebelum produk tayang.</p>
                </div>
                <a href="<?= e(route_url('bumdes/kurasi')) ?>" class="btn btn-outline btn-sm">Buka Panel Kurasi</a>
            </div>

            <?php if ($antreanKurasi === []): ?>
                <div class="empty-state empty-state-compact">
                    <h3>Antrean Kurasi Bersih</h3>
                    <p>Seluruh pengajuan hasil tani dan ternak warga desa Anda sudah diverifikasi.</p>
                </div>
            <?php else: ?>
                <div class="stack-list">
                    <?php foreach (array_slice($antreanKurasi, 0, 5) as $item): ?>
                        <div class="list-row">
                            <div>
                                <strong><?= e((string) $item['nama_produk']) ?></strong>
                                <div class="text-muted" style="font-size: 0.88rem;">
                                    Oleh <?= e((string) $item['nama_warga']) ?> • Harga dasar: <strong><?= e(rupiah($item['harga_dasar_warga'])) ?></strong> / <?= e(label_satuan((string) $item['satuan'])) ?>
                                </div>
                            </div>
                            <a href="<?= e(route_url('bumdes/kurasi')) ?>" class="btn btn-primary btn-sm">Periksa</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2 class="section-title">Log Notifikasi WhatsApp Desa</h2>
                    <p class="text-muted">Riwayat pesan WA otomatis kurasi, pesanan, dan pencairan warga.</p>
                </div>
            </div>

            <?php if ($logWa === []): ?>
                <div class="empty-state empty-state-compact">
                    <h3>Belum Ada Riwayat Notifikasi WA</h3>
                    <p>Notifikasi WhatsApp otomatis akan tercatat saat warga mengajukan produk atau transaksi berlangsung.</p>
                </div>
            <?php else: ?>
                <div class="stack-list">
                    <?php foreach ($logWa as $wa): ?>
                        <div class="list-row">
                            <div>
                                <strong><?= e((string) $wa['nama_penerima']) ?></strong>
                                <span class="badge badge-neutral"><?= e((string) $wa['tujuan_peran']) ?></span>
                                <div class="text-muted" style="font-size: 0.83rem;">
                                    <?= e(format_tanggal((string) $wa['dibuat_pada'], true)) ?>
                                </div>
                            </div>
                            <a href="<?= e((string) $wa['tautan_wa']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-wa btn-sm">Kirim WA</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
