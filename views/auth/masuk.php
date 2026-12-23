<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;
use function App\Core\e;
use function App\Core\route_url;
?>
<section class="container section-pad">
    <div class="auth-layout">
        <div class="card card-pad">
            <span class="badge badge-success">Portal Terintegrasi Multi-Desa</span>
            <h1 class="page-title" style="margin-top: 0.75rem;">Masuk ke SIBUMDES</h1>
            <p class="text-muted">Masuk sesuai peran Anda (Super Admin Kabupaten, Admin BUMDes Desa, Warga Petani/Peternak, atau Pembeli).</p>

            <form method="POST" action="<?= e(route_url('auth/masuk')) ?>" class="form-stack" novalidate>
                <?= Csrf::field() ?>

                <div class="form-group">
                    <label for="email" class="form-label">Alamat Email <span class="req">*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e(Session::old('email')) ?>"
                        class="form-control <?= isset($formErrors['email']) ? 'is-invalid' : '' ?>"
                        placeholder="contoh: admin.bumiayu@sibumdes-polman.id"
                        autocomplete="email"
                        required
                    >
                    <?php if (isset($formErrors['email'])): ?>
                        <div class="form-error"><?= e($formErrors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="kata_sandi" class="form-label">Kata Sandi <span class="req">*</span></label>
                    <input
                        type="password"
                        id="kata_sandi"
                        name="kata_sandi"
                        class="form-control <?= isset($formErrors['kata_sandi']) ? 'is-invalid' : '' ?>"
                        placeholder="Masukkan kata sandi akun Anda"
                        autocomplete="current-password"
                        required
                    >
                    <?php if (isset($formErrors['kata_sandi'])): ?>
                        <div class="form-error"><?= e($formErrors['kata_sandi']) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Masuk Sekarang</button>
            </form>

            <div class="auth-footer">
                Belum punya akun Warga atau Pembeli?
                <a href="<?= e(route_url('auth/daftar')) ?>"><strong>Daftar Akun Baru</strong></a>
            </div>
        </div>

        <aside class="card card-pad card-muted">
            <h2 class="section-subtitle">Akun Uji Cepat Multi-Peran (Seeder Lokal)</h2>
            <p class="text-muted" style="font-size: 0.92rem;">
                Klik salah satu kartu peran di bawah untuk mengisi otomatis formulir masuk dan menguji isolasi <code>desa_id</code> lintas peran:
            </p>
            <div class="demo-grid">
                <button type="button" class="demo-account-btn" data-demo-email="superadmin@sibumdes-polman.id" data-demo-pass="password">
                    <span class="badge badge-info">Super Admin Kabupaten</span>
                    <strong>Pengelola Kab. Polman</strong>
                    <small>superadmin@sibumdes-polman.id</small>
                </button>
                <button type="button" class="demo-account-btn" data-demo-email="admin.bumiayu@sibumdes-polman.id" data-demo-pass="password">
                    <span class="badge badge-success">Admin BUMDes (desa_id #1)</span>
                    <strong>BUMDes Bumiayu • Wonomulyo</strong>
                    <small>admin.bumiayu@sibumdes-polman.id</small>
                </button>
                <button type="button" class="demo-account-btn" data-demo-email="admin.bonde@sibumdes-polman.id" data-demo-pass="password">
                    <span class="badge badge-success">Admin BUMDes (desa_id #2)</span>
                    <strong>BUMDes Bonde • Campalagian</strong>
                    <small>admin.bonde@sibumdes-polman.id</small>
                </button>
                <button type="button" class="demo-account-btn" data-demo-email="admin.riso@sibumdes-polman.id" data-demo-pass="password">
                    <span class="badge badge-warning">Konfigurasi Awal (desa_id #3)</span>
                    <strong>BUMDes Riso • Tapango</strong>
                    <small>admin.riso@sibumdes-polman.id</small>
                </button>
                <button type="button" class="demo-account-btn" data-demo-email="amir.tani@warga-polman.id" data-demo-pass="password">
                    <span class="badge badge-neutral">Warga Petani (desa_id #1)</span>
                    <strong>Pak Amiruddin • Bumiayu</strong>
                    <small>amir.tani@warga-polman.id</small>
                </button>
                <button type="button" class="demo-account-btn" data-demo-email="pembeli@warga-polman.id" data-demo-pass="password">
                    <span class="badge badge-neutral">Pembeli Umum</span>
                    <strong>Andi Tenri • Polewali</strong>
                    <small>pembeli@warga-polman.id</small>
                </button>
            </div>
        </aside>
    </div>
</section>
