<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use App\Services\OperationalRules as Rules;
use InvalidArgumentException;
use PDO;
use Throwable;

/** Aksi fisik Staff/Admin. Semua transisi dan audit dalam transaksi tunggal. */
final class RentalOperations
{
    public static function listing(string $status, string $search): array
    {
        $db=Database::connection();
        $allowed=['all','confirmed','ongoing','cancellation_pending','completed','cancelled','pending'];
        if (!in_array($status,$allowed,true)) $status='all';
        $search=function_exists('mb_substr')?mb_substr(trim($search),0,60,'UTF-8'):substr(trim($search),0,60);
        $sql='SELECT b.id,b.booking_code,b.status,b.payment_status,b.quantity,b.start_date,b.end_date,b.picked_up_at,b.completed_at,p.name AS product_name
              FROM bookings b JOIN products p ON p.id=b.product_id WHERE 1=1';
        $args=[];
        if ($status!=='all') { $sql.=' AND b.status=?'; $args[]=$status; }
        if ($search!=='') { $sql.=' AND (b.booking_code LIKE ? OR p.name LIKE ?)'; $args[]='%'.$search.'%'; $args[]='%'.$search.'%'; }
        $sql.=' ORDER BY (b.status IN (\'confirmed\',\'ongoing\')) DESC,b.start_date ASC,b.id DESC LIMIT 60';
        $q=$db->prepare($sql); $q->execute($args);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public static function details(int $bookingId): ?array
    {
        if ($bookingId<1) return null;
        $db=Database::connection();
        $q=$db->prepare('SELECT b.*,p.name AS product_name FROM bookings b JOIN products p ON p.id=b.product_id WHERE b.id=?');
        $q->execute([$bookingId]); $booking=$q->fetch(PDO::FETCH_ASSOC);
        if (!$booking) return null;
        $booking['allocations']=self::allocations($db,$bookingId,false);
        $a=$db->prepare("SELECT id,scheduled_at,status,note FROM return_appointments WHERE booking_id=? ORDER BY id DESC LIMIT 1");
        $a->execute([$bookingId]); $booking['appointment']=$a->fetch(PDO::FETCH_ASSOC) ?: null;
        $q=$db->prepare('SELECT event_type,from_status,to_status,created_at FROM booking_events WHERE booking_id=? ORDER BY id DESC LIMIT 8');
        $q->execute([$bookingId]);$booking['events']=$q->fetchAll(PDO::FETCH_ASSOC);
        $q=$db->prepare("SELECT id FROM cancellation_requests WHERE booking_id=? AND status='pending' ORDER BY id DESC LIMIT 1");
        $q->execute([$bookingId]);$booking['pending_cancellation_id']=(int)($q->fetchColumn() ?: 0);
        return $booking;
    }
    private static function allocations(PDO $db,int $bookingId,bool $lock): array
    {
        $q=$db->prepare('SELECT a.id,a.inventory_id,a.allocated_units,a.allocation_role,a.released_at,p.name AS product_name,p.product_type,p.stock_mode
             FROM booking_allocations a JOIN inventory i ON i.id=a.inventory_id JOIN products p ON p.id=i.product_id
             WHERE a.booking_id=? ORDER BY a.inventory_id'.($lock?' FOR UPDATE':''));
        $q->execute([$bookingId]); return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    private static function lockedBooking(PDO $db,int $bookingId): ?array
    {
        $q=$db->prepare('SELECT * FROM bookings WHERE id=? FOR UPDATE');$q->execute([$bookingId]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    private static function now(PDO $db): string {return (string)$db->query('SELECT UTC_TIMESTAMP()')->fetchColumn();}
    private static function begin(PDO $db): void {$db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');$db->beginTransaction();}
    private static function event(PDO $db,int $id,int $staff,string $type,string $from,string $to,array $payload): void
    {
        $q=$db->prepare('INSERT INTO booking_events(booking_id,actor_user_id,event_type,from_status,to_status,payload) VALUES(?,?,?,?,?,?)');
        $q->execute([$id,$staff,$type,$from,$to,json_encode($payload,JSON_THROW_ON_ERROR)]);
    }
    public static function pickup(int $bookingId,int $staffId): string
    {
        $db=Database::connection(); self::begin($db);
        try {
            $b=self::lockedBooking($db,$bookingId);
            if (!$b) { $db->commit();return 'not_found'; }
            if ($b['status']==='ongoing') {$db->commit();return 'already_picked_up';}
            if ($b['status']!=='confirmed'||$b['payment_status']!=='paid') { $db->commit();return 'unavailable'; }
            $now=self::now($db);
            if (!Rules::canPickup($now,$b['start_date'],$b['end_date'])) {$db->commit();return 'outside_pickup_window';}
            $alloc=self::allocations($db,$bookingId,true);
            if (!$alloc || count(array_filter($alloc,static fn($r)=>$r['released_at']!==null))>0) throw new InvalidArgumentException('Alokasi booking tidak lengkap atau sudah dilepaskan.');
            $q=$db->prepare("UPDATE bookings SET status='ongoing',picked_up_at=UTC_TIMESTAMP() WHERE id=? AND status='confirmed' AND payment_status='paid'");
            $q->execute([$bookingId]);if ($q->rowCount()!==1) throw new InvalidArgumentException('Status booking berubah. Muat ulang.');
            self::event($db,$bookingId,$staffId,'equipment_picked_up','confirmed','ongoing',['units_verified'=>true,'all_items'=>true]);
            $db->commit();return 'picked_up';
        } catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public static function specialAppointment(int $bookingId,int $staffId,string $time,string $note): string
    {
        $note=trim($note);if ((function_exists('mb_strlen')?mb_strlen($note,'UTF-8'):strlen($note))<5||(function_exists('mb_strlen')?mb_strlen($note,'UTF-8'):strlen($note))>500)throw new InvalidArgumentException('Alasan janji khusus wajib diisi (5–500 karakter).');
        $db=Database::connection();self::begin($db);
        try {
            $b=self::lockedBooking($db,$bookingId);
            if (!$b){$db->commit();return 'not_found';}
            if (!in_array($b['status'],['confirmed','ongoing'],true)||$b['payment_status']!=='paid'){$db->commit();return 'unavailable';}
            $utc=Rules::appointmentUTC($b['end_date'],$time);
            if ($utc<=self::now($db)){$db->commit();return 'appointment_past';}
            $q=$db->prepare("SELECT id FROM return_appointments WHERE booking_id=? AND status='scheduled' FOR UPDATE");$q->execute([$bookingId]);
            if ($q->fetchColumn()){$db->commit();return 'already_scheduled';}
            $q=$db->prepare("INSERT INTO return_appointments(booking_id,scheduled_at,agreed_by_staff_id,note,status) VALUES(?,?,?,?,'scheduled')");
            $q->execute([$bookingId,$utc,$staffId,$note]);
            self::event($db,$bookingId,$staffId,'special_return_appointment',$b['status'],$b['status'],['scheduled_at_utc'=>$utc,'note'=>$note]);
            $db->commit();return 'scheduled';
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public static function receive(int $bookingId,int $staffId,array $damage,array $missing,array $notes,string $overallNote): string
    {
        if ((function_exists('mb_strlen')?mb_strlen(trim($overallNote),'UTF-8'):strlen(trim($overallNote)))>1000)throw new InvalidArgumentException('Catatan pengembalian maksimal 1000 karakter.');
        $db=Database::connection();self::begin($db);
        try {
            $b=self::lockedBooking($db,$bookingId);
            if (!$b){$db->commit();return 'not_found';}
            if ($b['status']==='completed'){$db->commit();return 'already_completed';}
            if ($b['status']!=='ongoing'||$b['payment_status']!=='paid'||empty($b['picked_up_at'])){$db->commit();return 'unavailable';}
            $utc=self::now($db);$local=Rules::jakarta($utc);$clock=$local->format('H:i:s');
            $appointment=null;
            if ($clock>'17:00:00' && $clock<='18:00:00') {
                $q=$db->prepare("SELECT id,scheduled_at FROM return_appointments WHERE booking_id=? AND status='scheduled' FOR UPDATE");
                $q->execute([$bookingId]);$a=$q->fetch(PDO::FETCH_ASSOC);
                if ($a && Rules::jakarta($a['scheduled_at'])->format('Y-m-d')===$local->format('Y-m-d'))$appointment=(int)$a['id'];
            }
            if (!Rules::withinHours($utc,$appointment!==null)){$db->commit();return 'outside_return_window';}
            $alloc=self::allocations($db,$bookingId,true);
            if (!$alloc || count(array_filter($alloc,static fn($r)=>$r['released_at']!==null))>0)throw new InvalidArgumentException('Sebagian alokasi tidak tersedia; pengembalian parsial tidak diperbolehkan.');
            $review=Rules::validateCondition($alloc,$damage,$missing,$notes);
            // Kunci urut berdasarkan inventory_id untuk mencegah perubahan simultan stok perawatan.
            foreach($alloc as $item) {
                $q=$db->prepare('SELECT id,total_units,maintenance_units FROM inventory WHERE id=? FOR UPDATE');
                $q->execute([(int)$item['inventory_id']]);if(!$q->fetch(PDO::FETCH_ASSOC))throw new InvalidArgumentException('Stok inventaris tidak ditemukan.');
            }
            $q=$db->prepare('INSERT INTO booking_returns(booking_id,return_appointment_id,received_by_staff_id,received_at,notes) VALUES(?,?,?,UTC_TIMESTAMP(),?)');
            $q->execute([$bookingId,$appointment,$staffId,trim($overallNote)?:null]);$returnId=(int)$db->lastInsertId();
            $totalDamage=0; $totalMissing=0;
            foreach($alloc as $item) {
                $allocationId=(int)$item['id'];$broken=$review[$allocationId]['damaged'];$lost=$review[$allocationId]['missing'];$note=$review[$allocationId]['note'];$totalDamage+=$broken;$totalMissing+=$lost;
                $q=$db->prepare('INSERT INTO booking_return_items(booking_return_id,booking_allocation_id,returned_units,damaged_units,missing_units,condition_notes) VALUES(?,?,?,?,?,?)');
                $q->execute([$returnId,$allocationId,(int)$item['allocated_units']-$lost,$broken,$lost,$note!==''?$note:null]);
                $returnItemId=(int)$db->lastInsertId();
                if ($broken+$lost>0){
                    $blocked=$broken+$lost;
                    $q=$db->prepare('UPDATE inventory SET maintenance_units=maintenance_units+? WHERE id=? AND maintenance_units+?<=total_units');
                    $q->execute([$blocked,(int)$item['inventory_id'],$blocked]);
                    if ($q->rowCount()!==1)throw new InvalidArgumentException('Stok perawatan tidak dapat ditambah melebihi stok fisik.');
                    $q=$db->prepare("INSERT INTO maintenance_records(inventory_id,booking_return_item_id,quantity,missing_units,reason,status,opened_by_user_id) VALUES(?,?,?,?,?,'open',?)");
                    $q->execute([(int)$item['inventory_id'],$returnItemId,$blocked,$lost,$note,$staffId]);
                    $q=$db->prepare("INSERT INTO inventory_movements(inventory_id,movement_type,delta_total,delta_maintenance,reference_type,reference_id,actor_user_id,note) VALUES(?,'maintenance_opened',0,?,'booking_return_item',?,?,?)");
                    $q->execute([(int)$item['inventory_id'],$blocked,$returnItemId,$staffId,$note]);
                }
            }
            $q=$db->prepare('UPDATE booking_allocations SET released_at=UTC_TIMESTAMP() WHERE booking_id=? AND released_at IS NULL');
            $q->execute([$bookingId]);if($q->rowCount()!==count($alloc))throw new InvalidArgumentException('Jumlah alokasi tidak cocok; transaksi dibatalkan.');
            $q=$db->prepare("UPDATE bookings SET status='completed',completed_at=UTC_TIMESTAMP() WHERE id=? AND status='ongoing'");
            $q->execute([$bookingId]);if($q->rowCount()!==1)throw new InvalidArgumentException('Booking telah berubah; ulangi pemeriksaan.');
            if($appointment!==null){
                $q=$db->prepare("UPDATE return_appointments SET status='fulfilled' WHERE id=? AND status='scheduled'");$q->execute([$appointment]);
            }else{
                // Bila barang dikembalikan pada jam normal sebelum janji, batalkan janji yang tak dipakai.
                $q=$db->prepare("UPDATE return_appointments SET status='cancelled' WHERE booking_id=? AND status='scheduled'");$q->execute([$bookingId]);
            }
            self::event($db,$bookingId,$staffId,'equipment_returned','ongoing','completed',[
                'all_allocations_inspected'=>true,'return_id'=>$returnId,'damaged_units'=>$totalDamage,'missing_units'=>$totalMissing,
                'late_after_grace'=>$utc>$b['grace_deadline_at'],'late_fee_rupiah'=>0,'late_fee_policy'=>'P2_not_implemented'
            ]);
            $db->commit();return 'completed';
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
