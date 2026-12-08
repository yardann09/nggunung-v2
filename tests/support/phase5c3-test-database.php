<?php
declare(strict_types=1);
/** Pengganti koneksi DB KHUSUS untuk runner CLI Fase 5C3; tidak untuk aplikasi web. */
namespace App\Core;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $isolated = null;

    public static function setIsolatedConnection(PDO $pdo): void
    {
        $database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        if (preg_match('/^nggunung_v2_f5c3_test_[a-f0-9]{12}$/D', $database) !== 1) {
            throw new RuntimeException('DIBLOKIR: koneksi bukan database uji Fase 5C3 yang baru.');
        }
        self::$isolated = $pdo;
    }

    public static function connection(): PDO
    {
        if (self::$isolated === null) {
            throw new RuntimeException('Koneksi terisolasi Fase 5C3 belum disiapkan.');
        }
        $database = (string) self::$isolated->query('SELECT DATABASE()')->fetchColumn();
        if (preg_match('/^nggunung_v2_f5c3_test_[a-f0-9]{12}$/D', $database) !== 1) {
            throw new RuntimeException('DIBLOKIR: database uji berubah di tengah pengujian.');
        }
        return self::$isolated;
    }
}
