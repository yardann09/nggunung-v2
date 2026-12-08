<?php
declare(strict_types=1);
namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

/** State descriptions come from DB, not from invented pickup or return events. */
final class BookingDisplay
{
    public static function status(string $status): string
    {
        return match($status) {
            'pending' => 'Menunggu pembayaran simulasi',
            'confirmed' => 'Terkonfirmasi',
            'cancellation_pending' => 'Pembatalan menunggu keputusan',
            'ongoing' => 'Sedang disewa',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => 'Status tidak tersedia',
        };
    }
    public static function payment(string $status): string
    {
        return match($status) {
            'unpaid' => 'Belum dibayar',
            'paid' => 'Lunas',
            'refunded' => 'Dana dikembalikan',
            'expired' => 'Kedaluwarsa',
            default => $status === '' ? 'Tidak tersedia' : ucfirst(str_replace('_', ' ', $status)),
        };
    }
    /** Gabungan status booking + pembayaran untuk tampilan ringkas. */
    public static function combined(string $status, string $payment): string
    {
        return self::status($status) . ' · ' . self::payment($payment);
    }
    public static function event(string $type): string
    {
        return match($type) {
            'booking_created' => 'Booking dibuat',
            'payment_simulated' => 'Pembayaran simulasi dikonfirmasi',
            'booking_expired' => 'Kedaluwarsa (tidak dibayar)',
            'cancellation_requested' => 'Pembatalan diajukan',
            'cancellation_approved' => 'Pembatalan disetujui',
            'cancellation_rejected' => 'Pembatalan ditolak',
            'equipment_picked_up' => 'Alat diambil penyewa',
            'equipment_returned' => 'Alat dikembalikan',
            'special_return_appointment' => 'Janji pengembalian khusus dicatat',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }
    public static function cancellation(string $status): string
    {
        return match($status) {
            'pending' => 'Menunggu keputusan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => ucfirst($status),
        };
    }
    public static function productStatus(string $status): string
    {
        return match($status) { 'active' => 'Aktif', 'draft' => 'Draf', 'archived' => 'Diarsipkan', default => ucfirst($status) };
    }
    public static function timeWib(?string $datetime): string
    {
        if (!$datetime) return 'Belum tersedia';
        return (new DateTimeImmutable($datetime, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i').' WIB';
    }
    public static function expiredPending(array $booking, ?DateTimeImmutable $now = null): bool
    {
        if (($booking['status'] ?? '') !== 'pending' || ($booking['payment_status'] ?? '') !== 'unpaid'
            || empty($booking['payment_expires_at'])) return false;
        $now ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));
        return $now >= new DateTimeImmutable($booking['payment_expires_at'], new DateTimeZone('UTC'));
    }
    public static function pickupAllowed(array $booking): bool
    {
        return ($booking['status'] ?? '') === 'confirmed' && ($booking['payment_status'] ?? '') === 'paid';
    }
}
