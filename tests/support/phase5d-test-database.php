<?php
declare(strict_types=1);
/** Hanya runner CLI 5D. Jangan gunakan kelas ini dalam aplikasi web. */
namespace App\Core;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $isolated = null;
    private static ?string $name = null;

    public static function setIsolatedConnection(PDO $pdo): void
    {
        if (self::$isolated !== null) throw new RuntimeException('Koneksi uji tidak boleh diganti.');
        $name = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        if (preg_match('/^nggunung_v2_f5d_test_[a-f0-9]{12}$/D', $name) !== 1) {
            throw new RuntimeException('BLOKIR: ini bukan database uji Fase 5D.');
        }
        self::$isolated = $pdo;
        self::$name = $name;
    }

    public static function connection(): PDO
    {
        if (self::$isolated === null || self::$name === null) {
            throw new RuntimeException('Koneksi uji belum disiapkan.');
        }
        $current = (string) self::$isolated->query('SELECT DATABASE()')->fetchColumn();
        if ($current !== self::$name) throw new RuntimeException('BLOKIR: target database berubah.');
        return self::$isolated;
    }
}
