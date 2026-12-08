<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use App\Services\BookingRules;
use App\Services\CalendarCapacity;
use App\Services\RentalDates;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/** Semua alokasi dalam satu transaksi; baris inventory dikunci sebelum cek stok. */
final class BookingWriter
{
    public static function create(int $userId, array $intent, array $contact): array
    {
        $intent = BookingRules::intent($intent);
        $contact = BookingRules::contact($contact);
        $db = Database::connection();
        $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $db->beginTransaction();
        try {
            $q = $db->prepare('SELECT id,product_type,stock_mode,status,daily_price FROM products WHERE id=? FOR UPDATE');
            $q->execute([$intent['product_id']]);
            $product = $q->fetch(PDO::FETCH_ASSOC);
            if (!$product || $product['status'] !== 'active') throw new InvalidArgumentException('Perlengkapan tidak aktif. Kembali ke katalog.');

            // Penguncian produk mencegah perubahan status/harga saat checkout berlangsung.
            $parts = [];
            if ($product['product_type'] === 'package' && $product['stock_mode'] === 'components') {
                $q = $db->prepare('SELECT id,component_product_id,units_per_package FROM package_components WHERE package_product_id=? ORDER BY component_product_id');
                $q->execute([$intent['product_id']]);
                $parts = $q->fetchAll(PDO::FETCH_ASSOC);
                if (!$parts) throw new InvalidArgumentException('Paket ini belum memiliki komponen yang tersedia.');
                foreach ($parts as $p) {
                    $q = $db->prepare('SELECT id,product_type,stock_mode,status FROM products WHERE id=? FOR UPDATE');
                    $q->execute([(int)$p['component_product_id']]);
                    $item = $q->fetch(PDO::FETCH_ASSOC);
                    if (!$item || $item['product_type'] !== 'item' || $item['stock_mode'] !== 'direct' || $item['status'] !== 'active') {
                        throw new InvalidArgumentException('Ada komponen paket yang tidak tersedia.');
                    }
                }
            }
            $requirements = [ $intent['product_id'] => ['role'=>'primary','source'=>null,'per'=>1,'units'=>$intent['qty']] ];
            foreach ($parts as $p) {
                $per = (int)$p['units_per_package'];
                if ($per < 1) throw new RuntimeException('Komposisi paket tidak valid.');
                $requirements[(int)$p['component_product_id']] = ['role'=>'component','source'=>(int)$p['id'],'per'=>$per,'units'=>$per * $intent['qty']];
            }
            $productIds = array_keys($requirements);
            sort($productIds, SORT_NUMERIC);
            $marks = implode(',', array_fill(0, count($productIds), '?'));
            $q = $db->prepare("SELECT id,product_id,total_units,maintenance_units FROM inventory WHERE product_id IN ($marks) ORDER BY id FOR UPDATE");
            $q->execute($productIds);
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            $inventory = [];
            foreach ($rows as $r) $inventory[(int)$r['product_id']] = $r;
            if (count($inventory) !== count($requirements)) throw new InvalidArgumentException('Data inventaris tidak lengkap. Hubungi petugas.');

            $invIds = array_map(static fn($v)=>(int)$v['id'], $rows);
            $in = implode(',', array_fill(0, count($invIds), '?'));
            $q = $db->prepare("SELECT a.inventory_id,a.start_date,a.end_date,a.allocated_units,b.status
                FROM booking_allocations a JOIN bookings b ON b.id=a.booking_id
                WHERE a.inventory_id IN ($in) AND a.released_at IS NULL AND a.start_date <= ?
                AND (a.end_date >= ? OR b.status='ongoing')
                AND (b.status IN ('confirmed','cancellation_pending','ongoing')
                   OR (b.status='pending' AND b.payment_status='unpaid' AND b.payment_expires_at>UTC_TIMESTAMP()))");
            $q->execute([...$invIds, $intent['end'], $intent['start']]);
            $allocations = [];
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $a) $allocations[(int)$a['inventory_id']][] = $a;
            foreach ($requirements as $productId=>$need) {
                $inv = $inventory[$productId];
                $available = CalendarCapacity::available((int)$inv['total_units'], (int)$inv['maintenance_units'],
                    $intent['start'], $intent['end'], $allocations[(int)$inv['id']] ?? []);
                if ($available < $need['units']) throw new InvalidArgumentException('Stok berubah atau tidak cukup untuk tanggal tersebut. Pilih tanggal atau jumlah lain.');
            }
            $price = (int)$product['daily_price'];
            $amount = BookingRules::amount($price, $intent['qty'], $intent['days']);
            [$due, $grace] = BookingRules::dueUtc($intent['end']);

            $localDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
            $q = $db->prepare('INSERT IGNORE INTO booking_code_sequences (booking_date,last_number) VALUES (?,0)');
            $q->execute([$localDate]);
            $q = $db->prepare('SELECT last_number FROM booking_code_sequences WHERE booking_date=? FOR UPDATE');
            $q->execute([$localDate]);
            $seq = $q->fetchColumn();
            if ($seq === false || (int)$seq >= 9999) throw new RuntimeException('Kapasitas kode booking hari ini penuh. Hubungi petugas.');
            $number = (int)$seq + 1;
            $q = $db->prepare('UPDATE booking_code_sequences SET last_number=? WHERE booking_date=?');
            $q->execute([$number,$localDate]);
            $code = 'NGG-'.str_replace('-','',$localDate).'-'.str_pad((string)$number,4,'0',STR_PAD_LEFT);

            $q = $db->prepare("INSERT INTO bookings
                (booking_code,user_id,product_id,quantity,start_date,end_date,duration_days,daily_price_snapshot,total_price,status,payment_status,payment_expires_at,return_due_at,grace_deadline_at)
                VALUES (:code,:user,:product,:qty,:start,:end,:days,:price,:amount,'pending','unpaid',DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE),:due,:grace)");
            $q->execute(['code'=>$code,'user'=>$userId,'product'=>$intent['product_id'],'qty'=>$intent['qty'],
                'start'=>$intent['start'],'end'=>$intent['end'],'days'=>$intent['days'],'price'=>$price,
                'amount'=>$amount,'due'=>$due,'grace'=>$grace]);
            $bookingId = (int)$db->lastInsertId();

            $q = $db->prepare('INSERT INTO booking_contacts (booking_id,contact_name,email,phone) VALUES (?,?,?,?)');
            $q->execute([$bookingId,$contact['contact_name'],$contact['email'],$contact['phone']]);
            $q = $db->prepare('INSERT INTO booking_allocations (booking_id,inventory_id,allocation_role,source_component_id,units_per_booking_unit,allocated_units,start_date,end_date) VALUES (?,?,?,?,?,?,?,?)');
            foreach ($requirements as $productId=>$need) {
                $q->execute([$bookingId, (int)$inventory[$productId]['id'], $need['role'], $need['source'], $need['per'], $need['units'], $intent['start'], $intent['end']]);
            }
            $q = $db->prepare("INSERT INTO booking_events (booking_id,actor_user_id,event_type,from_status,to_status,payload) VALUES (?,?,'booking_created',NULL,'pending',?)");
            $q->execute([$bookingId,$userId,json_encode(['qty'=>$intent['qty'],'days'=>$intent['days'],'payment'=>'simulation_pending'],JSON_THROW_ON_ERROR)]);
            $db->commit();
            return ['id'=>$bookingId, 'code'=>$code];
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function ownedBooking(int $id, int $userId): ?array
    {
        $q = Database::connection()->prepare('SELECT b.*,p.name product_name,c.contact_name,c.email contact_email,c.phone contact_phone FROM bookings b JOIN products p ON p.id=b.product_id JOIN booking_contacts c ON c.booking_id=b.id WHERE b.id=? AND b.user_id=? LIMIT 1');
        $q->execute([$id,$userId]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
