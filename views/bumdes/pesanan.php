<?php
declare(strict_types=1);

use App\Core\Csrf;
use function App\Core\badge_status_pesanan;
use function App\Core\base_url;
use function App\Core\e;
use function App\Core\format_tanggal;
use function App\Core\label_metode_pembayaran;
use function App\Core\label_metode_serah_terima;
use function App\Core\label_satuan;
use function App\Core\route_url;
use function App\Core\rupiah;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-info">Tahap 3.4 &amp; 4.2 Flowchart • Pengelolaan Transaksi Desa</span>
            <h1 class="page-title">Verifikasi Pembayaran, Serah Terima &amp; Mediasi</h1>
            <p class="text-muted">Kelola pesanan pembeli khusus pada ruang data BUMDes desa Anda. Pembatalan otomatis melepas kunci stok kembali ke katalog.</p>
        </div>
        <a href="<?= e(route_url('bumdes/dashboard')) ?>" class="btn btn-outline">&larr; Dashboard BUMDes</a>
    </div>

    <div class="filter-pills">
        <a href="<?= e(route_url('bumdes/pesanan')) ?>" class="pill <?= $statusFilter === '' ? 'active' : '' ?>">Semua Pesanan</a>
        <a href="<?= e(route_url('bumdes/pesanan', ['status' => 'menunggu_bayar'])) ?>" class="pill <?= $statusFilter === 'menunggu_bayar' ? 'active' : '' ?>">Menunggu Verifikasi Bayar</a>
        <a href="<?= e(route_url('bumdes/pesanan', ['status' => 'diproses_bumdes'])) ?>" class="pill <?= $statusFilter === 'diproses_bumdes' ? 'active' : '' ?>">Diproses BUMDes</a>
        <a href="<?= e(route_url('bumdes/pesanan', ['status' => 'siap_serah_terima'])) ?>" class="pill <?= $statusFilter === 'siap_serah_terima' ? 'active' : '' ?>">Siap Serah Terima</a>
        <a href="<?= e(route_url('bumdes/pesanan', ['status' => 'mediasi_kendala'])) ?>" class="pill <?= $statusFilter === 'mediasi_kendala' ? 'active' : '' ?>">Mediasi Kendala</a>
        <a href="<?= e(route_url('bumdes/pesanan', ['status' => 'selesai'])) ?>" class="pill <?= $statusFilter === 'selesai' ? 'active' : '' ?>">Selesai (Terkunci)</a>
    </div>

    <?php if ($daftarPesanan === []): ?>
        <div class="card card-pad">
            <div class="empty-state">
                <h3>Belum Ada Pesanan pada Filter Ini</h3>
                <p>Pesanan pembeli pada etalase desa Anda akan muncul secara otomatis di halaman ini.</p>
                <a href="<?= e(route_url('bumdes/pesanan')) ?>" class="btn btn-outline">Tampilkan Semua Pesanan</a>
            </div>
        </div>
    <?php else: ?>
        <div class="curation-stack">
            <?php foreach ($daftarPesanan as $ps): ?>
                <?php $badge = badge_status_pesanan((string) $ps['status_pesanan']); ?>
                <article class="card card-pad">
                    <div class="curation-header">
                        <div>
                            <span class="badge <?= e($badge['kelas']) ?>"><?= e($badge['label']) ?></span>
                            <?php if ((int) $ps['dikunci_selesai'] === 1): ?>
                                <span class="badge badge-dark">Dikunci Selesai</span>
                            <?php endif; ?>
                            <h2 class="curation-title"><?= e((string) $ps['kode_pesanan']) ?> — <?= e((string) $ps['nama_produk']) ?></h2>
                            <p class="text-muted" style="margin: 0.25rem 0 0;">
                                Pembeli: <strong><?= e((string) $ps['nama_pembeli']) ?></strong> (WA: <?= e((string) $ps['whatsapp_pembeli']) ?>) •
                                Pemasok Warga: <strong><?= e((string) $ps['nama_warga']) ?></strong>
                            </p>
                        </div>
                        <div class="price-box">
                            <span class="text-muted"><?= e((string) $ps['jumlah']) ?> <?= e(label_satuan((string) $ps['satuan'])) ?></span>
                            <strong>Total: <?= e(rupiah($ps['total_bayar'])) ?></strong>
                            <small class="text-muted">Hak Warga: <?= e(rupiah($ps['total_hak_warga'])) ?> • Margin: <?= e(rupiah($ps['total_margin_bumdes'])) ?></small>
                        </div>
                    </div>

                    <div class="meta-list" style="margin-top: 0.85rem;">
                        <div><strong>Skema Pembayaran:</strong> <?= e(label_metode_pembayaran((string) $ps['metode_pembayaran'])) ?>
                            <?php if ($ps['metode_pembayaran'] === 'dp_ternak_preorder'): ?>
                                (DP: <strong><?= e(rupiah($ps['nominal_dp'])) ?></strong>, Sisa: <?= e(rupiah($ps['sisa_pelunasan'])) ?>)
                            <?php endif; ?>
                        </div>
                        <div><strong>Serah Terima:</strong> <?= e(label_metode_serah_terima((string) $ps['metode_serah_terima'])) ?> — <?= e((string) $ps['alamat_pembeli']) ?></div>
                        <?php if (!empty($ps['catatan_pembayaran'])): ?>
                            <div><strong>Konfirmasi Pembeli:</strong> "<?= e((string) $ps['catatan_pembayaran']) ?>"</div>
                        <?php endif; ?>
                        <?php if (!empty($ps['bukti_pembayaran'])): ?>
                            <div style="margin-top: 0.5rem;">
                                <a href="<?= e(base_url((string) $ps['bukti_pembayaran'])) ?>" target="_blank" rel="noopener noreferrer" class="link-primary"><strong>Lihat Foto Bukti Pembayaran &nearr;</strong></a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($ps['catatan_kendala'])): ?>
                        <div class="alert-box alert-danger" style="margin-top: 0.85rem;">
                            <strong>Kendala Dilaporkan Pembeli:</strong> <?= e((string) $ps['catatan_kendala']) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Tombol Tindakan Kontekstual Admin BUMDes -->
                    <?php if ($ps['status_pesanan'] === 'menunggu_bayar'): ?>
                        <div class="curation-actions-grid" style="margin-top: 1rem;">
                            <form method="POST" action="<?= e(route_url('bumdes/pesanan/verifikasi-bayar')) ?>" class="action-panel action-approve">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="pesanan_id" value="<?= e((string) $ps['id']) ?>">
                                <p style="margin: 0 0 0.5rem; font-size: 0.9rem;">Pembayaran transfer/DP atau jadwal COD valid?</p>
                                <button type="submit" class="btn btn-primary">Verifikasi Valid &amp; Proses ke Warga</button>
                            </form>

                            <form method="POST" action="<?= e(route_url('bumdes/pesanan/batalkan')) ?>" class="action-panel action-revise">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="pesanan_id" value="<?= e((string) $ps['id']) ?>">
                                <div class="input-action-row">
                                    <input type="text" name="alasan_batal" class="form-control" placeholder="Alasan pembatalan..." value="Pembayaran tidak valid / kedaluwarsa">
                                    <button
                                        type="submit"
                                        class="btn btn-danger-soft"
                                        data-confirm="Batalkan pesanan <?= e((string) $ps['kode_pesanan']) ?> dan lepas kembali kunci stok ke katalog?"
                                    >Batalkan &amp; Lepas Stok</button>
                                </div>
                            </form>
                        </div>
                    <?php elseif ($ps['status_pesanan'] === 'diproses_bumdes'): ?>
                        <div style="margin-top: 1rem; display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <form method="POST" action="<?= e(route_url('bumdes/pesanan/serah-terima')) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="pesanan_id" value="<?= e((string) $ps['id']) ?>">
                                <button type="submit" class="btn btn-primary">Tandai Komoditas Siap Serah Terima</button>
                            </form>
                        </div>
                    <?php elseif ($ps['status_pesanan'] === 'mediasi_kendala'): ?>
                        <form method="POST" action="<?= e(route_url('bumdes/pesanan/mediasi')) ?>" class="action-panel action-approve" style="margin-top: 1rem;">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="pesanan_id" value="<?= e((string) $ps['id']) ?>">
                            <label class="form-label">Catat Hasil Mediasi &amp; Penyelesaian BUMDes</label>
                            <div class="input-action-row">
                                <input type="text" name="catatan_mediasi" class="form-control" placeholder="Contoh: Selisih timbangan telah diganti bersama warga pemasok di titik kumpul" required>
                                <button type="submit" class="btn btn-primary">Simpan Resolusi Mediasi</button>
                            </div>
                        </form>
                    <?php elseif ($ps['status_pesanan'] === 'selesai'): ?>
                        <div style="margin-top: 0.75rem; font-size: 0.88rem;" class="text-success">
                            Transaksi selesai pada <?= e(format_tanggal((string) $ps['selesai_pada'], true)) ?> dan telah tercatat otomatis di <a href="<?= e(route_url('bumdes/buku-kas')) ?>" class="link-primary"><strong>Buku Kas Desa</strong></a>.
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
