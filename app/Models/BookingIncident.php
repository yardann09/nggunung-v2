<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Kondisi alat saat pengembalian (rusak/hilang) dan kewajiban penggantian,
 * dibaca untuk pemilik booking. Hanya baca; tidak mengubah data.
 */
final class BookingIncident
{
    /** @return list<array<string,mixed>> */
    public static function forBooking(int $bookingId): array
    {
        $q = Database::connection()->prepare(
            "SELECT p.name AS product_name, a.allocated_units, ri.returned_units, ri.damaged_units, ri.missing_units,
                    ri.condition_notes, m.status AS maintenance_status, m.resolution_note,
                    rc.status AS replacement_status, rc.reason AS replacement_reason, rc.resolution_note AS replacement_note,
                    rc.created_at AS replacement_created_at, rc.closed_at AS replacement_closed_at
             FROM booking_returns br
             JOIN booking_return_items ri ON ri.booking_return_id = br.id
             JOIN booking_allocations a ON a.id = ri.booking_allocation_id
             JOIN inventory i ON i.id = a.inventory_id
             JOIN products p ON p.id = i.product_id
             LEFT JOIN maintenance_records m ON m.booking_return_item_id = ri.id
             LEFT JOIN replacement_cases rc ON rc.maintenance_record_id = m.id
             WHERE br.booking_id = ? AND (ri.damaged_units > 0 OR ri.missing_units > 0)
             ORDER BY p.name"
        );
        $q->execute([$bookingId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ringkasan per booking untuk daftar riwayat.
     * @param list<int> $bookingIds
     * @return array<int,array{damaged:int,missing:int,open_replacement:int}>
     */
    public static function summaries(array $bookingIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $bookingIds), static fn(int $v): bool => $v > 0));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $q = Database::connection()->prepare(
            "SELECT br.booking_id, SUM(ri.damaged_units) AS damaged, SUM(ri.missing_units) AS missing,
                    SUM(CASE WHEN rc.status = 'requested' THEN 1 ELSE 0 END) AS open_replacement
             FROM booking_returns br
             JOIN booking_return_items ri ON ri.booking_return_id = br.id
             LEFT JOIN maintenance_records m ON m.booking_return_item_id = ri.id
             LEFT JOIN replacement_cases rc ON rc.maintenance_record_id = m.id
             WHERE br.booking_id IN ($in) AND (ri.damaged_units > 0 OR ri.missing_units > 0)
             GROUP BY br.booking_id"
        );
        $q->execute($ids);
        $out = [];
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int)$r['booking_id']] = ['damaged' => (int)$r['damaged'], 'missing' => (int)$r['missing'], 'open_replacement' => (int)$r['open_replacement']];
        }
        return $out;
    }

    public static function replacementLabel(?string $status, int $missing): string
    {
        return match ($status) {
            'requested' => 'Wajib diganti · menunggu barang pengganti',
            'received' => 'Pengganti sudah diterima Staff',
            'cancelled' => 'Kewajiban penggantian dibatalkan Staff',
            default => $missing > 0 ? 'Menunggu keputusan Staff soal penggantian' : 'Diperiksa Staff (perawatan)',
        };
    }
}
