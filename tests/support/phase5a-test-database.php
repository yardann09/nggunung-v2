<?php
declare(strict_types=1);

// Pengganti App\Core\Database hanya untuk proses CLI terisolasi.
// Tidak mengimpor bootstrap aplikasi, tidak pernah memakai DB produksi.
namespace App\Core;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function setIsolatedConnection(PDO $pdo): void
    {
        $name = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        if (!preg_match('/^nggunung_v2_f5a_test_[a-f0-9]{10}$/D', $name)) {
            throw new RuntimeException('DIBLOKIR: koneksi bukan database test Fase 5A.');
        }
        self::$connection = $pdo;
    }

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            throw new RuntimeException('Koneksi database test belum disiapkan.');
        }
        return self::$connection;
    }
}
