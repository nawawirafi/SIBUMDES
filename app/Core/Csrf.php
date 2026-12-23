<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Proteksi Cross-Site Request Forgery (CSRF) wajib untuk setiap form & mutasi data.
 */
final class Csrf
{
    public static function token(): string
    {
        Session::start();
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    public static function verify(?string $submittedToken): bool
    {
        Session::start();
        if (empty($_SESSION['_csrf_token']) || !is_string($submittedToken) || $submittedToken === '') {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $submittedToken);
    }
}
