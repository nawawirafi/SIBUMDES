<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use function App\Core\base_url;
use function App\Core\e;
use function App\Core\format_tanggal;
use function App\Core\label_satuan;
use function App\Core\route_url;
use function App\Core\rupiah;

$isTernak = ($produk['kategori'] ?? '') === 'ternak';
$isPreOrder = ($produk['jenis_penawaran'] ?? '') === 'pre_order';
$bisaDp = $isTernak || $isPreOrder;
$stokTersedia = (int) $produk['stok_tersedia'];
$persenDp = (int) ($produk['persen_dp_default'] ?? 30);
$pengguna = Auth::user();
$serahLama = Session::old('metode_serah_terima', 'ambil_titik_kumpul');
$bayarLama = Session::old('metode_pembayaran', 'qris_transfer');
?>
<section class="container section-pad">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e(route_url('beranda')) ?>">Beranda</a>
        <span>/</span>
        <a href="<?= e(route_url('katalog')) ?>">Katalog Polman</a>
        <span>/</span>
        <a href="<?= e(route_url('desa/etalase', ['slug' => (string) $produk['slug_desa']])) ?>"><?= e((string) $produk['nama_desa']) ?></a>
        <span>/</span>
        <span><?= e((string) $produk['nama_produk']) ?></span>
    </nav>

    <div class="detail-layout">
        <!-- Kolom Kiri: Visual, Rincian Produk, Spesifikasi Ternak/Panen & Transparansi Harga -->
        <div class="detail-main">
            <div class="card card-pad">
                <div class="detail-media-wrap">
                    <?php if (!empty($produk['foto_produk'])): ?>
                        <img src="<?= e(base_url((string) $produk['foto_produk'])) ?>" alt="<?= e((string) $produk['nama_produk']) ?>" class="detail-img">
                    <?php else: ?>
                        <div class="product-placeholder detail-placeholder <?= $isTernak ? 'placeholder-ternak' : 'placeholder-tani' ?>">
                            <strong><?= e((string) $produk['nama_produk']) ?></strong>
                            <span>Terkurasi Resmi oleh <?= e((string) $produk['nama_bumdes']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="margin-top: 1.25rem;">
                    <div class="badge-row">
                        <span class="badge <?= $isPreOrder ? 'badge-info' : 'badge-success' ?>">
                            <?= $isPreOrder ? 'Pre-Order Panen' : 'Stok Siap' ?>
                        </span>
                        <span class="badge badge-neutral">Kategori <?= $isTernak ? 'Peternakan' : 'Pertanian' ?></span>
                        <span class="badge badge-success">Terverifikasi BUMDes</span>
                        <code><?= e((string) $produk['kode_produk']) ?></code>
                    </div>

                    <h1 class="detail-title"><?= e((string) $produk['nama_produk']) ?></h1>
                    <p class="text-muted">
                        Pemasok Warga: <strong><?= e((string) $produk['nama_warga']) ?></strong> •
                        Agregator Penjamin: <a href="<?= e(route_url('desa/etalase', ['slug' => (string) $produk['slug_desa']])) ?>" class="link-primary"><strong><?= e((string) $produk['nama_bumdes']) ?> (<?= e((string) $produk['nama_desa']) ?>, Kec. <?= e((string) $produk['kecamatan']) ?>)</strong></a>
                    </p>

                    <div class="transparency-box">
                        <div>
                            <span class="price-big"><?= e(rupiah($produk['harga_tayang'])) ?></span>
                            <span class="text-muted">/ <?= e(label_satuan((string) $produk['satuan'])) ?></span>
                        </div>
                        <div class="transparency-split">
                            <span>Hak Bersih Warga: <strong><?= e(rupiah($produk['harga_dasar_warga'])) ?></strong></span>
                            <span>•</span>
                            <span>Margin Jasa Kelola BUMDes: <strong><?= e(rupiah($produk['margin_bumdes'])) ?></strong></span>
                        </div>
                    </div>

                    <h2 class="section-subtitle" style="margin-top: 1.5rem;">Deskripsi &amp; Kualitas Komoditas</h2>
                    <p style="line-height: 1.7;"><?= nl2br(e((string) $produk['deskripsi'])) ?></p>

                    <?php if ($isTernak): ?>
                        <div class="spec-panel">
                            <h3 class="section-subtitle">Kartu Identitas &amp; Kesehatan Ternak</h3>
                            <dl class="spec-grid">
                                <div><dt>Ras / Jenis</dt><dd><?= e((string) ($produk['ras_ternak'] ?? '-')) ?></dd></div>
                                <div><dt>Umur Ternak</dt><dd><?= e((string) ($produk['umur_ternak'] ?? '-')) ?></dd></div>
                                <div><dt>Jenis Kelamin</dt><dd><?= e(ucfirst((string) ($produk['jenis_kelamin_ternak'] ?? '-'))) ?></dd></div>
                                <div><dt>Estimasi Bobot Hidup</dt><dd><?= e((string) ($produk['berat_ternak_kg'] ?? '-')) ?> kg</dd></div>
                                <div class="spec-full"><dt>Status Kesehatan</dt><dd><?= e((string) ($produk['status_kesehatan'] ?? '-')) ?></dd></div>
                            </dl>
                        </div>
                    <?php endif; ?>

                    <?php if ($isPreOrder && !empty($produk['estimasi_panen'])): ?>
                        <div class="alert-box alert-info" style="margin-top: 1rem;">
                            <strong>Jadwal Pre-Order Panen:</strong> Estimasi siap panen/serah terima pada <strong><?= e(format_tanggal((string) $produk['estimasi_panen'])) ?></strong>.
                        </div>
                    <?php endif; ?>

                    <div class="spec-panel" style="margin-top: 1rem;">
                        <h3 class="section-subtitle">Titik Serah Terima Resmi BUMDes</h3>
                        <p style="margin: 0;">
                            <strong>Titik Kumpul BUMDes:</strong> <?= e((string) ($produk['titik_kumpul'] ?: $produk['alamat_kantor'])) ?><br>
                            <?php if (!empty($produk['lokasi_kandang_lahan'])): ?>
                                <strong>Lokasi Lahan / Kandang Warga:</strong> <?= e((string) $produk['lokasi_kandang_lahan']) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Formulir Checkout Anti-Double-Booking -->
        <aside class="detail-sidebar">
            <div class="card card-pad">
                <div class="stock-banner <?= $stokTersedia > 0 ? 'stock-ok' : 'stock-empty' ?>">
                    <div>
                        <strong>Stok Tersedia: <?= e((string) $stokTersedia) ?> <?= e(label_satuan((string) $produk['satuan'])) ?></strong>
                        <?php if ((int) $produk['stok_terkunci'] > 0): ?>
                            <div style="font-size: 0.83rem;"><?= e((string) $produk['stok_terkunci']) ?> satuan sedang dikunci pembeli lain</div>
                        <?php endif; ?>
                    </div>
                    <span class="badge <?= $stokTersedia > 0 ? 'badge-success' : 'badge-danger' ?>">
                        <?= $stokTersedia > 0 ? 'Row-Lock Ready' : 'Terkunci / Habis' ?>
                    </span>
                </div>

                <?php if ($stokTersedia <= 0): ?>
                    <div class="empty-state empty-state-compact" style="margin-top: 1rem;">
                        <h3>Stok Sedang Dikunci atau Habis</h3>
                        <p>Seluruh unit produk ini sedang dalam batas waktu pembayaran pembeli lain atau telah terjual. Bila pembayaran sebelumnya batal/kedaluwarsa, kunci stok akan otomatis terbuka kembali.</p>
                        <a href="<?= e(route_url('katalog')) ?>" class="btn btn-primary btn-block">Cari Komoditas Sejenis</a>
                    </div>
                <?php else: ?>
                    <h2 class="section-subtitle" style="margin-top: 1.25rem;">Formulir Pemesanan &amp; Kunci Stok</h2>
                    <p class="text-muted" style="font-size: 0.88rem;">Saat menekan <strong>Checkout &amp; Kunci Stok</strong>, sistem mengunci stok pilihan Anda agar bebas <em>double-booking</em>.</p>

                    <form
                        method="POST"
                        action="<?= e(route_url('pesanan/checkout')) ?>"
                        class="form-stack"
                        id="form-checkout"
                        data-unit-price="<?= e((string) (float) $produk['harga_tayang']) ?>"
                        data-dp-percent="<?= e((string) $persenDp) ?>"
                        novalidate
                    >
                        <?= Csrf::field() ?>
                        <input type="hidden" name="produk_id" value="<?= e((string) $produk['id']) ?>">

                        <div class="form-group">
                            <label for="jumlah" class="form-label">Jumlah Pesanan (<?= e(label_satuan((string) $produk['satuan'])) ?>) <span class="req">*</span></label>
                            <input
                                type="number"
                                id="jumlah"
                                name="jumlah"
                                min="1"
                                max="<?= e((string) $stokTersedia) ?>"
                                value="<?= e(Session::old('jumlah', '1')) ?>"
                                class="form-control <?= isset($formErrors['jumlah']) ? 'is-invalid' : '' ?>"
                                required
                            >
                            <?php if (isset($formErrors['jumlah'])): ?>
                                <div class="form-error"><?= e($formErrors['jumlah']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="metode_serah_terima" class="form-label">Metode Serah Terima <span class="req">*</span></label>
                            <select
                                id="metode_serah_terima"
                                name="metode_serah_terima"
                                class="form-control <?= isset($formErrors['metode_serah_terima']) ? 'is-invalid' : '' ?>"
                            >
                                <option value="ambil_titik_kumpul" <?= $serahLama === 'ambil_titik_kumpul' ? 'selected' : '' ?>>Ambil di Kantor / Titik Kumpul BUMDes</option>
                                <option value="kurir_desa" <?= $serahLama === 'kurir_desa' ? 'selected' : '' ?>>Diantar Kurir Desa / Ojek Lokal</option>
                                <?php if ($isTernak): ?>
                                    <option value="ambil_kandang" <?= $serahLama === 'ambil_kandang' ? 'selected' : '' ?>>Ambil Langsung di Kandang Warga (Ternak)</option>
                                <?php endif; ?>
                            </select>
                            <?php if (isset($formErrors['metode_serah_terima'])): ?>
                                <div class="form-error"><?= e($formErrors['metode_serah_terima']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="metode_pembayaran" class="form-label">Skema Pembayaran <span class="req">*</span></label>
                            <select
                                id="metode_pembayaran"
                                name="metode_pembayaran"
                                class="form-control <?= isset($formErrors['metode_pembayaran']) ? 'is-invalid' : '' ?>"
                            >
                                <option value="qris_transfer" <?= $bayarLama === 'qris_transfer' ? 'selected' : '' ?>>QRIS / Transfer Rekening Resmi BUMDes</option>
                                <?php if ($bisaDp): ?>
                                    <option value="dp_ternak_preorder" <?= $bayarLama === 'dp_ternak_preorder' ? 'selected' : '' ?>>DP Ternak / Pre-Order (DP <?= e((string) $persenDp) ?>%)</option>
                                <?php endif; ?>
                                <option value="cod_lokal" <?= $bayarLama === 'cod_lokal' ? 'selected' : '' ?>>COD Lokal (Bayar di Titik Kumpul / Desa)</option>
                            </select>
                            <?php if (isset($formErrors['metode_pembayaran'])): ?>
                                <div class="form-error"><?= e($formErrors['metode_pembayaran']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="checkout-calc" id="ringkasan-kalkulasi">
                            <div class="calc-row">
                                <span>Total Harga Pesanan</span>
                                <strong id="calc-total"><?= e(rupiah($produk['harga_tayang'])) ?></strong>
                            </div>
                            <div class="calc-row" id="calc-dp-row" <?= $bayarLama === 'dp_ternak_preorder' ? '' : 'hidden' ?>>
                                <span>Tagihan Awal DP (<?= e((string) $persenDp) ?>%)</span>
                                <strong class="text-success" id="calc-dp"><?= e(rupiah(round((float) $produk['harga_tayang'] * ($persenDp / 100)))) ?></strong>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="nama_pembeli" class="form-label">Nama Lengkap Pembeli <span class="req">*</span></label>
                            <input
                                type="text"
                                id="nama_pembeli"
                                name="nama_pembeli"
                                value="<?= e(Session::old('nama_pembeli', $pengguna['nama_lengkap'] ?? '')) ?>"
                                class="form-control <?= isset($formErrors['nama_pembeli']) ? 'is-invalid' : '' ?>"
                                placeholder="Nama penerima pesanan"
                                required
                            >
                            <?php if (isset($formErrors['nama_pembeli'])): ?>
                                <div class="form-error"><?= e($formErrors['nama_pembeli']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="whatsapp_pembeli" class="form-label">Nomor WhatsApp Pembeli <span class="req">*</span></label>
                            <input
                                type="tel"
                                id="whatsapp_pembeli"
                                name="whatsapp_pembeli"
                                value="<?= e(Session::old('whatsapp_pembeli', $pengguna['nomor_whatsapp'] ?? '')) ?>"
                                class="form-control <?= isset($formErrors['whatsapp_pembeli']) ? 'is-invalid' : '' ?>"
                                placeholder="Contoh: 081355990011"
                                required
                            >
                            <?php if (isset($formErrors['whatsapp_pembeli'])): ?>
                                <div class="form-error"><?= e($formErrors['whatsapp_pembeli']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="alamat_pembeli" class="form-label">Alamat Pengantaran / Konfirmasi Titik Kumpul <span class="req">*</span></label>
                            <textarea
                                id="alamat_pembeli"
                                name="alamat_pembeli"
                                rows="2"
                                class="form-control <?= isset($formErrors['alamat_pembeli']) ? 'is-invalid' : '' ?>"
                                placeholder="Alamat lengkap desa/kelurahan atau jadwal ambil di titik kumpul BUMDes..."
                                required
                            ><?= e(Session::old('alamat_pembeli')) ?></textarea>
                            <?php if (isset($formErrors['alamat_pembeli'])): ?>
                                <div class="form-error"><?= e($formErrors['alamat_pembeli']) ?></div>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Checkout &amp; Kunci Stok Sekarang</button>
                    </form>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</section>
