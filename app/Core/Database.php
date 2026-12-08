<?php
declare(strict_types=1);
namespace App\Core;
use PDO;
use RuntimeException;
final class Database {
    /** Hanya database V2. V1 dan database lain ditolak (fail-closed). */
    public const ALLOWED_DATABASES = ['nggunung_v2_clean', 'nggunung_v2_http_test'];

    /**
     * Nama database yang diizinkan: dua nama lokal di atas, atau nama di hosting yang diberi
     * awalan akun, misalnya InfinityFree `if0_12345678_nggunung_v2` atau cPanel `user_nggunung_v2_clean`.
     * Nama V1 / database lain tetap ditolak.
     */
    public static function isAllowedName(string $name): bool {
        return in_array($name, self::ALLOWED_DATABASES, true)
            || preg_match('/^[A-Za-z0-9_]+_nggunung_v2(_clean)?$/', $name) === 1;
    }
    private static ?PDO $connection = null;
    public static function connection(): PDO {
        if (self::$connection !== null) { return self::$connection; }
        $c = require APP_ROOT . '/config/database.php';
        if (!self::isAllowedName((string)($c['database'] ?? ''))) { throw new RuntimeException('Database V2 tidak sesuai.'); }
        $pdo = new PDO('mysql:host=' . $c['host'] . ';port=' . $c['port'] . ';dbname=' . $c['database'] . ';charset=utf8mb4', $c['username'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
        return self::$connection = $pdo;
    }
}
