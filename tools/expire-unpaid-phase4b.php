<?php
declare(strict_types=1);

/** Fase 7B-6.16: CLI expiry untuk database V2 (clean atau http_test). */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\BookingLifecycle;

$mode = $argv[1] ?? 'check';
$limitRaw = $argv[2] ?? '50';
if (!in_array($mode, ['check', 'run'], true) || !preg_match('/^[1-9][0-9]{0,2}$/D', $limitRaw) || (int)$limitRaw > 200) {
    fwrite(STDERR, "Penggunaan: php tools/expire-unpaid-phase4b.php [check|run] [limit 1..200]\n");
    exit(2);
}
try {
    $db = Database::connection();
    $dbName = (string)$db->query('SELECT DATABASE()')->fetchColumn();
    // Fail-closed: jangan proses database lain, termasuk V1 atau database produksi.
    if (!Database::isAllowedName((string)$dbName)) {
        throw new RuntimeException('DB guard gagal: hanya database V2 yang diizinkan; terdeteksi '. $dbName);
    }
    $before = BookingLifecycle::countDue();
    echo "Database: {$dbName}\nKedaluwarsa dan masih pending/unpaid: {$before}\n";
    if ($mode === 'check') {
        echo "CHECK ONLY: tanpa perubahan database.\n";
        exit(0);
    }
    $expired = BookingLifecycle::expireDue((int)$limitRaw);
    $after = BookingLifecycle::countDue();
    echo "Diproses: {$expired}\nMasih kedaluwarsa: {$after}\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR '.get_class($e).': '.$e->getMessage()."\n");
    exit(1);
}
