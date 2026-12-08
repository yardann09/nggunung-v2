<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use App\Services\BookingLookup;
use PDO;

/** Read-only booking views. Never exposes contact data to public status pages. */
final class BookingReader
{
    public static function forUser(int $userId, int $page, int $perPage = 10, string $status = ''): array
    {
        $db = Database::connection();
        // Whitelist status before constructing the optional SQL fragment.
        $allowed = ['pending','confirmed','cancellation_pending','ongoing','completed','cancelled'];
        $status = in_array($status, $allowed, true) ? $status : '';
        $whereStatus = $status !== '' ? ' AND status = :status' : '';
        $count = $db->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = :owner' . $whereStatus);
        $count->bindValue(':owner', $userId, PDO::PARAM_INT);
        if ($status !== '') $count->bindValue(':status', $status);
        $count->execute();
        $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $rows = $db->prepare('SELECT b.id, b.booking_code, b.quantity, b.start_date,
            b.end_date, b.duration_days, b.total_price, b.status, b.payment_status,
            b.payment_expires_at, b.created_at, p.name AS product_name
            FROM bookings b JOIN products p ON p.id=b.product_id
            WHERE b.user_id = :owner' . ($status !== '' ? ' AND b.status = :status' : '') . '
            ORDER BY b.created_at DESC, b.id DESC
            LIMIT :limit OFFSET :offset');
        $rows->bindValue(':owner', $userId, PDO::PARAM_INT);
        if ($status !== '') $rows->bindValue(':status', $status);
        $rows->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $rows->bindValue(':offset', $offset, PDO::PARAM_INT);
        $rows->execute();
        return ['rows' => $rows->fetchAll(PDO::FETCH_ASSOC), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function findVerified(string $code, array $credential): ?int
    {
        // Lookup narrows by code; the contact match happens in constant-time PHP comparison.
        $q = Database::connection()->prepare('SELECT b.id,c.email,c.phone FROM bookings b
            JOIN booking_contacts c ON c.booking_id=b.id
            WHERE b.booking_code=? LIMIT 1');
        $q->execute([$code]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            // Similar compare work for unsuccessful lookups; uniform user-facing feedback.
            BookingLookup::matches($credential, 'unknown@example.invalid', '0000000000');
            return null;
        }
        return BookingLookup::matches($credential, $row['email'], $row['phone']) ? (int)$row['id'] : null;
    }

    public static function byId(int $id): ?array
    {
        $q = Database::connection()->prepare('SELECT b.id,b.user_id,b.booking_code,b.quantity,
            b.start_date,b.end_date,b.duration_days,b.total_price,b.status,b.payment_status,
            b.payment_expires_at,b.return_due_at,b.created_at,b.picked_up_at,
            p.name AS product_name
            FROM bookings b JOIN products p ON p.id=b.product_id
            WHERE b.id=? LIMIT 1');
        $q->execute([$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
