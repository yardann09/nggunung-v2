<?php
declare(strict_types=1);

/**
 * Nggunung.id V2 — diagnostik read-only Fase 3C.
 * Jalankan HANYA di terminal: php tests/diagnose-dashboard.php
 * Tidak mencetak password, baris booking, atau data pribadi.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\OperationsDashboard;

try {
    $pdo = Database::connection();
    $schema = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    echo "Database: {$schema}\n";
    if ($schema !== 'nggunung_v2_clean') {
        fwrite(STDERR, "STOP: Tidak terhubung ke database V2 yang diizinkan.\n");
        exit(2);
    }
    echo 'MySQL/MariaDB: ' . (string) $pdo->query('SELECT VERSION()')->fetchColumn() . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL koneksi PDO: ' . $e::class . ': ' . $e->getMessage() . "\n");
    exit(1);
}

$zone = new DateTimeZone('Asia/Jakarta');
$utc  = new DateTimeZone('UTC');
$now = new DateTimeImmutable('now', $zone);
$dayStart = $now->setTime(0, 0);
$asUtc = static fn (DateTimeImmutable $d): string => $d->setTimezone($utc)->format('Y-m-d H:i:s');
$today = $now->format('Y-m-d');
$p7 = ['from' => $asUtc($dayStart->modify('-6 days')), 'until' => $asUtc($dayStart->modify('+1 day'))];
$p30 = ['from' => $asUtc($dayStart->modify('-29 days')), 'until' => $asUtc($dayStart->modify('+1 day'))];

/** @var array<string, array{0:string,1:array<string,string>}> $probes */
$probes = [
    '01 Booking mulai hari ini' => [
        "SELECT COUNT(*) FROM bookings WHERE start_date = :today AND status IN ('confirmed','cancellation_pending','ongoing','completed')",
        ['today' => $today],
    ],
    '02 Pembatalan pending' => [
        "SELECT COUNT(*) FROM cancellation_requests WHERE status = 'pending'",
        [],
    ],
    '03 Booking 30 hari' => [
        'SELECT COUNT(*) FROM bookings WHERE created_at >= :from AND created_at < :until',
        $p30,
    ],
    '04 Nilai booking simulasi' => [
        "SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE created_at >= :from AND created_at < :until AND payment_status = 'paid' AND status IN ('confirmed','cancellation_pending','ongoing','completed')",
        $p30,
    ],
    '05 Booking terbaru' => [
        'SELECT b.booking_code, p.name AS product_name, b.quantity, b.start_date, b.end_date, b.status, b.payment_status
         FROM bookings b JOIN products p ON p.id = b.product_id
         ORDER BY b.created_at DESC, b.id DESC LIMIT 10',
        [],
    ],
    '06 Antrean pembatalan' => [
        "SELECT b.booking_code, p.name AS product_name, c.requested_at
         FROM cancellation_requests c
         JOIN bookings b ON b.id = c.booking_id
         JOIN products p ON p.id = b.product_id
         WHERE c.status = 'pending'
         ORDER BY c.requested_at ASC, c.id ASC LIMIT 5",
        [],
    ],
    '07 Grafik booking 7 hari' => [
        'SELECT DATE(DATE_ADD(created_at, INTERVAL 7 HOUR)) AS local_day, COUNT(*) AS total
         FROM bookings WHERE created_at >= :from AND created_at < :until
         GROUP BY local_day ORDER BY local_day ASC',
        $p7,
    ],
    '08 Grafik pembatalan 7 hari' => [
        'SELECT DATE(DATE_ADD(requested_at, INTERVAL 7 HOUR)) AS local_day, COUNT(*) AS total
         FROM cancellation_requests WHERE requested_at >= :from AND requested_at < :until
         GROUP BY local_day ORDER BY local_day ASC',
        $p7,
    ],
    '09 Alokasi inventaris hari ini' => [
        "SELECT p.name AS product_name, i.total_units, i.maintenance_units,
            COALESCE(SUM(CASE WHEN a.released_at IS NULL
                AND b.start_date <= :today_start AND b.end_date >= :today_end
                AND ((b.status = 'pending' AND b.payment_status = 'unpaid' AND b.payment_expires_at > :now_utc)
                    OR b.status IN ('confirmed','cancellation_pending','ongoing'))
                THEN a.allocated_units ELSE 0 END), 0) AS allocated_today
         FROM inventory i JOIN products p ON p.id = i.product_id
         LEFT JOIN booking_allocations a ON a.inventory_id = i.id
         LEFT JOIN bookings b ON b.id = a.booking_id
         WHERE p.product_type = 'item'
         GROUP BY i.id, p.name, i.total_units, i.maintenance_units
         ORDER BY allocated_today DESC, p.name ASC LIMIT 8",
        ['today_start' => $today, 'today_end' => $today, 'now_utc' => $asUtc($now)],
    ],
];

$failures = 0;
foreach ($probes as $label => [$sql, $parameters]) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($parameters);
        $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "PASS: {$label}\n";
    } catch (Throwable $e) {
        ++$failures;
        echo "FAIL: {$label}\n";
        echo '      ' . $e::class . ': ' . $e->getMessage() . "\n";
    }
}

try {
    (new OperationsDashboard($pdo))->overview();
    echo "PASS: Pemanggilan OperationsDashboard::overview()\n";
} catch (Throwable $e) {
    ++$failures;
    echo 'FAIL: OperationsDashboard::overview(): ' . $e::class . ': ' . $e->getMessage() . "\n";
}

echo "Selesai: {$failures} kegagalan. Tidak ada data yang diubah.\n";
exit($failures === 0 ? 0 : 1);
