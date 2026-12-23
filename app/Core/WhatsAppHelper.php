<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Generator pesan & tautan resmi Notifikasi WhatsApp SIBUMDES Polewali Mandar.
 */
final class WhatsAppHelper
{
    public static function normalizeNumber(string $nomor): string
    {
        $digits = preg_replace('/\D+/', '', $nomor) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }
        return $digits;
    }

    public static function buildUrl(string $nomorTujuan, string $pesan): string
    {
        $clean = self::normalizeNumber($nomorTujuan);
        if ($clean === '') {
            return '#';
        }
        return 'https://wa.me/' . $clean . '?text=' . rawurlencode($pesan);
    }
}
