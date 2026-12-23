<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Kelas induk seluruh Controller MVC SIBUMDES Polewali Mandar.
 */
abstract class Controller
{
    /**
     * Render tampilan di dalam layout utama.
     *
     * @param array<string, mixed> $data
     */
    protected function view(string $viewPath, array $data = [], string $layout = 'layouts/main'): void
    {
        $viewsBase = dirname(__DIR__, 2) . '/views';
        $targetFile = $viewsBase . '/' . ltrim($viewPath, '/') . '.php';

        if (!is_file($targetFile)) {
            http_response_code(404);
            echo 'Halaman tampilan tidak ditemukan.';
            return;
        }

        $flash = Session::pullFlash();
        $formErrors = Session::pullErrors();
        $penggunaAktif = Auth::user();

        extract($data, EXTR_SKIP);

        ob_start();
        require $targetFile;
        $kontenUtama = (string) ob_get_clean();

        // Bersihkan old input setelah dirender pada halaman GET
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            Session::clearOldInput();
        }

        $layoutFile = $viewsBase . '/' . ltrim($layout, '/') . '.php';
        if (is_file($layoutFile)) {
            require $layoutFile;
        } else {
            echo $kontenUtama;
        }
    }

    /**
     * @param array<string, scalar|null> $params
     */
    protected function redirect(string $route, array $params = []): never
    {
        header('Location: ' . route_url($route, $params));
        exit;
    }

    /**
     * Wajibkan pengguna sudah login sebelum mengakses fitur.
     */
    protected function requireLogin(): void
    {
        if (!Auth::check()) {
            Session::flash('peringatan', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
            $this->redirect('auth/masuk');
        }
    }

    /**
     * Wajibkan pengguna memiliki salah satu peran yang diizinkan.
     *
     * @param array<int, string> $roles
     */
    protected function requireRole(array $roles): void
    {
        $this->requireLogin();
        $currentRole = Auth::role();
        if ($currentRole === null || !in_array($currentRole, $roles, true)) {
            http_response_code(403);
            Session::flash('bahaya', 'Akses ditolak: peran akun Anda tidak memiliki wewenang pada modul tersebut.');
            $this->redirect('beranda');
        }
    }

    /**
     * Ambil desa_id terisolasi dari sesi server untuk Admin BUMDes / Warga.
     */
    protected function requireSessionDesaId(): int
    {
        $desaId = Auth::desaId();
        if ($desaId === null || $desaId <= 0) {
            Session::flash('bahaya', 'Akun Anda belum terhubung ke identitas desa (desa_id) yang valid.');
            $this->redirect('beranda');
        }
        return $desaId;
    }

    /**
     * Validasi token CSRF pada seluruh permintaan POST.
     */
    protected function verifyCsrf(string $fallbackRoute = 'beranda'): void
    {
        $token = isset($_POST['_csrf_token']) ? (string) $_POST['_csrf_token'] : null;
        if (!Csrf::verify($token)) {
            Session::flash('bahaya', 'Sesi formulir telah kedaluwarsa atau token keamanan tidak valid. Silakan ulangi kembali.');
            $this->redirect($fallbackRoute);
        }
    }
}
