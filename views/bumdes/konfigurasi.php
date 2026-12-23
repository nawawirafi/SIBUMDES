<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;
use function App\Core\e;
use function App\Core\route_url;
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-info">Tahap 1.5 &amp; 1.6 Flowchart • Isolasi <code>desa_id #<?= e((string) $desa['id']) ?></code></span>
            <h1 class="page-title">Konfigurasi Operasional &amp; Rekening Resmi BUMDes</h1>
            <p class="text-muted">
                <?= e((string) $desa['nama_bumdes']) ?> • <?= e((string) $desa['nama_desa']) ?>, Kec. <?= e((string) $desa['kecamatan']) ?>
                (SK: <code><?= e((string) $desa['nomor_sk_bumdes']) ?></code>)
            </p>
        </div>
        <a href="<?= e(route_url('bumdes/dashboard')) ?>" class="btn btn-outline">&larr; Dashboard BUMDes</a>
    </div>

    <?php if (($desa['status_isolasi'] ?? '') === 'konfigurasi_awal'): ?>
        <div class="alert-box alert-warning" style="margin-bottom: 1.5rem;">
            <strong>Langkah Aktivasi Isolasi Desa:</strong> Lengkapi data rekening/QRIS resmi BUMDes, nomor WhatsApp layanan, dan lokasi titik kumpul serah terima di bawah ini agar sistem mengaktifkan status <strong>Isolasi Aktif</strong> dan desa siap menerima input produk warga.
        </div>
    <?php endif; ?>

    <div class="card card-pad" style="max-width: 860px;">
        <form method="POST" action="<?= e(route_url('bumdes/konfigurasi')) ?>" class="form-stack" novalidate>
            <?= Csrf::field() ?>

            <h2 class="section-subtitle">1. Rekening Resmi &amp; Informasi QRIS BUMDes Desa</h2>
            <div class="form-row-2">
                <div class="form-group">
                    <label for="nama_bank" class="form-label">Nama Bank Resmi <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nama_bank"
                        name="nama_bank"
                        value="<?= e(Session::old('nama_bank', $desa['nama_bank'] ?? '')) ?>"
                        class="form-control <?= isset($formErrors['nama_bank']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: Bank Sulselbar / BRI Unit Kecamatan"
                        required
                    >
                    <?php if (isset($formErrors['nama_bank'])): ?>
                        <div class="form-error"><?= e($formErrors['nama_bank']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="nomor_rekening" class="form-label">Nomor Rekening BUMDes <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nomor_rekening"
                        name="nomor_rekening"
                        value="<?= e(Session::old('nomor_rekening', $desa['nomor_rekening'] ?? '')) ?>"
                        class="form-control <?= isset($formErrors['nomor_rekening']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: 041-202-0009182-1"
                        required
                    >
                    <?php if (isset($formErrors['nomor_rekening'])): ?>
                        <div class="form-error"><?= e($formErrors['nomor_rekening']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="atas_nama_rekening" class="form-label">Atas Nama Rekening <span class="req">*</span></label>
                    <input
                        type="text"
                        id="atas_nama_rekening"
                        name="atas_nama_rekening"
                        value="<?= e(Session::old('atas_nama_rekening', $desa['atas_nama_rekening'] ?? $desa['nama_bumdes'])) ?>"
                        class="form-control <?= isset($formErrors['atas_nama_rekening']) ? 'is-invalid' : '' ?>"
                        required
                    >
                    <?php if (isset($formErrors['atas_nama_rekening'])): ?>
                        <div class="form-error"><?= e($formErrors['atas_nama_rekening']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="qris_info" class="form-label">Identitas Merchant QRIS Resmi Desa <span class="req">*</span></label>
                    <input
                        type="text"
                        id="qris_info"
                        name="qris_info"
                        value="<?= e(Session::old('qris_info', $desa['qris_info'] ?? '')) ?>"
                        class="form-control <?= isset($formErrors['qris_info']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: QRIS BUMDES MAJU MANDIRI (NMID: ID2026...)"
                        required
                    >
                    <?php if (isset($formErrors['qris_info'])): ?>
                        <div class="form-error"><?= e($formErrors['qris_info']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <hr class="divider">

            <h2 class="section-subtitle">2. Kontak WhatsApp, Titik Kumpul Serah Terima &amp; Skema DP</h2>
            <div class="form-row-2">
                <div class="form-group">
                    <label for="kontak_whatsapp" class="form-label">Nomor WhatsApp Resmi BUMDes <span class="req">*</span></label>
                    <input
                        type="tel"
                        id="kontak_whatsapp"
                        name="kontak_whatsapp"
                        value="<?= e(Session::old('kontak_whatsapp', $desa['kontak_whatsapp'] ?? '')) ?>"
                        class="form-control <?= isset($formErrors['kontak_whatsapp']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: 6281241001101"
                        required
                    >
                    <?php if (isset($formErrors['kontak_whatsapp'])): ?>
                        <div class="form-error"><?= e($formErrors['kontak_whatsapp']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="persen_dp_default" class="form-label">Persentase DP Ternak / Pre-Order (%) <span class="req">*</span></label>
                    <input
                        type="number"
                        id="persen_dp_default"
                        name="persen_dp_default"
                        min="10"
                        max="80"
                        value="<?= e(Session::old('persen_dp_default', (string) ($desa['persen_dp_default'] ?? 30))) ?>"
                        class="form-control <?= isset($formErrors['persen_dp_default']) ? 'is-invalid' : '' ?>"
                        required
                    >
                    <small class="form-hint">Rentang 10% – 80% untuk skema pembayaran DP Ternak / Pre-Order Panen.</small>
                    <?php if (isset($formErrors['persen_dp_default'])): ?>
                        <div class="form-error"><?= e($formErrors['persen_dp_default']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="titik_kumpul" class="form-label">Titik Kumpul Resmi Serah Terima Desa <span class="req">*</span></label>
                <input
                    type="text"
                    id="titik_kumpul"
                    name="titik_kumpul"
                    value="<?= e(Session::old('titik_kumpul', $desa['titik_kumpul'] ?? '')) ?>"
                    class="form-control <?= isset($formErrors['titik_kumpul']) ? 'is-invalid' : '' ?>"
                    placeholder="Contoh: Gudang Agribisnis BUMDes (Samping Balai Desa)"
                    required
                >
                <?php if (isset($formErrors['titik_kumpul'])): ?>
                    <div class="form-error"><?= e($formErrors['titik_kumpul']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="alamat_kantor" class="form-label">Alamat Lengkap Kantor BUMDes <span class="req">*</span></label>
                <input
                    type="text"
                    id="alamat_kantor"
                    name="alamat_kantor"
                    value="<?= e(Session::old('alamat_kantor', $desa['alamat_kantor'] ?? '')) ?>"
                    class="form-control <?= isset($formErrors['alamat_kantor']) ? 'is-invalid' : '' ?>"
                    required
                >
                <?php if (isset($formErrors['alamat_kantor'])): ?>
                    <div class="form-error"><?= e($formErrors['alamat_kantor']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="deskripsi_desa" class="form-label">Profil Singkat Etalase Desa</label>
                <textarea
                    id="deskripsi_desa"
                    name="deskripsi_desa"
                    rows="3"
                    class="form-control"
                ><?= e(Session::old('deskripsi_desa', $desa['deskripsi_desa'] ?? '')) ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Konfigurasi &amp; Aktifkan Isolasi Data Desa</button>
            </div>
        </form>
    </div>
</section>
