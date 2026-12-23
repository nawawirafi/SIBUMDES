<?php
declare(strict_types=1);

use function App\Core\badge_status_pesanan;
use function App\Core\e;
use function App\Core\format_tanggal;
use function App\Core\label_metode_serah_terima;
use function App\Core\label_satuan;
use function App\Core\route_url;
use function App\Core\rupiah;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-info">Tahap 4.1 Flowchart • Penyiapan Komoditas Warga</span>
            <h1 class="page-title">Pesanan Masuk atas Produk Saya</h1>
            <p class="text-muted">Siapkan hasil panen atau ternak untuk pesanan yang telah berstatus <strong>Diproses BUMDes</strong>.</p>
        </div>
        <a href="<?= e(route_url('warga/dashboard')) ?>" class="btn btn-outline">&larr; Panel Warga</a>
    </div>

    <div class="card card-pad">
        <?php if ($daftarPesanan === []): ?>
            <div class="empty-state">
                <h3>Belum Ada Pesanan pada Komoditas Anda</h3>
                <p>Pesanan pembeli atas komoditas Anda yang telah tayang akan otomatis muncul di halaman ini.</p>
                <a href="<?= e(route_url('warga/dashboard')) ?>" class="btn btn-outline">Kembali ke Panel Warga</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode &amp; Tanggal</th>
                            <th>Produk &amp; Jumlah</th>
                            <th>Pembeli &amp; Serah Terima</th>
                            <th>Hak Bersih Warga</th>
                            <th>Status Pesanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarPesanan as $ps): ?>
                            <?php $badge = badge_status_pesanan((string) $ps['status_pesanan']); ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $ps['kode_pesanan']) ?></strong><br>
                                    <small class="text-muted"><?= e(format_tanggal((string) $ps['dibuat_pada'], true)) ?></small>
                                </td>
                                <td>
                                    <strong><?= e((string) $ps['nama_produk']) ?></strong><br>
                                    <span><?= e((string) $ps['jumlah']) ?> <?= e(label_satuan((string) $ps['satuan'])) ?></span>
                                </td>
                                <td>
                                    <strong><?= e((string) $ps['nama_pembeli']) ?></strong><br>
                                    <small class="text-muted"><?= e(label_metode_serah_terima((string) $ps['metode_serah_terima'])) ?></small>
                                </td>
                                <td>
                                    <strong class="text-success"><?= e(rupiah($ps['total_hak_warga'])) ?></strong>
                                </td>
                                <td>
                                    <span class="badge <?= e($badge['kelas']) ?>"><?= e($badge['label']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
