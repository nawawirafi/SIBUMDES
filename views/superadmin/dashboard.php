<?php
declare(strict_types=1);

use App\Core\Csrf;
use function App\Core\e;
use function App\Core\route_url;
use function App\Core\rupiah;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-info">Otoritas Tingkat Kabupaten • Alur 1 Flowchart</span>
            <h1 class="page-title">Panel Super Admin Kabupaten Polewali Mandar</h1>
            <p class="text-muted">Kelola pendaftaran desa baru, legalitas SK BUMDes, akun Admin BUMDes, serta pantau aktivasi isolasi <code>desa_id</code> di seluruh wilayah Polewali Mandar.</p>
        </div>
        <div class="header-actions">
            <a href="<?= e(route_url('superadmin/desa/tambah')) ?>" class="btn btn-primary">+ Daftarkan Desa &amp; BUMDes Baru</a>
        </div>
    </div>

    <div class="stats-grid">
        <article class="stat-card">
            <span class="stat-label">Total Desa Terdaftar</span>
            <strong class="stat-value"><?= e((string) $statistik['total_desa']) ?> Desa</strong>
            <small class="stat-meta"><?= e((string) $statistik['desa_aktif']) ?> Desa berstatus Isolasi Aktif</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Komoditas Tayang Polman</span>
            <strong class="stat-value"><?= e((string) $statistik['produk_tayang']) ?> Produk</strong>
            <small class="stat-meta">Dari <?= e((string) $statistik['total_warga']) ?> Warga Petani/Peternak</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Total Hak Bersih Warga</span>
            <strong class="stat-value"><?= e(rupiah($statistik['total_hak_warga'])) ?></strong>
            <small class="stat-meta">Transaksi selesai se-Polewali Mandar</small>
        </article>
        <article class="stat-card">
            <span class="stat-label">Akumulasi Margin BUMDes</span>
            <strong class="stat-value"><?= e(rupiah($statistik['total_margin_bumdes'])) ?></strong>
            <small class="stat-meta">Total perputaran: <?= e(rupiah($statistik['omzet_kabupaten'])) ?></small>
        </article>
    </div>

    <div class="card card-pad" style="margin-top: 1.75rem;">
        <div class="section-head">
            <div>
                <h2 class="section-title">Daftar Ruang Data Desa &amp; Status Isolasi BUMDes</h2>
                <p class="text-muted">Setiap desa memiliki <code>desa_id</code> dan alamat etalase (<code>slug</code>) tersendiri.</p>
            </div>
        </div>

        <?php if ($daftarDesa === []): ?>
            <div class="empty-state">
                <h3>Belum Ada Desa Terdaftar</h3>
                <p>Mulai dengan mendaftarkan desa pertama beserta nomor SK BUMDes dan akun pengelolanya.</p>
                <a href="<?= e(route_url('superadmin/desa/tambah')) ?>" class="btn btn-primary">Daftarkan Desa Pertama</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Identitas <code>desa_id</code></th>
                            <th>Desa &amp; Kecamatan</th>
                            <th>BUMDes &amp; Nomor SK</th>
                            <th>Admin Pengelola</th>
                            <th>Produk &amp; Warga</th>
                            <th>Status Isolasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarDesa as $desa): ?>
                            <tr>
                                <td>
                                    <strong>#<?= e((string) $desa['id']) ?></strong><br>
                                    <code><?= e((string) $desa['kode_desa']) ?></code>
                                </td>
                                <td>
                                    <strong><?= e((string) $desa['nama_desa']) ?></strong><br>
                                    <small class="text-muted">Kec. <?= e((string) $desa['kecamatan']) ?></small><br>
                                    <a href="<?= e(route_url('desa/etalase', ['slug' => (string) $desa['slug']])) ?>" class="link-primary">
                                        /<?= e((string) $desa['slug']) ?>
                                    </a>
                                </td>
                                <td>
                                    <strong><?= e((string) $desa['nama_bumdes']) ?></strong><br>
                                    <small class="text-muted">SK: <?= e((string) $desa['nomor_sk_bumdes']) ?></small>
                                </td>
                                <td>
                                    <?= e((string) ($desa['nama_admin_bumdes'] ?? '-')) ?><br>
                                    <small class="text-muted"><?= e((string) ($desa['email_admin_bumdes'] ?? '-')) ?></small>
                                </td>
                                <td>
                                    <?= e((string) $desa['jumlah_produk_tayang']) ?> Produk Tayang<br>
                                    <small class="text-muted"><?= e((string) $desa['jumlah_warga']) ?> Warga Terdaftar</small>
                                </td>
                                <td>
                                    <?php if ($desa['status_isolasi'] === 'aktif'): ?>
                                        <span class="badge badge-success">Isolasi Aktif</span>
                                    <?php elseif ($desa['status_isolasi'] === 'konfigurasi_awal'): ?>
                                        <span class="badge badge-warning">Menunggu Konfigurasi BUMDes</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Dinonaktifkan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="<?= e(route_url('superadmin/desa/status')) ?>" class="inline-form">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="desa_id" value="<?= e((string) $desa['id']) ?>">
                                        <?php if ($desa['status_isolasi'] === 'nonaktif'): ?>
                                            <input type="hidden" name="status_baru" value="aktif">
                                            <button type="submit" class="btn btn-outline btn-sm">Aktifkan</button>
                                        <?php else: ?>
                                            <input type="hidden" name="status_baru" value="nonaktif">
                                            <button
                                                type="submit"
                                                class="btn btn-danger-soft btn-sm"
                                                data-confirm="Nonaktifkan sementara operasional etalase <?= e((string) $desa['nama_desa']) ?>?"
                                            >Nonaktifkan</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
