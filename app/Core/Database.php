<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Manajer koneksi PDO terpusat (mendukung MySQL/MariaDB InnoDB sebagai driver utama
 * serta SQLite lokal bila dikonfigurasi pada DB_CONNECTION=sqlite).
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'mysql';

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $driver = strtolower(Env::get('DB_CONNECTION', 'mysql'));
        self::$driver = $driver;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            if ($driver === 'sqlite') {
                $dbPath = Env::get('DB_DATABASE', dirname(__DIR__, 2) . '/storage/sibumdes_local.sqlite');
                $dir = dirname($dbPath);
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                self::$pdo = new PDO('sqlite:' . $dbPath, null, null, $options);
                self::$pdo->exec('PRAGMA foreign_keys = ON;');
                self::$pdo->exec('PRAGMA busy_timeout = 5000;');
                SqliteBootstrap::ensureInitialized(self::$pdo);
            } else {
                $host = Env::get('DB_HOST', '127.0.0.1');
                $port = Env::get('DB_PORT', '3306');
                $name = Env::get('DB_DATABASE', 'sibumdes_polman');
                $user = Env::get('DB_USERNAME', 'root');
                $pass = Env::get('DB_PASSWORD', '');

                $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
                self::$pdo = new PDO($dsn, $user, $pass, $options);
            }
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Koneksi database belum aktif. Pastikan layanan MySQL/MariaDB berjalan dan skrip migrasi telah diimpor sesuai panduan README.md.'
            );
        }

        return self::$pdo;
    }

    public static function isMysql(): bool
    {
        self::connection();
        return self::$driver === 'mysql';
    }

    /**
     * Klausa penguncian baris transaksi (Row Locking) untuk mencegah double-booking stok.
     */
    public static function forUpdateClause(): string
    {
        return self::isMysql() ? ' FOR UPDATE' : '';
    }
}
