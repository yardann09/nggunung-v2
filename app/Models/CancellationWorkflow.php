<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use PDO;
use Throwable;

/** Fase 5B: semua status, alokasi dan audit diperbarui secara atomik. */
final class CancellationWorkflow
{
    private static function start(PDO $db): void
    {
        $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $db->beginTransaction();
    }

    public static function reason(mixed $raw): string
    {
        if (!is_string($raw)) throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
        $value = trim($raw);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($length < 10 || $length > 1000) throw new InvalidArgumentException('Alasan wajib 10–1000 karakter.');
        return $value;
    }

    public static function reviewNote(mixed $raw): string
    {
        if (!is_string($raw)) throw new InvalidArgumentException('Catatan keputusan wajib diisi.');
        $value = trim($raw);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($length < 10 || $length > 1000) throw new InvalidArgumentException('Catatan keputusan wajib 10–1000 karakter.');
        return $value;
    }

    public static function amount(mixed $raw, int $maximum): int
    {
        if (!is_string($raw) && !is_int($raw)) throw new InvalidArgumentException('Nominal refund simulasi tidak valid.');
        $text = (string)$raw;
        if (!preg_match('/^(0|[1-9][0-9]{0,14})$/D', $text)) throw new InvalidArgumentException('Nominal harus bilangan bulat Rupiah tanpa pemisah.');
        // 15 digit tetap aman di PHP 64-bit; bandingkan sebelum cast.
        if (strlen($text) > strlen((string)$maximum) || (strlen($text) === strlen((string)$maximum) && strcmp($text, (string)$maximum) > 0)) {
            throw new InvalidArgumentException('Nominal refund simulasi tidak boleh melebihi total biaya booking.');
        }
        return (int)$text;
    }

    private static function audit(PDO $db, int $bookingId, int $actor, string $type, string $from, string $to, array $payload): void
    {
        $q = $db->prepare('INSERT INTO booking_events(booking_id,actor_user_id,event_type,from_status,to_status,payload) VALUES(?,?,?,?,?,?)');
        $q->execute([$bookingId, $actor, $type, $from, $to, json_encode($payload, JSON_THROW_ON_ERROR)]);
    }

    public static function forUser(int $userId, int $bookingId): ?array
    {
        if ($userId < 1 || $bookingId < 1) return null;
        $q = Database::connection()->prepare('SELECT b.id,b.booking_code,b.user_id,b.product_id,b.quantity,b.start_date,b.end_date,b.status,b.payment_status,b.total_price,p.name AS product_name FROM bookings b JOIN products p ON p.id=b.product_id WHERE b.id=? AND b.user_id=?');
        $q->execute([$bookingId, $userId]);
        $booking = $q->fetch(PDO::FETCH_ASSOC);
        if (!$booking) return null;
        $q = Database::connection()->prepare('SELECT id,status,reason,review_note,requested_at,reviewed_at FROM cancellation_requests WHERE booking_id=? AND requested_by_user_id=? ORDER BY id DESC LIMIT 1');
        $q->execute([$bookingId, $userId]);
        $booking['cancellation'] = $q->fetch(PDO::FETCH_ASSOC) ?: null;
        return $booking;
    }

