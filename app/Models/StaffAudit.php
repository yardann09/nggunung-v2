<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use App\Services\BookingDisplay;
use PDO;

/**
 * Catatan tindakan Staff/Admin.
 * Sumber: staff_audit_logs (akun, perawatan, konten, katalog), booking_events yang
 * dilakukan petugas (pengambilan, pengembalian, keputusan pembatalan), dan
 * inventory_movements yang dilakukan petugas (perubahan stok, unit masuk perawatan).
 */
final class StaffAudit
{
    public const ACTIONS = [
        'staff_created','admin_created','account_role_changed','account_disabled','account_enabled',
        'maintenance_started','maintenance_resolved','replacement_requested','replacement_received','replacement_cancelled',
        'article_created','article_updated','article_archived','article_deleted','category_created','category_updated','category_deleted',
        'product_created','product_updated',
    ];
    public const SOURCES = ['' => 'Semua tindakan', 'ops' => 'Operasional booking', 'stock' => 'Stok & perawatan', 'admin' => 'Akun, katalog & artikel'];

    public static function record(PDO $db,int $actor,string $action,string $type,int $target,array $data=[]): void
    {
        if(!in_array($action,self::ACTIONS,true))throw new \InvalidArgumentException('Jenis tindakan audit tidak valid.');
        $stmt=$db->prepare('INSERT INTO staff_audit_logs(actor_user_id,action,target_type,target_id,details) VALUES(?,?,?,?,?)');
        $stmt->execute([$actor,$action,$type,$target,json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
    }

    /** @return list<array<string,mixed>> */
    public static function recent(string $query='', string $source='', int $actorId=0): array
    {
        $db=Database::connection();$query=trim($query);
        if (!array_key_exists($source, self::SOURCES)) { $source=''; }
        $c='COLLATE utf8mb4_unicode_ci';
        $sql="SELECT * FROM (
          SELECT l.created_at, l.actor_user_id, u.name AS actor_name, u.role AS actor_role,
                 CONVERT(l.action USING utf8mb4) $c AS action, CONVERT(l.target_type USING utf8mb4) $c AS target_type,
                 CONVERT(CONCAT('#', l.target_id) USING utf8mb4) $c AS target_label,
                 CONVERT(l.details USING utf8mb4) $c AS details, 'admin' AS source
          FROM staff_audit_logs l JOIN users u ON u.id=l.actor_user_id
          UNION ALL
          SELECT e.created_at, e.actor_user_id, u.name, u.role,
                 CONVERT(e.event_type USING utf8mb4) $c, 'booking',
                 CONVERT(b.booking_code USING utf8mb4) $c,
                 CONVERT(COALESCE(JSON_OBJECT('dari', e.from_status, 'ke', e.to_status), '{}') USING utf8mb4) $c, 'ops'
          FROM booking_events e JOIN users u ON u.id=e.actor_user_id JOIN bookings b ON b.id=e.booking_id
          WHERE u.role IN ('staff','admin')
          UNION ALL
          SELECT m.created_at, m.actor_user_id, u.name, u.role,
                 CONVERT(m.movement_type USING utf8mb4) $c, 'inventory',
                 CONVERT(p.name USING utf8mb4) $c,
                 CONVERT(JSON_OBJECT('perubahan_total', m.delta_total, 'perubahan_perawatan', m.delta_maintenance, 'catatan', m.note) USING utf8mb4) $c, 'stock'
          FROM inventory_movements m JOIN users u ON u.id=m.actor_user_id JOIN inventory i ON i.id=m.inventory_id JOIN products p ON p.id=i.product_id
          WHERE u.role IN ('staff','admin') AND m.movement_type <> 'maintenance_resolved'
        ) x WHERE 1=1";
        $params=[];
        if ($source !== '') {
            // Perawatan dicatat di staff_audit_logs; ikut ditampilkan pada filter stok.
            if ($source === 'stock') { $sql .= " AND (x.source='stock' OR x.action LIKE 'maintenance%' OR x.action LIKE 'replacement%')"; }
            elseif ($source === 'admin') { $sql .= " AND x.source='admin' AND x.action NOT LIKE 'maintenance%' AND x.action NOT LIKE 'replacement%'"; }
            else { $sql .= ' AND x.source=?'; $params[]=$source; }
        }
        if ($actorId > 0) { $sql .= ' AND x.actor_user_id=?'; $params[]=$actorId; }
        if($query!==''){
            $like='%'.$query.'%';
            $matches=array_keys(array_filter(self::LABELS, static fn(string $l): bool => stripos($l, $query) !== false));
            $sql.=' AND (x.action LIKE ? OR x.actor_name LIKE ? OR x.target_label LIKE ?';
            array_push($params,$like,$like,$like);
            if ($matches) { $sql .= ' OR x.action IN ('.implode(',',array_fill(0,count($matches),'?')).')'; array_push($params, ...$matches); }
            $sql.=')';
        }
        $sql.=' ORDER BY x.created_at DESC LIMIT 200';
        $q=$db->prepare($sql);$q->execute($params);return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array{id:int,name:string,role:string}> */
    public static function officers(): array
    {
        return Database::connection()->query("SELECT id,name,role FROM users WHERE role IN ('staff','admin') ORDER BY role DESC,name")->fetchAll(PDO::FETCH_ASSOC);
    }

    private const LABELS = [
        'staff_created' => 'Membuat akun Staff', 'admin_created' => 'Membuat akun Admin',
        'account_role_changed' => 'Mengubah peran akun', 'account_disabled' => 'Menonaktifkan akun', 'account_enabled' => 'Mengaktifkan akun',
        'maintenance_started' => 'Memulai perawatan', 'maintenance_resolved' => 'Menyelesaikan perawatan',
        'replacement_requested' => 'Menetapkan kewajiban penggantian', 'replacement_received' => 'Menerima barang pengganti', 'replacement_cancelled' => 'Membatalkan kewajiban penggantian',
        'article_created' => 'Membuat artikel', 'article_updated' => 'Mengubah artikel', 'article_archived' => 'Mengarsipkan artikel', 'article_deleted' => 'Menghapus artikel permanen',
        'category_created' => 'Membuat kategori', 'category_updated' => 'Mengubah kategori', 'category_deleted' => 'Menghapus kategori',
        'product_created' => 'Menambah perlengkapan', 'product_updated' => 'Mengubah perlengkapan',
        'equipment_picked_up' => 'Mencatat pengambilan alat', 'equipment_returned' => 'Menerima pengembalian alat',
        'special_return_appointment' => 'Mencatat janji pengembalian', 'cancellation_approved' => 'Menyetujui pembatalan',
        'cancellation_rejected' => 'Menolak pembatalan', 'payment_simulated' => 'Konfirmasi pembayaran simulasi',
        'stock_added' => 'Menambah stok', 'stock_removed' => 'Mengurangi stok', 'maintenance_opened' => 'Unit masuk perawatan',
        'adjustment' => 'Penyesuaian stok',
    ];

    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? BookingDisplay::event($action);
    }

    public static function target(string $type, string $label, ?string $details = null): string
    {
        if (str_starts_with($label, '#')) {
            $d = json_decode((string)$details, true);
            $name = is_array($d) ? ($d['nama'] ?? $d['judul'] ?? $d['email'] ?? null) : null;
            if (is_string($name) && $name !== '') { $label = $name; }
        }
        return match($type) {
            'booking' => 'Booking ' . $label, 'inventory' => $label, 'user' => 'Akun ' . $label,
            'maintenance_record' => 'Perawatan ' . $label, 'replacement_case' => 'Penggantian ' . $label,
            'article' => 'Artikel ' . $label, 'category' => 'Kategori ' . $label, 'product' => 'Produk ' . $label,
            default => trim($type . ' ' . $label),
        };
    }

    /** Rincian JSON menjadi pasangan kunci: nilai yang ringkas. */
    public static function details(?string $json): string
    {
        $data = json_decode((string)$json, true);
        if (!is_array($data) || !$data) { return '—'; }
        $parts = [];
        foreach ($data as $k => $v) {
            if ($v === null || $v === '' || $v === []) { continue; }
            if (is_bool($v)) { $v = $v ? 'ya' : 'tidak'; }
            if (is_array($v)) { $v = json_encode($v, JSON_UNESCAPED_UNICODE); }
            if (in_array($k, ['dari','ke','from','to','status'], true)) {
                $v = (string)$v;
                $v = match (true) {
                    in_array($v, ['active','draft','archived'], true) => BookingDisplay::productStatus($v),
                    $v === 'published' => 'Terbit',
                    in_array($v, ['received','requested','cancelled'], true) && $k === 'status' => ['received'=>'Diterima','requested'=>'Diminta','cancelled'=>'Dibatalkan'][$v],
                    BookingDisplay::status($v) !== 'Status tidak tersedia' => BookingDisplay::status($v),
                    default => $v,
                };
            }
            if (in_array($k, ['role','from_role','to_role'], true) || ($k === 'from' || $k === 'to') && in_array($v, ['user','staff','admin'], true)) {
                $v = ['user'=>'User','staff'=>'Staff','admin'=>'Admin'][(string)$v] ?? $v;
            }
            if (str_starts_with((string)$k, 'tarif') && is_numeric($v)) { $v = rupiah((int)$v); }
            $parts[] = str_replace('_', ' ', (string)$k) . ': ' . mb_substr((string)$v, 0, 120);
        }
        return $parts ? implode(' · ', $parts) : '—';
    }
}
