<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use Throwable;

/** Transisi pending/unpaid -> cancelled saat batas UTC terlewati. */
final class BookingLifecycle
{
    /**
     * Dipanggil ketika baris booking bersangkutan SUDAH dikunci FOR UPDATE
     * di dalam transaksi pemanggil. Tidak boleh dipanggil secara mandiri.
     */
    public static function expireLocked(PDO $db, int $bookingId): bool
    {
        $change = $db->prepare("UPDATE bookings
            SET status='cancelled', cancelled_at=UTC_TIMESTAMP()
            WHERE id=? AND status='pending' AND payment_status='unpaid'
              AND payment_expires_at IS NOT NULL
              AND payment_expires_at <= UTC_TIMESTAMP()");
        $change->execute([$bookingId]);
        if ($change->rowCount() !== 1) {
            return false;
        }

        // Stok berasal dari alokasi yang belum dilepas, bukan decrement total_units.
        $release = $db->prepare('UPDATE booking_allocations
            SET released_at=UTC_TIMESTAMP()
            WHERE booking_id=? AND released_at IS NULL');
        $release->execute([$bookingId]);

        $event = $db->prepare("INSERT INTO booking_events
            (booking_id,actor_user_id,event_type,from_status,to_status,payload)
            VALUES (?,NULL,'booking_expired','pending','cancelled',?)");
        $event->execute([$bookingId, json_encode([
            'reason' => 'expired_unpaid', 'payment_mode' => 'simulation'
        ], JSON_THROW_ON_ERROR)]);
        return true;
    }

    /**
     * Memproses tepat satu booking. Owner ID opsional untuk halaman privat.
     * Returns: expired | unchanged | not_found.
     */
    public static function expireOne(int $bookingId, ?int $ownerId = null): string
    {
        if ($bookingId < 1 || ($ownerId !== null && $ownerId < 1)) {
            return 'not_found';
        }
        $db = Database::connection();
        $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $db->beginTransaction();
        try {
            if ($ownerId === null) {
                $query = $db->prepare('SELECT id,status,payment_status FROM bookings WHERE id=? FOR UPDATE');
                $query->execute([$bookingId]);
            } else {
                $query = $db->prepare('SELECT id,status,payment_status FROM bookings WHERE id=? AND user_id=? FOR UPDATE');
                $query->execute([$bookingId, $ownerId]);
            }
            $booking = $query->fetch(PDO::FETCH_ASSOC);
            if (!$booking) {
                $db->commit();
                return 'not_found';
            }
            $changed = $booking['status'] === 'pending'
                && $booking['payment_status'] === 'unpaid'
                && self::expireLocked($db, $bookingId);
            $db->commit();
            return $changed ? 'expired' : 'unchanged';
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    /**
     * Sapuan terbatas, tiap booking ditangani dalam transaksi sendiri.
     * Sisa booking akan diselesaikan pada pemanggilan berikutnya.
     */
    public static function expireDue(int $limit = 50): int
    {
        $limit = max(1, min(200, $limit));
        $db = Database::connection();
        $stmt = $db->query("SELECT id FROM bookings
            WHERE status='pending' AND payment_status='unpaid'
              AND payment_expires_at <= UTC_TIMESTAMP()
            ORDER BY payment_expires_at, id LIMIT $limit");
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $expired = 0;
        foreach ($ids as $id) {
            if (self::expireOne((int)$id) === 'expired') $expired++;
        }
        return $expired;
    }

    public static function countDue(): int
    {
        return (int) Database::connection()->query("SELECT COUNT(*) FROM bookings
            WHERE status='pending' AND payment_status='unpaid'
              AND payment_expires_at <= UTC_TIMESTAMP()") ->fetchColumn();
    }
}