    public static function userRequests(int $userId): array
    {
        $q = Database::connection()->prepare('SELECT c.id,c.reason,c.status,c.review_note,c.requested_at,c.reviewed_at,b.booking_code,b.id AS booking_id,b.status AS booking_status,p.name AS product_name FROM cancellation_requests c JOIN bookings b ON b.id=c.booking_id JOIN products p ON p.id=b.product_id WHERE c.requested_by_user_id=? AND b.user_id=? ORDER BY c.id DESC LIMIT 30');
        $q->execute([$userId,$userId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Returns requested | already_pending | unavailable | not_found. */
    public static function request(int $bookingId, int $userId, string $reason): string
    {
        $reason = self::reason($reason);
        if ($bookingId < 1 || $userId < 1) return 'not_found';
        $db=Database::connection(); self::start($db);
        try {
            $q=$db->prepare('SELECT id,status,payment_status,picked_up_at FROM bookings WHERE id=? AND user_id=? FOR UPDATE');
            $q->execute([$bookingId,$userId]);$booking=$q->fetch(PDO::FETCH_ASSOC);
            if (!$booking) { $db->commit(); return 'not_found'; }
            if ($booking['status']==='cancellation_pending') {$db->commit();return 'already_pending';}
            if ($booking['status']!=='confirmed'||$booking['payment_status']!=='paid'||$booking['picked_up_at']!==null) {$db->commit();return 'unavailable';}
            $q=$db->prepare("SELECT id FROM cancellation_requests WHERE booking_id=? AND status='pending' ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $q->execute([$bookingId]);if($q->fetchColumn()) {$db->commit();return 'already_pending';}
            $q=$db->prepare("INSERT INTO cancellation_requests(booking_id,requested_by_user_id,reason,status,requested_at) VALUES(?,?,?,'pending',UTC_TIMESTAMP())");
            $q->execute([$bookingId,$userId,$reason]);$requestId=(int)$db->lastInsertId();
            $q=$db->prepare("UPDATE bookings SET status='cancellation_pending' WHERE id=? AND status='confirmed' AND payment_status='paid' AND picked_up_at IS NULL");
            $q->execute([$bookingId]);if($q->rowCount()!==1)throw new InvalidArgumentException('Status booking berubah. Muat ulang.');
            self::audit($db,$bookingId,$userId,'cancellation_requested','confirmed','cancellation_pending',['request_id'=>$requestId,'reason'=>$reason]);
            $db->commit();return 'requested';
        } catch (Throwable $e) {if($db->inTransaction())$db->rollBack();throw $e;}
    }

    public static function listing(string $status='pending', string $search=''): array
    {
        if (!in_array($status,['pending','approved','rejected','all'],true)) $status='pending';
        $search=substr(trim($search),0,60);
        $sql='SELECT c.id,c.booking_id,c.status,c.requested_at,c.reviewed_at,c.review_note,b.booking_code,b.status AS booking_status,b.total_price,p.name AS product_name FROM cancellation_requests c JOIN bookings b ON b.id=c.booking_id JOIN products p ON p.id=b.product_id WHERE 1=1';
        $params=[];
        if($status!=='all'){$sql.=' AND c.status=?';$params[]=$status;}
        if($search!==''){$sql.=' AND (b.booking_code LIKE ? OR p.name LIKE ?)';$params[]='%'.$search.'%';$params[]='%'.$search.'%';}
        $sql.=' ORDER BY (c.status=\'pending\') DESC,c.requested_at ASC,c.id DESC LIMIT 60';
        $q=Database::connection()->prepare($sql);$q->execute($params);return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function details(int $requestId): ?array
    {
        if($requestId<1)return null;
        $q=Database::connection()->prepare('SELECT c.*,b.booking_code,b.status AS booking_status,b.payment_status,b.total_price,b.quantity,b.start_date,b.end_date,b.picked_up_at,p.name AS product_name FROM cancellation_requests c JOIN bookings b ON b.id=c.booking_id JOIN products p ON p.id=b.product_id WHERE c.id=?');
        $q->execute([$requestId]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
    }

    /** Returns approved | rejected | already_reviewed | unavailable | not_found. */
    public static function decide(int $requestId,int $staffId,string $decision,string $note,mixed $amountRaw=null): string
    {
        if($requestId<1||$staffId<1)return 'not_found';
        if(!in_array($decision,['approve','reject'],true))throw new InvalidArgumentException('Keputusan pembatalan tidak valid.');
        $note=self::reviewNote($note);
        $db=Database::connection();self::start($db);
        try {
            // Cari booking_id dahulu, kemudian selalu kunci booking sebelum permohonan.
            $q=$db->prepare('SELECT booking_id FROM cancellation_requests WHERE id=?');$q->execute([$requestId]);$bookingId=(int)$q->fetchColumn();
            if(!$bookingId){$db->commit();return 'not_found';}
            $q=$db->prepare('SELECT id,status,payment_status,total_price,picked_up_at FROM bookings WHERE id=? FOR UPDATE');$q->execute([$bookingId]);$booking=$q->fetch(PDO::FETCH_ASSOC);
            if(!$booking){$db->commit();return 'not_found';}
            $q=$db->prepare('SELECT id,booking_id,status FROM cancellation_requests WHERE id=? FOR UPDATE');$q->execute([$requestId]);$request=$q->fetch(PDO::FETCH_ASSOC);
            if(!$request||(int)$request['booking_id']!==$bookingId){$db->commit();return 'not_found';}
            if($request['status']!=='pending'){$db->commit();return 'already_reviewed';}
            if($booking['status']!=='cancellation_pending'||$booking['payment_status']!=='paid'||$booking['picked_up_at']!==null){$db->commit();return 'unavailable';}

            if($decision==='approve') {
                $refund=self::amount($amountRaw,(int)$booking['total_price']);
                $alloc=$db->prepare('SELECT id,released_at FROM booking_allocations WHERE booking_id=? ORDER BY inventory_id,id FOR UPDATE');
                $alloc->execute([$bookingId]);$rows=$alloc->fetchAll(PDO::FETCH_ASSOC);
                if(!$rows)throw new InvalidArgumentException('Alokasi booking tidak ditemukan; pembatalan dibatalkan.');
                foreach($rows as $row)if($row['released_at']!==null)throw new InvalidArgumentException('Alokasi sudah dilepas sebagian. Tindakan dibatalkan.');
                $q=$db->prepare('UPDATE booking_allocations SET released_at=UTC_TIMESTAMP() WHERE booking_id=? AND released_at IS NULL');
                $q->execute([$bookingId]);if($q->rowCount()!==count($rows))throw new InvalidArgumentException('Alokasi berubah bersamaan. Pembatalan dibatalkan.');
                // Payment_status refunded hanya tanda administratif simulasi, BUKAN bukti transfer riil.
                $paymentStatus=$refund>0?'refunded':'paid';
                $q=$db->prepare("UPDATE bookings SET status='cancelled',payment_status=?,cancelled_at=UTC_TIMESTAMP() WHERE id=? AND status='cancellation_pending' AND payment_status='paid'");
                $q->execute([$paymentStatus,$bookingId]);if($q->rowCount()!==1)throw new InvalidArgumentException('Status booking berubah. Pembatalan dibatalkan.');
                $q=$db->prepare("UPDATE cancellation_requests SET status='approved',reviewed_by_user_id=?,review_note=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'");
                $q->execute([$staffId,$note,$requestId]);if($q->rowCount()!==1)throw new InvalidArgumentException('Permohonan berubah. Pembatalan dibatalkan.');
                self::audit($db,$bookingId,$staffId,'cancellation_approved','cancellation_pending','cancelled',['request_id'=>$requestId,'allocated_rows_released'=>count($rows),'review_note'=>$note]);
                self::audit($db,$bookingId,$staffId,'refund_administrative_recorded','cancelled','cancelled',[
                    'request_id'=>$requestId,'refund_amount_rupiah'=>$refund,'original_total_rupiah'=>(int)$booking['total_price'],
                    'mode'=>'simulation','real_money_transferred'=>false,'note'=>$note
                ]);
                $result='approved';
            } else {
                $q=$db->prepare("UPDATE cancellation_requests SET status='rejected',reviewed_by_user_id=?,review_note=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'");
                $q->execute([$staffId,$note,$requestId]);if($q->rowCount()!==1)throw new InvalidArgumentException('Permohonan berubah. Penolakan dibatalkan.');
                $q=$db->prepare("UPDATE bookings SET status='confirmed' WHERE id=? AND status='cancellation_pending' AND payment_status='paid'");
                $q->execute([$bookingId]);if($q->rowCount()!==1)throw new InvalidArgumentException('Status booking berubah. Penolakan dibatalkan.');
                self::audit($db,$bookingId,$staffId,'cancellation_rejected','cancellation_pending','confirmed',['request_id'=>$requestId,'review_note'=>$note]);
                $result='rejected';
            }
            $db->commit();return $result;
        } catch(Throwable $e) {if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
