<?php
declare(strict_types=1);

use App\Core\Csrf;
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
            <span class="badge badge-info">Tahap 2.4 &amp; 2.5 Flowchart • Isolasi <code>desa_id #<?= e((string) ($desa['id'] ?? '')) ?></code></span>
            <h1 class="page-title">Kurasi Kualitas &amp; Penetapan Margin BUMDes</h1>
            <p class="text-muted">Periksa keabsahan fisik stok, kesehatan ternak, dan kewajaran harga warga sebelum ditayangkan di etalase <strong><?= e((string) ($desa['nama_desa'] ?? '')) ?></strong> dan portal Kabupaten Polewali Mandar.</p>
        </div>
        <a href="<?= e(route_url('bumdes/dashboard')) ?>" class="btn btn-outline">&larr; Dashboard BUMDes</a>
    </div>

    <div class="filter-pills" role="navigation" aria-label="Filter status kurasi">
        <a href="<?= e(route_url('bumdes/kurasi')) ?>" class="pill <?= $statusFilter === '' ? 'active' : '' ?>">Semua Pengajuan</a>
        <a href="<?= e(route_url('bumdes/kurasi', ['status' => 'menunggu_verifikasi'])) ?>" class="pill <?= $statusFilter === 'menunggu_verifikasi' ? 'active' : '' ?>">Menunggu Verifikasi</a>
        <a href="<?= e(route_url('bumdes/kurasi', ['status' => 'perlu_revisi'])) ?>" class="pill <?= $statusFilter === 'perlu_revisi' ? 'active' : '' ?>">Perlu Revisi</a>
        <a href="<?= e(route_url('bumdes/kurasi', ['status' => 'tayang'])) ?>" class="pill <?= $statusFilter === 'tayang' ? 'active' : '' ?>">Sudah Tayang</a>
    </div>

    <?php if ($daftarProduk === []): ?>
        <div class="card card-pad">
            <div class="empty-state">
                <h3>Tidak Ada Produk pada Filter Ini</h3>
                <p>Belum ada pengajuan produk warga di desa Anda yang sesuai dengan status terpilih.</p>
                <a href="<?= e(route_url('bumdes/kurasi')) ?>" class="btn btn-outline">Tampilkan Semua Produk Desa</a>
            </div>
        </div>
    <?php else: ?>
        <div class="curation-stack">
            <?php foreach ($daftarProduk as $p): ?>
                <?php $badge = badge_status_kurasi((string) $p['status_kurasi']); ?>
                <article class="card card-pad curation-card">
                    <div class="curation-header">
                        <div>
                            <span class="badge <?= e($badge['kelas']) ?>"><?= e($badge['label']) ?></span>
                            <span class="badge badge-neutral"><?= e(ucfirst((string) $p['kategori'])) ?></span>
                            <span class="badge <?= $p['jenis_penawaran'] === 'pre_order' ? 'badge-info' : 'badge-success' ?>">
                                <?= $p['jenis_penawaran'] === 'pre_order' ? 'Pre-Order Panen' : 'Stok Siap' ?>
                            </span>
                            <h2 class="curation-title"><?= e((string) $p['nama_produk']) ?> <small>(<code><?= e((string) $p['kode_produk']) ?></code>)</small></h2>
                            <p class="text-muted" style="margin: 0.25rem 0 0;">
                                Pemasok Warga: <strong><?= e((string) $p['nama_warga']) ?></strong> (WA: <?= e((string) $p['wa_warga']) ?>) •
                                Stok: <strong><?= e((string) $p['stok_tersedia']) ?> <?= e(label_satuan((string) $p['satuan'])) ?></strong>
                            </p>
                        </div>
                        <div class="price-box">
                            <span class="text-muted">Harga Dasar Warga</span>
                            <strong><?= e(rupiah($p['harga_dasar_warga'])) ?> <small>/ <?= e(label_satuan((string) $p['satuan'])) ?></small></strong>
                            <?php if ($p['status_kurasi'] === 'tayang'): ?>
                                <span class="text-success" style="font-size: 0.88rem;">
                                    Tayang: <strong><?= e(rupiah($p['harga_tayang'])) ?></strong> (Margin: <?= e(rupiah($p['margin_bumdes'])) ?>)
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="curation-body">
                        <?php if (!empty($p['foto_produk'])): ?>
                            <img src="<?= e(base_url((string) $p['foto_produk'])) ?>" alt="<?= e((string) $p['nama_produk']) ?>" class="thumb-lg" loading="lazy">
                        <?php endif; ?>
                        <div class="curation-details">
                            <p><?= e((string) $p['deskripsi']) ?></p>
                            <ul class="meta-list">
                                <?php if (!empty($p['lokasi_kandang_lahan'])): ?>
                                    <li><strong>Lokasi Lahan/Kandang:</strong> <?= e((string) $p['lokasi_kandang_lahan']) ?></li>
                                <?php endif; ?>
                                <?php if (!empty($p['estimasi_panen'])): ?>
                                    <li><strong>Estimasi Tanggal Panen:</strong> <?= e(format_tanggal((string) $p['estimasi_panen'])) ?></li>
                                <?php endif; ?>
                                <?php if ($p['kategori'] === 'ternak'): ?>
                                    <li>
                                        <strong>Spesifikasi Ternak:</strong>
                                        Ras <?= e((string) $p['ras_ternak']) ?> •
                                        Umur <?= e((string) $p['umur_ternak']) ?> •
                                        Kelamin <?= e(ucfirst((string) $p['jenis_kelamin_ternak'])) ?> •
                                        Bobot <?= e((string) $p['berat_ternak_kg']) ?> kg
                                    </li>
                                    <li><strong>Status Kesehatan:</strong> <?= e((string) $p['status_kesehatan']) ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="curation-actions-grid">
                        <!-- Form Setujui & Tetapkan Margin BUMDes -->
                        <form method="POST" action="<?= e(route_url('bumdes/kurasi/setujui')) ?>" class="action-panel action-approve">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="produk_id" value="<?= e((string) $p['id']) ?>">
                            <label for="margin_<?= e((string) $p['id']) ?>" class="form-label">
                                Tetapkan Margin Jasa Kelola BUMDes (Rp / <?= e(label_satuan((string) $p['satuan'])) ?>)
                            </label>
                            <div class="input-action-row">
                                <input
                                    type="number"
                                    id="margin_<?= e((string) $p['id']) ?>"
                                    name="margin_bumdes"
                                    min="0"
                                    step="500"
                                    value="<?= e((string) (int) ($p['margin_bumdes'] > 0 ? $p['margin_bumdes'] : round((float) $p['harga_dasar_warga'] * 0.05))) ?>"
                                    class="form-control"
                                    data-base-price="<?= e((string) (float) $p['harga_dasar_warga']) ?>"
                                    data-target-preview="#preview_tayang_<?= e((string) $p['id']) ?>"
                                    required
                                >
                                <button type="submit" class="btn btn-primary">
                                    <?= $p['status_kurasi'] === 'tayang' ? 'Perbarui Margin' : 'Setujui & Tayangkan' ?>
                                </button>
                            </div>
                            <small class="form-hint">
                                Estimasi Harga Tayang Katalog:
                                <strong id="preview_tayang_<?= e((string) $p['id']) ?>">
                                    <?= e(rupiah((float) $p['harga_dasar_warga'] + (float) ($p['margin_bumdes'] > 0 ? $p['margin_bumdes'] : round((float) $p['harga_dasar_warga'] * 0.05)))) ?>
                                </strong>
                            </small>
                        </form>

                        <!-- Form Tolak / Minta Revisi Warga -->
                        <form method="POST" action="<?= e(route_url('bumdes/kurasi/revisi')) ?>" class="action-panel action-revise">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="produk_id" value="<?= e((string) $p['id']) ?>">
                            <label for="revisi_<?= e((string) $p['id']) ?>" class="form-label">Tidak Valid? Kirim Catatan Revisi ke Warga</label>
                            <div class="input-action-row">
                                <input
                                    type="text"
                                    id="revisi_<?= e((string) $p['id']) ?>"
                                    name="catatan_revisi"
                                    value="<?= e((string) ($p['catatan_revisi'] ?? '')) ?>"
                                    class="form-control"
                                    placeholder="Contoh: Mohon lampirkan foto ternak tampak samping & cek bobot"
                                    required
                                >
                                <button
                                    type="submit"
                                    class="btn btn-danger-soft"
                                    data-confirm="Kembalikan produk <?= e((string) $p['nama_produk']) ?> ke warga dengan status Perlu Revisi?"
                                >Minta Revisi</button>
                            </div>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
