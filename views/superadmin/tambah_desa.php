<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;
use function App\Core\e;
use function App\Core\route_url;

$kecLama = Session::old('kecamatan');
?>
<section class="container section-pad">
    <div class="page-header">
        <div>
            <span class="badge badge-info">Tahap 1.2 – 1.4 Flowchart</span>
            <h1 class="page-title">Pendaftaran Desa Baru &amp; Akun Admin BUMDes</h1>
            <p class="text-muted">Sistem otomatis menerbitkan identitas unik <code>desa_id</code>, <code>kode_desa</code>, serta <code>slug</code> etalase desa yang terisolasi penuh.</p>
        </div>
        <a href="<?= e(route_url('superadmin/dashboard')) ?>" class="btn btn-outline">&larr; Kembali ke Panel Kabupaten</a>
    </div>

    <div class="card card-pad" style="max-width: 860px;">
        <form method="POST" action="<?= e(route_url('superadmin/desa/simpan')) ?>" class="form-stack" novalidate>
            <?= Csrf::field() ?>

            <h2 class="section-subtitle">A. Profil Resmi Desa &amp; Legalitas SK BUMDes</h2>
            <div class="form-row-2">
                <div class="form-group">
                    <label for="nama_desa" class="form-label">Nama Desa / Kelurahan <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nama_desa"
                        name="nama_desa"
                        value="<?= e(Session::old('nama_desa')) ?>"
                        class="form-control <?= isset($formErrors['nama_desa']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: Desa Mapilli Barat"
                        required
                    >
                    <?php if (isset($formErrors['nama_desa'])): ?>
                        <div class="form-error"><?= e($formErrors['nama_desa']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="kecamatan" class="form-label">Kecamatan (Kab. Polewali Mandar) <span class="req">*</span></label>
                    <select
                        id="kecamatan"
                        name="kecamatan"
                        class="form-control <?= isset($formErrors['kecamatan']) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">-- Pilih Kecamatan --</option>
                        <?php foreach ($daftarKecamatan as $kec): ?>
                            <option value="<?= e($kec) ?>" <?= $kecLama === $kec ? 'selected' : '' ?>>Kecamatan <?= e($kec) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($formErrors['kecamatan'])): ?>
                        <div class="form-error"><?= e($formErrors['kecamatan']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="nama_bumdes" class="form-label">Nama Resmi BUMDes <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nama_bumdes"
                        name="nama_bumdes"
                        value="<?= e(Session::old('nama_bumdes')) ?>"
                        class="form-control <?= isset($formErrors['nama_bumdes']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: BUMDes Karya Bersama"
                        required
                    >
                    <?php if (isset($formErrors['nama_bumdes'])): ?>
                        <div class="form-error"><?= e($formErrors['nama_bumdes']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="nomor_sk_bumdes" class="form-label">Nomor SK Legalitas BUMDes <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nomor_sk_bumdes"
                        name="nomor_sk_bumdes"
                        value="<?= e(Session::old('nomor_sk_bumdes')) ?>"
                        class="form-control <?= isset($formErrors['nomor_sk_bumdes']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: SK-BUMDES/140/012/MPL/2026"
                        required
                    >
                    <?php if (isset($formErrors['nomor_sk_bumdes'])): ?>
                        <div class="form-error"><?= e($formErrors['nomor_sk_bumdes']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="alamat_kantor" class="form-label">Alamat Kantor Desa / Sekretariat BUMDes</label>
                <input
                    type="text"
                    id="alamat_kantor"
                    name="alamat_kantor"
                    value="<?= e(Session::old('alamat_kantor')) ?>"
                    class="form-control"
                    placeholder="Contoh: Jl. Poros Majene Km. 14, Kec. Mapilli, Kab. Polewali Mandar"
                >
            </div>

            <div class="form-group">
                <label for="deskripsi_desa" class="form-label">Potensi Unggulan Tani &amp; Ternak Desa</label>
                <textarea
                    id="deskripsi_desa"
                    name="deskripsi_desa"
                    rows="2"
                    class="form-control"
                    placeholder="Ringkasan komoditas unggulan pertanian dan peternakan desa..."
                ><?= e(Session::old('deskripsi_desa')) ?></textarea>
            </div>

            <hr class="divider">

            <h2 class="section-subtitle">B. Penetapan Akun Pengelola Admin BUMDes (Terikat <code>desa_id</code>)</h2>
            <div class="form-row-2">
                <div class="form-group">
                    <label for="nama_admin" class="form-label">Nama Lengkap Pengelola BUMDes <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nama_admin"
                        name="nama_admin"
                        value="<?= e(Session::old('nama_admin')) ?>"
                        class="form-control <?= isset($formErrors['nama_admin']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: Irwan Mandar, S.P."
                        required
                    >
                    <?php if (isset($formErrors['nama_admin'])): ?>
                        <div class="form-error"><?= e($formErrors['nama_admin']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="wa_admin" class="form-label">Nomor WhatsApp Resmi Admin <span class="req">*</span></label>
                    <input
                        type="tel"
                        id="wa_admin"
                        name="wa_admin"
                        value="<?= e(Session::old('wa_admin')) ?>"
                        class="form-control <?= isset($formErrors['wa_admin']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: 081241990011"
                        required
                    >
                    <?php if (isset($formErrors['wa_admin'])): ?>
                        <div class="form-error"><?= e($formErrors['wa_admin']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="email_admin" class="form-label">Email Login Admin BUMDes <span class="req">*</span></label>
                    <input
                        type="email"
                        id="email_admin"
                        name="email_admin"
                        value="<?= e(Session::old('email_admin')) ?>"
                        class="form-control <?= isset($formErrors['email_admin']) ? 'is-invalid' : '' ?>"
                        placeholder="admin.namadesa@sibumdes-polman.id"
                        required
                    >
                    <?php if (isset($formErrors['email_admin'])): ?>
                        <div class="form-error"><?= e($formErrors['email_admin']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="kata_sandi_admin" class="form-label">Kata Sandi Awal Admin <span class="req">*</span></label>
                    <input
                        type="password"
                        id="kata_sandi_admin"
                        name="kata_sandi_admin"
                        class="form-control <?= isset($formErrors['kata_sandi_admin']) ? 'is-invalid' : '' ?>"
                        placeholder="Minimal 8 karakter"
                        required
                    >
                    <?php if (isset($formErrors['kata_sandi_admin'])): ?>
                        <div class="form-error"><?= e($formErrors['kata_sandi_admin']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <a href="<?= e(route_url('superadmin/dashboard')) ?>" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Terbitkan Identitas Desa &amp; Buat Akun Admin</button>
            </div>
        </form>
    </div>
</section>
