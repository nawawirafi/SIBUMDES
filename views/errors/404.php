<?php
declare(strict_types=1);

use function App\Core\base_url;
use function App\Core\e;
use function App\Core\route_url;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Halaman Tidak Ditemukan — SIBUMDES Polewali Mandar</title>
    <link rel="stylesheet" href="<?= e(base_url('css/style.css')) ?>">
</head>
<body>
    <main class="container section-pad">
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">404</div>
            <h1>Halaman Tidak Ditemukan</h1>
            <p>Alamat halaman yang Anda tuju tidak tersedia atau telah dipindahkan dalam portal SIBUMDES Polewali Mandar.</p>
            <a href="<?= e(route_url('beranda')) ?>" class="btn btn-primary">Kembali ke Beranda Portal</a>
        </div>
    </main>
</body>
</html>
