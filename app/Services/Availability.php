<?php
declare(strict_types=1);
namespace App\Services;
use DateTimeImmutable;
final class Availability {
    public static function calculate(array $products, array $components, array $allocations, array $dates): array {
        $reserved = [];
        foreach ($allocations as $row) {
            $id = (string)$row['product_id'];
            $from = max($dates['start'], $row['start_date']);
            $to = $row['status'] === 'ongoing' ? $dates['end'] : min($dates['end'], $row['end_date']);
            for ($d = new DateTimeImmutable($from); $d->format('Y-m-d') <= $to; $d = $d->modify('+1 day')) {
                $day = $d->format('Y-m-d');
                $reserved[$id][$day] = ($reserved[$id][$day] ?? 0) + (int)$row['allocated_units'];
            }
        }
        $base = []; $out = [];
        foreach ($products as $row) {
            $id = (string)$row['id'];
            $peak = max($reserved[$id] ?? [0]);
            $base[$id] = $row['total_units'] === null ? 0 : max(0, (int)$row['total_units'] - (int)$row['maintenance_units'] - $peak);
            $out[$id] = $base[$id];
        }
        $parts = [];
        foreach ($components as $row) { $parts[$row['package_product_id']][] = $row; }
        foreach ($products as $row) {
            $id = (string)$row['id'];
            if ($row['product_type'] !== 'package' || $row['stock_mode'] !== 'components') { continue; }
            if (empty($parts[$id])) { $out[$id] = 0; continue; }
            foreach ($parts[$id] as $part) {
                $qty = (int)$part['units_per_package'];
                $out[$id] = min($out[$id], $qty > 0 && $part['product_type'] === 'item' ? intdiv($base[$part['component_product_id']] ?? 0, $qty) : 0);
            }
        }
        return $out;
    }
}
