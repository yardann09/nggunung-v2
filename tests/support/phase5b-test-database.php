<?php
declare(strict_types=1);
/** Pengganti koneksi database HANYA untuk CLI pengujian terisolasi. */
namespace App\Core;
use PDO;
use RuntimeException;
final class Database
{
    private static ?PDO $connection=null;
    public static function setIsolatedConnection(PDO $pdo): void
    {
        $name=(string)$pdo->query('SELECT DATABASE()')->fetchColumn();
        if(!preg_match('/^nggunung_v2_f5b_test_[a-f0-9]{10}$/D',$name))throw new RuntimeException('DIBLOKIR: target tidak sesuai database pengujian Fase 5B.');
        self::$connection=$pdo;
    }
    public static function connection(): PDO
    {
        if(!self::$connection)throw new RuntimeException('Koneksi pengujian Fase 5B belum disiapkan.');
        return self::$connection;
    }
}
