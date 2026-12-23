<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Penjaga Autentikasi & Isolasi Multi-Tenant Berbasis Sesi Server (desa_id).
 */
final class Auth
{
    /**
     * @param array<string, mixed> $pengguna
     */
    public static function login(array $pengguna): void
    {
        Session::regenerate();
        $_SESSION['pengguna'] = [
            'id'             => (int) $pengguna['id'],
            'desa_id'        => isset($pengguna['desa_id']) && $pengguna['desa_id'] !== null ? (int) $pengguna['desa_id'] : null,
            'nama_lengkap'   => (string) $pengguna['nama_lengkap'],
            'email'          => (string) $pengguna['email'],
            'nomor_whatsapp' => (string) ($pengguna['nomor_whatsapp'] ?? ''),
            'peran'          => (string) $pengguna['peran'],
            'nama_desa'      => (string) ($pengguna['nama_desa'] ?? ''),
            'nama_bumdes'    => (string) ($pengguna['nama_bumdes'] ?? ''),
            'slug_desa'      => (string) ($pengguna['slug_desa'] ?? ''),
            'status_isolasi' => (string) ($pengguna['status_isolasi'] ?? ''),
        ];
    }

    /**
     * Perbarui metadata desa dalam sesi setelah Admin BUMDes mengaktifkan konfigurasi.
     */
    public static function refreshDesaMeta(string $namaDesa, string $namaBumdes, string $slugDesa, string $statusIsolasi): void
    {
        Session::start();
        if (isset($_SESSION['pengguna']) && is_array($_SESSION['pengguna'])) {
            $_SESSION['pengguna']['nama_desa'] = $namaDesa;
            $_SESSION['pengguna']['nama_bumdes'] = $namaBumdes;
            $_SESSION['pengguna']['slug_desa'] = $slugDesa;
            $_SESSION['pengguna']['status_isolasi'] = $statusIsolasi;
        }
    }

    public static function logout(): void
    {
        Session::start();
        unset($_SESSION['pengguna']);
        Session::regenerate();
    }

    public static function check(): bool
    {
        Session::start();
        return isset($_SESSION['pengguna']['id']) && (int) $_SESSION['pengguna']['id'] > 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        Session::start();
        return (isset($_SESSION['pengguna']) && is_array($_SESSION['pengguna'])) ? $_SESSION['pengguna'] : null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u !== null ? (int) $u['id'] : null;
    }

    public static function role(): ?string
    {
        $u = self::user();
        return $u !== null ? (string) $u['peran'] : null;
    }

    /**
     * Mengambil desa_id MURNI dari sesi server (Titik Kontrol #1: Isolasi desa_id).
     */
    public static function desaId(): ?int
    {
        $u = self::user();
        if ($u === null || $u['desa_id'] === null) {
            return null;
        }
        return (int) $u['desa_id'];
    }
}
