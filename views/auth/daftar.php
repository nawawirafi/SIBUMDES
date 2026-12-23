<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;
use function App\Core\e;
use function App\Core\route_url;

$peranLama = Session::old('peran', 'warga');
$desaLama = Session::old('desa_id');
?>
<section class="container section-pad">
    <div class="card card-pad" style="max-width: 720px; margin: 0 auto;">
        <span class="badge badge-info">Registrasi Mandiri</span>
        <h1 class="page-title" style="margin-top: 0.75rem;">Daftar Akun Warga / Pembeli</h1>
        <p class="text-muted">Pilih peran sebagai <strong>Warga (Petani / Peternak)</strong> untuk memasarkan hasil tani &amp; ternak melalui BUMDes desa Anda, atau sebagai <strong>Pembeli</strong> untuk memesan komoditas langsung dari desa.</p>

        <form method="POST" action="<?= e(route_url('auth/daftar')) ?>" class="form-stack" novalidate>
            <?= Csrf::field() ?>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="peran" class="form-label">Daftar Sebagai <span class="req">*</span></label>
                    <select
                        id="peran"
                        name="peran"
                        class="form-control <?= isset($formErrors['peran']) ? 'is-invalid' : '' ?>"
                        data-toggle-desa-target="#grup-pilih-desa"
                    >
                        <option value="warga" <?= $peranLama === 'warga' ? 'selected' : '' ?>>Warga Desa (Petani / Peternak)</option>
                        <option value="pembeli" <?= $peranLama === 'pembeli' ? 'selected' : '' ?>>Pembeli Umum</option>
                    </select>
                    <?php if (isset($formErrors['peran'])): ?>
                        <div class="form-error"><?= e($formErrors['peran']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group" id="grup-pilih-desa" <?= $peranLama === 'pembeli' ? 'hidden' : '' ?>>
                    <label for="desa_id" class="form-label">Desa BUMDes Naungan <span class="req">*</span></label>
                    <select
                        id="desa_id"
                        name="desa_id"
                        class="form-control <?= isset($formErrors['desa_id']) ? 'is-invalid' : '' ?>"
                    >
                        <option value="">-- Pilih Desa BUMDes Aktif --</option>
                        <?php foreach ($daftarDesaAktif as $desa): ?>
                            <option value="<?= e((string) $desa['id']) ?>" <?= $desaLama === (string) $desa['id'] ? 'selected' : '' ?>>
                                <?= e((string) $desa['nama_desa']) ?> (Kec. <?= e((string) $desa['kecamatan']) ?> — <?= e((string) $desa['nama_bumdes']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-hint">Akun warga dikunci ke <code>desa_id</code> terpilih untuk kurasi BUMDes.</small>
                    <?php if (isset($formErrors['desa_id'])): ?>
                        <div class="form-error"><?= e($formErrors['desa_id']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nama_lengkap"
                        name="nama_lengkap"
                        value="<?= e(Session::old('nama_lengkap')) ?>"
                        class="form-control <?= isset($formErrors['nama_lengkap']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: Muhammad Nawawi"
                        required
                    >
                    <?php if (isset($formErrors['nama_lengkap'])): ?>
                        <div class="form-error"><?= e($formErrors['nama_lengkap']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="nomor_whatsapp" class="form-label">Nomor WhatsApp Aktif <span class="req">*</span></label>
                    <input
                        type="tel"
                        id="nomor_whatsapp"
                        name="nomor_whatsapp"
                        value="<?= e(Session::old('nomor_whatsapp')) ?>"
                        class="form-control <?= isset($formErrors['nomor_whatsapp']) ? 'is-invalid' : '' ?>"
                        placeholder="Contoh: 085242110099"
                        required
                    >
                    <small class="form-hint">Digunakan untuk notifikasi verifikasi kurasi &amp; pesanan.</small>
                    <?php if (isset($formErrors['nomor_whatsapp'])): ?>
                        <div class="form-error"><?= e($formErrors['nomor_whatsapp']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Alamat Email <span class="req">*</span></label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e(Session::old('email')) ?>"
                    class="form-control <?= isset($formErrors['email']) ? 'is-invalid' : '' ?>"
                    placeholder="nama@email.id"
                    required
                >
                <?php if (isset($formErrors['email'])): ?>
                    <div class="form-error"><?= e($formErrors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="alamat_detail" class="form-label">Alamat Lengkap / Dusun / Lokasi</label>
                <textarea
                    id="alamat_detail"
                    name="alamat_detail"
                    rows="2"
                    class="form-control"
                    placeholder="Contoh: Dusun Mekar Sari RT 02, Desa Bumiayu, Kec. Wonomulyo"
                ><?= e(Session::old('alamat_detail')) ?></textarea>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="kata_sandi" class="form-label">Kata Sandi <span class="req">*</span></label>
                    <input
                        type="password"
                        id="kata_sandi"
                        name="kata_sandi"
                        class="form-control <?= isset($formErrors['kata_sandi']) ? 'is-invalid' : '' ?>"
                        placeholder="Minimal 8 karakter"
                        required
                    >
                    <?php if (isset($formErrors['kata_sandi'])): ?>
                        <div class="form-error"><?= e($formErrors['kata_sandi']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="konfirmasi_kata_sandi" class="form-label">Ulangi Kata Sandi <span class="req">*</span></label>
                    <input
                        type="password"
                        id="konfirmasi_kata_sandi"
                        name="konfirmasi_kata_sandi"
                        class="form-control <?= isset($formErrors['konfirmasi_kata_sandi']) ? 'is-invalid' : '' ?>"
                        placeholder="Ketik ulang kata sandi"
                        required
                    >
                    <?php if (isset($formErrors['konfirmasi_kata_sandi'])): ?>
                        <div class="form-error"><?= e($formErrors['konfirmasi_kata_sandi']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Buat Akun Sekarang</button>
        </form>

        <div class="auth-footer">
            Sudah memiliki akun? <a href="<?= e(route_url('auth/masuk')) ?>"><strong>Masuk di sini</strong></a>
        </div>
    </div>
</section>
