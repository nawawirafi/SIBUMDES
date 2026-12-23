<?php
declare(strict_types=1);

use function App\Core\base_url;
use function App\Core\e;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfigurasi Database Diperlukan — SIBUMDES Polewali Mandar</title>
    <link rel="stylesheet" href="<?= e(base_url('css/style.css')) ?>">
</head>
<body>
    <main class="container section-pad">
        <div class="card card-pad" style="max-width: 680px; margin: 2rem auto;">
            <span class="badge badge-warning">Status Layanan Database</span>
            <h1 style="margin-top: 0.75rem;">Layanan Database Belum Terhubung</h1>
            <p class="text-muted"><?= e($pesanKesalahan ?? 'Pastikan konfigurasi database pada file .env telah sesuai.') ?></p>
            <div class="alert-box alert-info" style="margin-top: 1rem;">
                <strong>Langkah Cepat Aktivasi Lokal:</strong>
                <ol style="margin: 0.5rem 0 0 1.25rem; line-height: 1.7;">
                    <li>Salin berkas <code>.env.example</code> menjadi <code>.env</code> dan sesuaikan kredensial MySQL/MariaDB.</li>
                    <li>Impor berurutan skrip SQL di <code>database/migrations/001_*.sql</code> s/d <code>003_*.sql</code>.</li>
                    <li>Impor data awal contoh di <code>database/seeders/001_data_awal_polman.sql</code>.</li>
                </ol>
            </div>
        </div>
    </main>
</body>
</html>
