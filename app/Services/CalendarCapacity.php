<?php
declare(strict_types=1);
namespace App\Services;

use DateTimeImmutable;

/** Menghitung puncak alokasi per tanggal; tidak menjumlahkan seluruh overlap. */
final class CalendarCapacity
{
    public static function available(int $total, int $maintenance, string $start, string $end, array $allocations): int
    {
        $occupied = [];
        foreach ($allocations as $a) {
            $from = max($start, (string)$a['start_date']);
            $until = ($a['status'] ?? '') === 'ongoing' ? $end : min($end, (string)$a['end_date']);
            if ($from > $until) continue;
            for ($d = new DateTimeImmutable($from); $d->format('Y-m-d') <= $until; $d = $d->modify('+1 day')) {
                $day = $d->format('Y-m-d');
                $occupied[$day] = ($occupied[$day] ?? 0) + (int)$a['allocated_units'];
            }
        }
        return max(0, $total - $maintenance - max($occupied ?: [0]));
    }
}
