<?php
declare(strict_types=1);

/**
 * Audit pembayaran simulasi untuk booking yang SUDAH confirmed/paid.
 * `check`: SELECT saja. `retry`: panggil kembali model untuk menguji idempotensi.
 * Booking yang belum confirmed/paid tidak pernah diproses.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\BookingPayment;

$mode = $argv[1] ?? 'check';
$code = $argv[2] ?? 'NGG-20261201-0002';
if (!in_array($mode, ['check', 'retry'], true) || !preg_match('/^NGG-\d{8}-\d{4}$/D', $code)) {
    fwrite(STDERR, "Pemakaian: php tests/phase4b-idempotence-audit.php [check|retry] [NGG-YYYYMMDD-NNNN]\n");
    exit(2);
}

try {
    $db = Database::connection();
    $dbName = (string) $db->query('SELECT DATABASE()')->fetchColumn();
    if ($dbName !== 'nggunung_v2_clean') {
        throw new RuntimeException('Berhenti: database bukan V2 yang diizinkan.');
    }
    $read = $db->prepare('SELECT id,user_id,status,payment_status FROM bookings WHERE booking_code=? LIMIT 1');
    $read->execute([$code]);
    $b = $read->fetch(PDO::FETCH_ASSOC);
    if (!$b) throw new RuntimeException('Booking tidak ditemukan: ' . $code);
    $id = (int)$b['id'];
    $owner = (int)$b['user_id'];

    $counts = $db->prepare("SELECT COUNT(*) FROM booking_events WHERE booking_id=? AND event_type='payment_simulated'");
    $counts->execute([$id]);
    $before = (int)$counts->fetchColumn();
    $release = $db->prepare('SELECT COUNT(*) FROM booking_allocations WHERE booking_id=? AND released_at IS NOT NULL');
    $release->execute([$id]);
    $releasedBefore = (int)$release->fetchColumn();

    echo "Database: {$dbName}\nBooking: {$code}\nStatus: {$b['status']}/{$b['payment_status']}\n";
    echo "Event payment_simulated: {$before}\nAlokasi sudah dilepas: {$releasedBefore}\n";

    // Sebelum mencoba ulang, model harus sudah berada pada keadaan yang AMAN untuk idempotensi.
    if ($b['status'] !== 'confirmed' || $b['payment_status'] !== 'paid' || $before !== 1 || $releasedBefore !== 0) {
        throw new RuntimeException('Preflight FAIL: hanya booking confirmed/paid, 1 event pembayaran, tanpa alokasi yang dilepas yang boleh diuji.');
    }
    if ($mode === 'check') {
        echo "PASS: preflight idempotensi. Tidak ada data yang diubah.\n";
        exit(0);
    }

    // Jalur bisnis asli; booking confirmed harus menghasilkan already_confirmed tanpa update.
    $outcome = BookingPayment::simulate($id, $owner);
    $read->execute([$code]);
    $afterBooking = $read->fetch(PDO::FETCH_ASSOC);
    $counts->execute([$id]);
    $after = (int)$counts->fetchColumn();
    $release->execute([$id]);
    $releasedAfter = (int)$release->fetchColumn();

    echo "Hasil percobaan ulang: {$outcome}\nEvent sebelum/sesudah: {$before}/{$after}\n";
    $pass = $outcome === 'already_confirmed'
        && $afterBooking['status'] === 'confirmed'
        && $afterBooking['payment_status'] === 'paid'
        && $after === 1
        && $releasedAfter === 0;
    echo ($pass ? 'PASS' : 'FAIL') . ": tidak ada perubahan/event pembayaran ganda.\n";
    exit($pass ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL: ' . $e::class . ': ' . $e->getMessage() . "\n");
    exit(1);
}
