<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Pengelola sesi server aman, Flash Toast Notification, dan Old Input Retention.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

        session_name('SIBUMDES_POLMAN_SID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    public static function regenerate(): void
    {
        self::start();
        session_regenerate_id(true);
    }

    /**
     * Simpan pesan umpan balik (sukses, peringatan, bahaya, info) beserta opsional tautan WA.
     */
    public static function flash(string $tipe, string $pesan, ?string $waUrl = null, ?string $waLabel = null): void
    {
        self::start();
        $_SESSION['_flash'] = [
            'tipe'     => $tipe,
            'pesan'    => $pesan,
            'wa_url'   => $waUrl,
            'wa_label' => $waLabel,
        ];
    }

    /**
     * @return array{tipe: string, pesan: string, wa_url: ?string, wa_label: ?string}|null
     */
    public static function pullFlash(): ?array
    {
        self::start();
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }

    /**
     * Simpan isian form lama (kecuali kata sandi & token) agar tidak hilang saat validasi gagal.
     *
     * @param array<string, mixed> $input
     */
    public static function saveOldInput(array $input): void
    {
        self::start();
        unset($input['kata_sandi'], $input['konfirmasi_kata_sandi'], $input['_csrf_token']);
        $_SESSION['_old_input'] = $input;
    }

    public static function old(string $key, mixed $default = ''): string
    {
        self::start();
        if (isset($_SESSION['_old_input'][$key]) && !is_array($_SESSION['_old_input'][$key])) {
            return (string) $_SESSION['_old_input'][$key];
        }
        return (string) $default;
    }

    public static function clearOldInput(): void
    {
        self::start();
        unset($_SESSION['_old_input']);
    }

    /**
     * @param array<string, string> $errors
     */
    public static function setErrors(array $errors): void
    {
        self::start();
        $_SESSION['_form_errors'] = $errors;
    }

    public static function error(string $key): ?string
    {
        self::start();
        return isset($_SESSION['_form_errors'][$key]) ? (string) $_SESSION['_form_errors'][$key] : null;
    }

    /**
     * @return array<string, string>
     */
    public static function pullErrors(): array
    {
        self::start();
        $errors = $_SESSION['_form_errors'] ?? [];
        unset($_SESSION['_form_errors']);
        return is_array($errors) ? $errors : [];
    }
}
