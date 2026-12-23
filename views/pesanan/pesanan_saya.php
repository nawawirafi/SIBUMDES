<?php
declare(strict_types=1);

use function App\Core\badge_status_pesanan;
use function App\Core\e;
use function App\Core\format_tanggal;
use function App\Core\label_satuan;
use function App\Core\route_url;
use function App\Core\rupiah;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-info">Pelacakan &amp; Konfirmasi Pembeli</span>
            <h1 class="page-title">Lacak &amp; Kelola Pesanan Saya</h1>
            <p class="text-muted">Cek status verifikasi pembayaran BUMDes, unggah bukti bayar, atau konfirmasi barang telah diterima.</p>
        </div>
        <a href="<?= e(route_url('katalog')) ?>" class="btn btn-primary">+ Belanja Komoditas Lain</a>
    </div>

    <div class="card card-pad" style="margin-bottom: 1.75rem;">
        <h2 class="section-subtitle">Cari Pesanan dengan Kode Invoice &amp; Nomor WhatsApp</h2>
        <form method="GET" action="<?= e(route_url('pesanan/detail')) ?>" class="form-row-3">
            <input type="hidden" name="r" value="pesanan/detail">
            <div class="form-group">
                <label for="kode_cari" class="form-label">Kode Pesanan</label>
                <input type="text" id="kode_cari" name="kode" value="<?= e($kodeAwal) ?>" class="form-control" placeholder="Contoh: INV-PLM-20261224-A1B2" required>
            </div>
            <div class="form-group">
                <label for="wa_cari" class="form-label">Nomor WhatsApp Pembeli</label>
                <input type="tel" id="wa_cari" name="wa" class="form-control" placeholder="Nomor WA saat checkout" required>
            </div>
            <div class="form-group" style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-primary btn-block">Buka Detail Pesanan</button>
            </div>
        </form>
    </div>

    <div class="card card-pad">
        <h2 class="section-title" style="margin-bottom: 1rem;">Daftar Pesanan pada Akun / Sesi Anda</h2>

        <?php if ($daftarPesanan === []): ?>
            <div class="empty-state">
                <h3>Belum Ada Riwayat Pesanan</h3>
                <p>Pesanan yang Anda buat akan tampil di sini, atau gunakan formulir pencarian Kode Invoice di atas.</p>
                <a href="<?= e(route_url('katalog')) ?>" class="btn btn-primary">Mulai Telusuri Katalog</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode Pesanan</th>
                            <th>Komoditas &amp; BUMDes</th>
                            <th>Total Nilai</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarPesanan as $ps): ?>
                            <?php
                            $badge = badge_status_pesanan((string) $ps['status_pesanan']);
                            $kodePs = (string) $ps['kode_pesanan'];
                            $tok = isset($tamuTokens[$kodePs]) ? (string) $tamuTokens[$kodePs] : (string) ($ps['token_akses'] ?? '');
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e($kodePs) ?></strong><br>
                                    <small class="text-muted"><?= e(format_tanggal((string) $ps['dibuat_pada'], true)) ?></small>
                                </td>
                                <td>
                                    <strong><?= e((string) $ps['nama_produk']) ?></strong> (<?= e((string) $ps['jumlah']) ?> <?= e(label_satuan((string) $ps['satuan'])) ?>)<br>
                                    <small class="text-muted"><?= e((string) $ps['nama_bumdes']) ?> • <?= e((string) $ps['nama_desa']) ?></small>
                                </td>
                                <td><strong><?= e(rupiah($ps['total_bayar'])) ?></strong></td>
                                <td><span class="badge <?= e($badge['kelas']) ?>"><?= e($badge['label']) ?></span></td>
                                <td>
                                    <a href="<?= e(route_url('pesanan/detail', ['kode' => $kodePs, 'token' => $tok])) ?>" class="btn btn-outline btn-sm">Detail &amp; Konfirmasi</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
