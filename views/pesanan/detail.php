<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\WhatsAppHelper;
use function App\Core\badge_status_pesanan;
use function App\Core\base_url;
use function App\Core\e;
use function App\Core\format_tanggal;
use function App\Core\label_metode_pembayaran;
use function App\Core\label_metode_serah_terima;
use function App\Core\label_satuan;
use function App\Core\route_url;
use function App\Core\rupiah;

$badge = badge_status_pesanan((string) $pesanan['status_pesanan']);
$status = (string) $pesanan['status_pesanan'];
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge <?= e($badge['kelas']) ?>"><?= e($badge['label']) ?></span>
            <?php if ((int) $pesanan['dikunci_selesai'] === 1): ?>
                <span class="badge badge-dark">Terkunci Permanen (Immutable Audit)</span>
            <?php endif; ?>
            <h1 class="page-title" style="margin-top: 0.6rem;">Pesanan <?= e((string) $pesanan['kode_pesanan']) ?></h1>
            <p class="text-muted">
                Dibuat pada <?= e(format_tanggal((string) $pesanan['dibuat_pada'], true)) ?> •
                Dikelola oleh <strong><?= e((string) $pesanan['nama_bumdes']) ?> (<?= e((string) $pesanan['nama_desa']) ?>)</strong>
            </p>
        </div>
        <div class="header-actions">
            <a href="<?= e(route_url('pesanan/saya')) ?>" class="btn btn-outline">&larr; Pesanan Saya</a>
            <?php if (!empty($pesanan['wa_bumdes'])): ?>
                <a
                    href="<?= e(WhatsAppHelper::buildUrl((string) $pesanan['wa_bumdes'], 'Halo Admin ' . $pesanan['nama_bumdes'] . ', mohon informasi terkait pesanan saya dengan kode ' . $pesanan['kode_pesanan'])) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-wa"
                >Chat WA BUMDes</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="detail-layout">
        <div class="detail-main">
            <!-- Instruksi Pembayaran Sesuai Skema (Tahap 3.3 Flowchart) -->
            <?php if ($status === 'menunggu_bayar'): ?>
                <div class="card card-pad" style="margin-bottom: 1.5rem; border-left: 5px solid var(--color-accent);">
                    <h2 class="section-subtitle">Instruksi Pembayaran &amp; Batas Waktu Kunci Stok</h2>
                    <p class="text-muted">
                        Stok pesanan Anda telah dikunci hingga <strong><?= e(format_tanggal((string) $pesanan['batas_waktu_bayar'], true)) ?></strong>.
                        Jika melewati batas waktu tanpa konfirmasi, sistem otomatis melepas kunci stok kembali ke katalog.
                    </p>

                    <?php if ($pesanan['metode_pembayaran'] === 'dp_ternak_preorder'): ?>
                        <div class="alert-box alert-info">
                            <strong>Skema DP Ternak / Pre-Order Panen:</strong><br>
                            Nominal DP Saat Ini: <strong><?= e(rupiah($pesanan['nominal_dp'])) ?></strong><br>
                            Sisa Pelunasan: <strong><?= e(rupiah($pesanan['sisa_pelunasan'])) ?></strong>
                            (Jadwal Pelunasan: <strong><?= e(format_tanggal((string) $pesanan['jadwal_pelunasan'])) ?></strong>)<br>
                            Transfer ke: <strong><?= e((string) ($pesanan['nama_bank'] ?? 'Rekening BUMDes')) ?> — <?= e((string) ($pesanan['nomor_rekening'] ?? '-')) ?></strong> a.n. <?= e((string) ($pesanan['atas_nama_rekening'] ?? $pesanan['nama_bumdes'])) ?>
                        </div>
                    <?php elseif ($pesanan['metode_pembayaran'] === 'qris_transfer'): ?>
                        <div class="alert-box alert-info">
                            <strong>Rekening Resmi &amp; QRIS <?= e((string) $pesanan['nama_bumdes']) ?>:</strong><br>
                            Bank: <strong><?= e((string) ($pesanan['nama_bank'] ?? '-')) ?></strong> •
                            No. Rekening: <strong><?= e((string) ($pesanan['nomor_rekening'] ?? '-')) ?></strong><br>
                            Atas Nama: <strong><?= e((string) ($pesanan['atas_nama_rekening'] ?? '-')) ?></strong><br>
                            QRIS Resmi: <strong><?= e((string) ($pesanan['qris_info'] ?? '-')) ?></strong><br>
                            Total Transfer: <strong><?= e(rupiah($pesanan['total_bayar'])) ?></strong>
                        </div>
                    <?php else: ?>
                        <div class="alert-box alert-success">
                            <strong>Skema COD Lokal (Bayar Tunai saat Serah Terima):</strong><br>
                            Titik Kumpul BUMDes: <strong><?= e((string) ($pesanan['titik_kumpul'] ?? $pesanan['alamat_kantor'])) ?></strong><br>
                            Kirim catatan konfirmasi kesiapan jadwal di bawah ini agar Admin BUMDes segera memproses pesanan ke warga pemasok.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= e(route_url('pesanan/konfirmasi-bayar')) ?>" enctype="multipart/form-data" class="form-stack" style="margin-top: 1.25rem;">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="kode_pesanan" value="<?= e((string) $pesanan['kode_pesanan']) ?>">
                        <input type="hidden" name="token_akses" value="<?= e($tokenAkses) ?>">

                        <div class="form-group">
                            <label for="bukti_pembayaran" class="form-label">Unggah Foto Bukti Transfer / Struk QRIS (Opsional untuk COD)</label>
                            <input type="file" id="bukti_pembayaran" name="bukti_pembayaran" accept="image/jpeg,image/png,image/webp" class="form-control">
                        </div>

                        <div class="form-group">
                            <label for="catatan_pembayaran" class="form-label">Catatan Konfirmasi Pembayaran / Jadwal COD</label>
                            <input
                                type="text"
                                id="catatan_pembayaran"
                                name="catatan_pembayaran"
                                value="<?= e((string) ($pesanan['catatan_pembayaran'] ?? '')) ?>"
                                class="form-control"
                                placeholder="Contoh: Sudah transfer via Bank Sulselbar a.n. Andi Tenri / Siap ambil pukul 15.00 WITA"
                            >
                        </div>

                        <button type="submit" class="btn btn-primary">Kirim Konfirmasi ke Admin BUMDes</button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Konfirmasi Penerimaan Pembeli & Mediasi (Tahap 4.2 – 4.3 Flowchart) -->
            <?php if (in_array($status, ['diproses_bumdes', 'siap_serah_terima'], true) && (int) $pesanan['dikunci_selesai'] === 0): ?>
                <div class="card card-pad" style="margin-bottom: 1.5rem; border-left: 5px solid var(--color-primary);">
                    <span class="badge badge-info">Tahap 4.2 &amp; 4.3 Flowchart • Konfirmasi Penerimaan</span>
                    <h2 class="section-subtitle" style="margin-top: 0.5rem;">Apakah Komoditas Telah Diterima &amp; Sesuai?</h2>
                    <p class="text-muted">
                        Setelah Anda menekan <strong>Barang Diterima &amp; Sesuai</strong>, transaksi akan dikunci sebagai <strong>Selesai</strong> dan sistem otomatis mencatat pemisahan dana ke Buku Kas Bagi Hasil Warga.
                    </p>

                    <?php if (!empty($pesanan['catatan_mediasi'])): ?>
                        <div class="alert-box alert-info" style="margin-bottom: 1rem;">
                            <strong>Catatan Penyelesaian Mediasi BUMDes:</strong><br>
                            <?= e((string) $pesanan['catatan_mediasi']) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= e(route_url('pesanan/konfirmasi-terima')) ?>" style="margin-bottom: 1.25rem;">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="kode_pesanan" value="<?= e((string) $pesanan['kode_pesanan']) ?>">
                        <input type="hidden" name="token_akses" value="<?= e($tokenAkses) ?>">
                        <button
                            type="submit"
                            class="btn btn-primary btn-block"
                            data-confirm="Konfirmasi bahwa barang pesanan <?= e((string) $pesanan['kode_pesanan']) ?> telah diterima dalam kondisi baik dan sesuai? Tindakan ini akan mengunci transaksi sebagai SELESAI."
                        >Ya, Barang Diterima &amp; Sesuai (Selesaikan Transaksi)</button>
                    </form>

                    <details class="mediation-box">
                        <summary>Terdapat kendala atau ketidaksesuaian kualitas/bobot? Ajukan Mediasi BUMDes</summary>
                        <form method="POST" action="<?= e(route_url('pesanan/lapor-kendala')) ?>" class="form-stack" style="margin-top: 0.85rem;">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="kode_pesanan" value="<?= e((string) $pesanan['kode_pesanan']) ?>">
                            <input type="hidden" name="token_akses" value="<?= e($tokenAkses) ?>">
                            <div class="form-group">
                                <label for="catatan_kendala" class="form-label">Rincian Kendala untuk Mediasi Admin BUMDes <span class="req">*</span></label>
                                <textarea id="catatan_kendala" name="catatan_kendala" rows="2" class="form-control" placeholder="Jelaskan kendala yang ditemukan saat serah terima..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger-soft btn-sm">Ajukan Mediasi ke Admin BUMDes</button>
                        </form>
                    </details>
                </div>
            <?php endif; ?>

            <?php if ($status === 'mediasi_kendala'): ?>
                <div class="alert-box alert-danger" style="margin-bottom: 1.5rem;">
                    <strong>Sedang Dalam Mediasi Admin BUMDes:</strong><br>
                    Laporan Kendala Pembeli: "<?= e((string) $pesanan['catatan_kendala']) ?>"<br>
                    <small>Transaksi ditahan sementara hingga Admin BUMDes menindaklanjuti mediasi bersama warga pemasok.</small>
                </div>
            <?php endif; ?>

            <!-- Rincian Komoditas & Serah Terima -->
            <div class="card card-pad">
                <h2 class="section-subtitle">Rincian Komoditas &amp; Serah Terima</h2>
                <dl class="spec-grid">
                    <div><dt>Komoditas</dt><dd><strong><?= e((string) $pesanan['nama_produk']) ?></strong> (<code><?= e((string) $pesanan['kode_produk']) ?></code>)</dd></div>
                    <div><dt>Jumlah Dipesan</dt><dd><?= e((string) $pesanan['jumlah']) ?> <?= e(label_satuan((string) $pesanan['satuan'])) ?></dd></div>
                    <div><dt>Warga Pemasok</dt><dd><?= e((string) $pesanan['nama_warga']) ?> (<?= e((string) $pesanan['nama_desa']) ?>)</dd></div>
                    <div><dt>Metode Serah Terima</dt><dd><?= e(label_metode_serah_terima((string) $pesanan['metode_serah_terima'])) ?></dd></div>
                    <div><dt>Skema Pembayaran</dt><dd><?= e(label_metode_pembayaran((string) $pesanan['metode_pembayaran'])) ?></dd></div>
                    <div><dt>Pembeli</dt><dd><?= e((string) $pesanan['nama_pembeli']) ?> (<?= e((string) $pesanan['whatsapp_pembeli']) ?>)</dd></div>
                    <div class="spec-full"><dt>Alamat / Lokasi Serah Terima</dt><dd><?= e((string) $pesanan['alamat_pembeli']) ?></dd></div>
                </dl>

                <?php if (!empty($pesanan['bukti_pembayaran'])): ?>
                    <div style="margin-top: 1rem;">
                        <strong>Bukti Pembayaran Terunggah:</strong><br>
                        <img src="<?= e(base_url((string) $pesanan['bukti_pembayaran'])) ?>" alt="Bukti pembayaran" class="thumb-lg" style="margin-top: 0.5rem;" loading="lazy">
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Ringkasan Transparansi Dana Bagi Hasil -->
        <aside class="detail-sidebar">
            <div class="card card-pad">
                <span class="badge badge-success">Transparansi Bagi Hasil BUMDes</span>
                <h2 class="section-subtitle" style="margin-top: 0.65rem;">Rincian Alokasi Dana</h2>
                <p class="text-muted" style="font-size: 0.88rem;">SIBUMDES menjamin keterbukaan pembagian dana antara petani/peternak desa dan jasa kelola BUMDes:</p>

                <div class="ledger-summary">
                    <div class="ledger-row">
                        <span>Hak Bersih Warga (<?= e((string) $pesanan['jumlah']) ?> &times; <?= e(rupiah($pesanan['harga_dasar_satuan'])) ?>)</span>
                        <strong><?= e(rupiah($pesanan['total_hak_warga'])) ?></strong>
                    </div>
                    <div class="ledger-row">
                        <span>Margin Jasa Kelola BUMDes</span>
                        <strong><?= e(rupiah($pesanan['total_margin_bumdes'])) ?></strong>
                    </div>
                    <div class="ledger-row ledger-total">
                        <span>Total Nilai Transaksi</span>
                        <strong><?= e(rupiah($pesanan['total_bayar'])) ?></strong>
                    </div>
                </div>

                <?php if ($status === 'selesai'): ?>
                    <div class="alert-box alert-success" style="margin-top: 1rem;">
                        <strong>Tercatat di Buku Kas Desa!</strong><br>
                        Diselesaikan pada <?= e(format_tanggal((string) $pesanan['selesai_pada'], true)) ?>. Dana warga siap dicairkan sesuai jadwal BUMDes.
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</section>
