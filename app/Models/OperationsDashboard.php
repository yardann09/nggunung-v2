<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/** Dashboard read-only: semua agregat dibaca langsung dari database V2. */
final class OperationsDashboard
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public const PERIODS = [
        '7h' => ['label' => '7 hari', 'title' => '7 hari terakhir · per hari'],
        '30h' => ['label' => '30 hari', 'title' => '30 hari terakhir · per minggu'],
        '12b' => ['label' => '12 bulan', 'title' => '12 bulan terakhir · per bulan'],
    ];

    /** @return array<string, mixed> */
    public function overview(string $period = '7h'): array
    {
        if (!isset(self::PERIODS[$period])) { $period = '7h'; }
        $jakarta = new DateTimeZone('Asia/Jakarta');
        $utc = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('now', $jakarta);
        $today = $now->format('Y-m-d');
        $startOfDay = $now->setTime(0, 0);
        $start7 = $startOfDay->modify('-6 days');
        $start30 = $startOfDay->modify('-29 days');
        $endDay = $startOfDay->modify('+1 day');
        $asUtc = static fn (DateTimeImmutable $d): string => $d->setTimezone($utc)->format('Y-m-d H:i:s');
        $nowUtc = $asUtc($now);
        $p30 = ['from' => $asUtc($start30), 'until' => $asUtc($endDay)];
        $p7 = ['from' => $asUtc($start7), 'until' => $asUtc($endDay)];

        $startToday = $this->scalar(
            "SELECT COUNT(*) FROM bookings WHERE start_date = :today AND status IN ('confirmed','cancellation_pending','ongoing','completed')",
            ['today' => $today]
        );
        $waitingCancel = $this->scalar(
            "SELECT COUNT(*) FROM cancellation_requests WHERE status = 'pending'"
        );
        $booked30 = $this->scalar(
            'SELECT COUNT(*) FROM bookings WHERE created_at >= :from AND created_at < :until',
            $p30
        );
        $paid30 = $this->scalar(
            "SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE created_at >= :from AND created_at < :until AND payment_status = 'paid' AND status IN ('confirmed','cancellation_pending','ongoing','completed')",
            $p30
        );

        $recent = $this->rows(
            "SELECT b.booking_code, p.name AS product_name, b.quantity, b.start_date, b.end_date, b.status, b.payment_status
             FROM bookings b JOIN products p ON p.id = b.product_id
             ORDER BY b.created_at DESC, b.id DESC LIMIT 10"
        );
        $pending = $this->rows(
            "SELECT b.booking_code, p.name AS product_name, c.requested_at
             FROM cancellation_requests c
             JOIN bookings b ON b.id = c.booking_id
             JOIN products p ON p.id = b.product_id
             WHERE c.status = 'pending'
             ORDER BY c.requested_at ASC, c.id ASC LIMIT 5"
        );
        $bookings7 = $this->rows(
            'SELECT DATE(DATE_ADD(created_at, INTERVAL 7 HOUR)) AS local_day, COUNT(*) AS total
             FROM bookings WHERE created_at >= :from AND created_at < :until
             GROUP BY local_day ORDER BY local_day ASC', $p7
        );
        $cancellations7 = $this->rows(
            'SELECT DATE(DATE_ADD(requested_at, INTERVAL 7 HOUR)) AS local_day, COUNT(*) AS total
             FROM cancellation_requests WHERE requested_at >= :from AND requested_at < :until
             GROUP BY local_day ORDER BY local_day ASC', $p7
        );
        $inventoryToday = $this->rows(
            "SELECT p.name AS product_name, i.total_units, i.maintenance_units,
                COALESCE(SUM(CASE WHEN a.released_at IS NULL
                    AND b.start_date <= :today_start AND b.end_date >= :today_end
                    AND ((b.status = 'pending' AND b.payment_status = 'unpaid' AND b.payment_expires_at > :now_utc)
                        OR b.status IN ('confirmed','cancellation_pending','ongoing'))
                    THEN a.allocated_units ELSE 0 END), 0) AS allocated_today
             FROM inventory i JOIN products p ON p.id = i.product_id
             LEFT JOIN booking_allocations a ON a.inventory_id = i.id
             LEFT JOIN bookings b ON b.id = a.booking_id
             WHERE p.product_type = 'item' AND p.status = 'active'
             GROUP BY i.id, p.name, i.total_units, i.maintenance_units
             ORDER BY allocated_today DESC, p.name ASC LIMIT 8",
            ['today_start' => $today, 'today_end' => $today, 'now_utc' => $nowUtc]
        );

        // Rentang periode yang dipilih (WIB), dibagi menjadi beberapa kelompok batang.
        $buckets = self::buckets($period, $startOfDay);
        $rangeStart = $buckets[0]['start'];
        $pRange = ['from' => $asUtc($rangeStart), 'until' => $asUtc($endDay)];
        $bookingDays = $this->rows(
            'SELECT DATE(DATE_ADD(created_at, INTERVAL 7 HOUR)) AS local_day, COUNT(*) AS total
             FROM bookings WHERE created_at >= :from AND created_at < :until GROUP BY local_day', $pRange
        );
        $cancelDays = $this->rows(
            'SELECT DATE(DATE_ADD(requested_at, INTERVAL 7 HOUR)) AS local_day, COUNT(*) AS total
             FROM cancellation_requests WHERE requested_at >= :from AND requested_at < :until GROUP BY local_day', $pRange
        );
        // Tingkat pemakaian stok = unit-hari teralokasi ÷ (total unit × jumlah hari periode).
        // Hanya booking yang benar-benar dipakai/terjadwal; booking batal/kedaluwarsa tidak dihitung.
        $rangeFrom = $rangeStart->format('Y-m-d');
        $rangeTo = $today;
        $periodDays = (int)$rangeStart->diff($startOfDay)->days + 1;
        $utilization = $this->rows(
            "SELECT p.name AS product_name, i.total_units, i.maintenance_units,
                COALESCE(SUM(CASE WHEN b.id IS NOT NULL AND a.start_date <= :to1 AND a.end_date >= :from1
                    THEN a.allocated_units * (DATEDIFF(LEAST(a.end_date, :to2), GREATEST(a.start_date, :from2)) + 1) ELSE 0 END), 0) AS unit_days
             FROM inventory i JOIN products p ON p.id = i.product_id
             LEFT JOIN booking_allocations a ON a.inventory_id = i.id
             LEFT JOIN bookings b ON b.id = a.booking_id AND b.status IN ('confirmed','cancellation_pending','ongoing','completed')
             WHERE p.product_type = 'item' AND p.status = 'active'
             GROUP BY i.id, p.name, i.total_units, i.maintenance_units",
            ['to1' => $rangeTo, 'from1' => $rangeFrom, 'to2' => $rangeTo, 'from2' => $rangeFrom]
        );
        foreach ($utilization as &$u) {
            $capacity = (int)$u['total_units'] * $periodDays;
            $u['capacity_days'] = $capacity;
            $u['unit_days'] = (int)$u['unit_days'];
            $u['percent'] = $capacity > 0 ? min(100.0, round(100 * $u['unit_days'] / $capacity, 1)) : 0.0;
        }
        unset($u);
        usort($utilization, static fn(array $a, array $b): int => [$b['percent'], $b['unit_days'], $a['product_name']] <=> [$a['percent'], $a['unit_days'], $b['product_name']]);

        return [
            'period' => $period,
            'periodLabel' => self::PERIODS[$period]['title'],
            'periodDays' => $periodDays,
            'bookingsSeries' => self::bucketSeries($bookingDays, $buckets),
            'cancellationsSeries' => self::bucketSeries($cancelDays, $buckets),
            'utilization' => $utilization,
            'today' => $today,
            'generatedAt' => $now->format('d/m/Y H:i') . ' WIB',
            'startToday' => $startToday,
            'waitingCancel' => $waitingCancel,
            'booked30' => $booked30,
            'paid30' => $paid30,
            'recent' => $recent,
            'pending' => $pending,
            'bookings7' => self::dailySeries($bookings7, $start7),
            'cancellations7' => self::dailySeries($cancellations7, $start7),
            'inventoryToday' => $inventoryToday,
        ];
    }

    /**
     * Nol hanya mengisi tanggal tanpa kejadian dari hasil query nyata.
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array{date:string,label:string,total:int}>
     */
    public static function dailySeries(array $rows, DateTimeImmutable $start): array
    {
        $values = [];
        foreach ($rows as $row) {
            $date = (string) ($row['local_day'] ?? '');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
                $values[$date] = (int) ($row['total'] ?? 0);
            }
        }
        $result = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->modify('+' . $i . ' days');
            $date = $day->format('Y-m-d');
            $result[] = ['date' => $date, 'label' => $day->format('d/m'), 'total' => $values[$date] ?? 0];
        }
        return $result;
    }

    /** @return list<array{start:DateTimeImmutable,end:DateTimeImmutable,label:string}> end eksklusif */
    public static function buckets(string $period, DateTimeImmutable $startOfToday): array
    {
        $tomorrow = $startOfToday->modify('+1 day');
        $out = [];
        if ($period === '12b') {
            $month = $startOfToday->modify('first day of this month')->modify('-11 months');
            $names = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
            for ($i = 0; $i < 12; $i++) {
                $s = $month->modify('+' . $i . ' months');
                $e = $s->modify('+1 month');
                $out[] = ['start' => $s, 'end' => $e > $tomorrow ? $tomorrow : $e, 'label' => $names[(int)$s->format('n') - 1] . ' ' . $s->format('y')];
            }
            return $out;
        }
        if ($period === '30h') {
            $start = $startOfToday->modify('-29 days');
            for ($s = $start; $s < $tomorrow; $s = $s->modify('+7 days')) {
                $e = $s->modify('+7 days');
                $e = $e > $tomorrow ? $tomorrow : $e;
                $out[] = ['start' => $s, 'end' => $e, 'label' => $s->format('d/m') . '–' . $e->modify('-1 day')->format('d/m')];
            }
            return $out;
        }
        $start = $startOfToday->modify('-6 days');
        for ($i = 0; $i < 7; $i++) {
            $s = $start->modify('+' . $i . ' days');
            $out[] = ['start' => $s, 'end' => $s->modify('+1 day'), 'label' => $s->format('d/m')];
        }
        return $out;
    }

    /**
     * @param array<int,array<string,mixed>> $rows baris local_day + total
     * @param list<array{start:DateTimeImmutable,end:DateTimeImmutable,label:string}> $buckets
     * @return array<int,array{date:string,label:string,total:int}>
     */
    public static function bucketSeries(array $rows, array $buckets): array
    {
        $result = [];
        foreach ($buckets as $b) {
            $result[] = ['date' => $b['start']->format('Y-m-d'), 'label' => $b['label'], 'total' => 0];
        }
        foreach ($rows as $row) {
            $date = (string)($row['local_day'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) { continue; }
            foreach ($buckets as $i => $b) {
                if ($date >= $b['start']->format('Y-m-d') && $date < $b['end']->format('Y-m-d')) {
                    $result[$i]['total'] += (int)($row['total'] ?? 0);
                    break;
                }
            }
        }
        return $result;
    }

    /** @param array<string, mixed> $params */
    private function scalar(string $sql, array $params = []): int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    /** @param array<string, mixed> $params @return array<int,array<string,mixed>> */
    private function rows(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
