<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use Throwable;

/** Pembayaran DEMO: tanpa transaksi uang sungguhan atau API payment gateway. */
final class BookingPayment
{
    /** Returns: confirmed | already_confirmed | expired | unavailable | not_found. */
    public static function simulate(int $bookingId, int $userId): string
    {
        if ($bookingId < 1 || $userId < 1) return 'not_found';
        $db = Database::connection();
        $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $db->beginTransaction();
        try {
            // Dua klik bersamaan dan proses expiry akan mengunci booking yang sama.
            $find = $db->prepare('SELECT id,status,payment_status,total_price
                FROM bookings WHERE id=? AND user_id=? FOR UPDATE');
            $find->execute([$bookingId, $userId]);
            $booking = $find->fetch(PDO::FETCH_ASSOC);
            if (!$booking) {
                $db->commit();
                return 'not_found';
            }
            if ($booking['status'] === 'confirmed' && $booking['payment_status'] === 'paid') {
                $db->commit();
                return 'already_confirmed';
            }
            if ($booking['status'] !== 'pending' || $booking['payment_status'] !== 'unpaid') {
                $db->commit();
                return 'unavailable';
            }

            // Syarat kedaluwarsa dievaluasi dalam SQL pada saat UPDATE, bukan
            // jam browser / jam PHP. Idempotent: hanya 1 perubahan state sah.
            $change = $db->prepare("UPDATE bookings
                SET status='confirmed',payment_status='paid'
                WHERE id=? AND user_id=? AND status='pending' AND payment_status='unpaid'
                  AND payment_expires_at > UTC_TIMESTAMP()");
            $change->execute([$bookingId, $userId]);
            if ($change->rowCount() === 1) {
                $event = $db->prepare("INSERT INTO booking_events
                    (booking_id,actor_user_id,event_type,from_status,to_status,payload)
                    VALUES (?,?,'payment_simulated','pending','confirmed',?)");
                $event->execute([$bookingId, $userId, json_encode([
                    'payment_mode' => 'simulation',
                    'amount' => (int)$booking['total_price'],
                    'real_money_transferred' => false
                ], JSON_THROW_ON_ERROR)]);
                // Booking confirmed tetap memegang alokasi, released_at tetap NULL.
                $db->commit();
                return 'confirmed';
            }

            // Jika jam habis tepat di tengah transaksi, batalkan di transaksi
            // yang sama; jangan pernah mencoba konfirmasi ulang booking expired.
            $expired = BookingLifecycle::expireLocked($db, $bookingId);
            $db->commit();
            return $expired ? 'expired' : 'unavailable';
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }
}
