<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use App\Services\InventoryInput as In;
use InvalidArgumentException;
use PDO;
use PDOException;
use Throwable;

/** Perubahan stok dalam transaksi; tidak memodifikasi maintenance_units langsung. */
final class InventoryManager
{
    public static function categories(): array {
        return Database::connection()->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS products_count FROM categories c ORDER BY c.is_active DESC,c.sort_order,c.name')->fetchAll();
    }
    public static function category(?int $id): ?array {
        if ($id===null) return null;
        $q=Database::connection()->prepare('SELECT * FROM categories WHERE id=?');$q->execute([$id]);return $q->fetch() ?: null;
    }
    /**
     * Hapus permanen kategori yang tidak dipakai produk mana pun (termasuk produk arsip).
     * FK products.category_id memakai ON DELETE RESTRICT, jadi database juga menolak bila masih dipakai.
     */
    public static function deleteCategory(int $id, int $actorId): string {
        $db=Database::connection();$db->beginTransaction();
        try {
            $q=$db->prepare('SELECT id,name FROM categories WHERE id=? FOR UPDATE');$q->execute([$id]);$cat=$q->fetch();
            if (!$cat) throw new InvalidArgumentException('Kategori tidak ditemukan atau sudah dihapus.');
            $q=$db->prepare('SELECT COUNT(*) FROM products WHERE category_id=?');$q->execute([$id]);$used=(int)$q->fetchColumn();
            if ($used>0) throw new InvalidArgumentException('Kategori masih dipakai '.$used.' produk (termasuk produk arsip). Pindahkan produk ke kategori lain atau nonaktifkan kategori ini.');
            $q=$db->prepare('DELETE FROM categories WHERE id=?');$q->execute([$id]);
            StaffAudit::record($db,$actorId,'category_deleted','category',$id,['nama'=>$cat['name']]);
            $db->commit();return (string)$cat['name'];
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e->getCode()==='23000') throw new InvalidArgumentException('Kategori masih dipakai produk sehingga tidak dapat dihapus.',0,$e);
            throw $e;
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    }
    public static function products(): array {
        return Database::connection()->query('SELECT p.*,c.name category_name,i.total_units,i.maintenance_units, (SELECT COUNT(*) FROM package_components pc WHERE pc.package_product_id=p.id) AS component_count FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN inventory i ON i.product_id=p.id ORDER BY p.updated_at DESC,p.id DESC')->fetchAll();
    }
    public static function product(?int $id): ?array {
        if ($id===null) return null;
        $q=Database::connection()->prepare('SELECT p.*,i.total_units,i.maintenance_units FROM products p LEFT JOIN inventory i ON i.product_id=p.id WHERE p.id=?');$q->execute([$id]);return $q->fetch() ?: null;
    }
    public static function itemOptions(): array {
        return Database::connection()->query("SELECT id,name,status FROM products WHERE product_type='item' AND stock_mode='direct' AND status<>'archived' ORDER BY name,id")->fetchAll();
    }
    public static function components(int $packageId): array {
        $q=Database::connection()->prepare('SELECT pc.component_product_id,pc.units_per_package,p.name FROM package_components pc JOIN products p ON p.id=pc.component_product_id WHERE pc.package_product_id=? ORDER BY pc.id');$q->execute([$packageId]);return $q->fetchAll();
    }
    public static function saveCategory(?int $id, array $payload, ?int $actorId = null): int {
        $name=In::text($payload['name']??null,100);
        if ((function_exists('mb_strlen')?mb_strlen($name):strlen($name))<2) throw new InvalidArgumentException('Nama kategori minimal 2 karakter.');
        $description=In::text($payload['description']??'',10000,false);
        $active=($payload['is_active']??'0')==='1'?1:0;
        $slug=In::slug($name);
        $db=Database::connection();$db->beginTransaction();
        try {
            if ($id===null) {
                $q=$db->prepare('INSERT INTO categories (name,slug,description,is_active) VALUES (?,?,?,?)');
                $q->execute([$name,$slug,$description===''?null:$description,$active]);$id=(int)$db->lastInsertId();
                if ($actorId!==null) StaffAudit::record($db,$actorId,'category_created','category',$id,['nama'=>$name]);
            } else {
                $q=$db->prepare('SELECT id,is_active FROM categories WHERE id=? FOR UPDATE');$q->execute([$id]);$current=$q->fetch();
                if (!$current) throw new InvalidArgumentException('Kategori tidak ditemukan.');
                if (!$active) {
                    $q=$db->prepare("SELECT COUNT(*) FROM products WHERE category_id=? AND status='active'");$q->execute([$id]);
                    if ((int)$q->fetchColumn()>0) throw new InvalidArgumentException('Tidak bisa menonaktifkan kategori yang memiliki produk aktif.');
                }
                // Slug kategori tetap stabil bila nama berubah, agar tautan lama tidak terputus.
                $q=$db->prepare('UPDATE categories SET name=?,description=?,is_active=? WHERE id=?');$q->execute([$name,$description===''?null:$description,$active,$id]);
                if ($actorId!==null) StaffAudit::record($db,$actorId,'category_updated','category',$id,['nama'=>$name,'aktif'=>(bool)$active]);
            }
            $db->commit();return $id;
        } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); self::translateDb($e);throw $e; }
    }
    private static function translateDb(Throwable $e): void {
        if ($e instanceof PDOException && ($e->errorInfo[0]??'')==='23000') throw new InvalidArgumentException('Nama/slug sudah terdaftar atau data masih dipakai.');
    }
    public static function saveProduct(?int $id, array $payload, int $actorId): int {
        $name=In::text($payload['name']??null,150);
        if ((function_exists('mb_strlen')?mb_strlen($name):strlen($name))<2) throw new InvalidArgumentException('Nama perlengkapan minimal 2 karakter.');
        $type=$payload['product_type']??null;$mode=$payload['stock_mode']??null;$status=$payload['status']??null;
        if (!in_array($type,['item','package'],true) || !in_array($mode,['direct','components'],true) || !in_array($status,['draft','active','archived'],true)) throw new InvalidArgumentException('Jenis, model stok atau status tidak valid.');
        if ($type==='item' && $mode!=='direct') throw new InvalidArgumentException('Alat satuan wajib menggunakan stok langsung.');
        if ($type==='item' && $status==='archived' && $id===null) throw new InvalidArgumentException('Gunakan draft untuk perlengkapan baru.');
        $price=In::unsigned($payload['daily_price']??null,1000000000000,'Tarif harian');
        $total=In::unsigned($payload['total_units']??null,65535,'Stok total');
        $description=In::text($payload['description']??'',20000,false);
        $category = ($payload['category_id']??'')==='' ? null : In::id($payload['category_id']);
        if (($payload['category_id']??'')!=='' && $category===null) throw new InvalidArgumentException('Kategori tidak valid.');
        $parts=$mode==='components'?In::components($payload['component_id']??[],$payload['component_qty']??[]):[];
        if ($mode==='components' && $status==='active' && !$parts) throw new InvalidArgumentException('Paket komponen aktif harus berisi minimal satu alat.');
        if ($mode==='components' && !$parts && $total>0) throw new InvalidArgumentException('Isi komponen paket sebelum mengatur kapasitas lebih dari nol.');
        $stockNote=In::text($payload['stock_note']??'',500,false);
        $db=Database::connection();$db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');$db->beginTransaction();
        try {
            if ($category!==null) {
                $q=$db->prepare('SELECT id,is_active FROM categories WHERE id=? FOR UPDATE');$q->execute([$category]);$cat=$q->fetch();
                if (!$cat || ($status==='active' && (int)$cat['is_active']!==1)) throw new InvalidArgumentException('Kategori tidak tersedia untuk produk aktif.');
            }
            $old=null;$oldTotal=0;
            if ($id!==null) {
                $q=$db->prepare('SELECT * FROM products WHERE id=? FOR UPDATE');$q->execute([$id]);$old=$q->fetch();
                if (!$old) throw new InvalidArgumentException('Produk tidak ditemukan.');
                if ($old['product_type']!==$type || $old['stock_mode']!==$mode) throw new InvalidArgumentException('Jenis produk dan model stok tidak bisa diubah setelah dibuat. Buat produk baru untuk jenis berbeda.');
                $q=$db->prepare('SELECT * FROM inventory WHERE product_id=? FOR UPDATE');$q->execute([$id]);$inventory=$q->fetch();
                if (!$inventory) throw new InvalidArgumentException('Inventaris produk belum tersedia; jangan perbarui sebelum diperiksa.');
                $oldTotal=(int)$inventory['total_units'];
                if ($total<(int)$inventory['maintenance_units']) throw new InvalidArgumentException('Stok total tidak boleh lebih kecil dari stok dalam perawatan.');
                if ($total<$oldTotal && self::hasHeldAllocation($db,$id)) throw new InvalidArgumentException('Pengurangan stok ditahan karena masih ada alokasi yang belum dilepas. Selesaikan booking terlebih dahulu.');
                if ($status==='archived' && $old['status']!=='archived' && self::hasActiveBooking($db,$id)) throw new InvalidArgumentException('Produk dengan booking aktif tidak dapat diarsipkan.');
                if ($type==='item' && $old['status']==='active' && $status!=='active' && self::usedByActivePackage($db,$id)) throw new InvalidArgumentException('Alat ini masih menjadi komponen paket aktif. Nonaktifkan paketnya sebelum mengarsipkan alat.');
                if ($mode==='components') {
                    $q=$db->prepare('SELECT component_product_id,units_per_package FROM package_components WHERE package_product_id=? ORDER BY component_product_id');$q->execute([$id]);
                    $previous=[];foreach ($q->fetchAll() as $v) $previous[(int)$v['component_product_id']]=(int)$v['units_per_package'];
                    ksort($previous);$compare=$parts;ksort($compare);
                    if ($previous!==$compare && self::hasActiveBooking($db,$id)) throw new InvalidArgumentException('Komposisi paket tidak boleh diubah saat ada booking aktif.');
                }
                $q=$db->prepare('UPDATE products SET category_id=?,name=?,description=?,daily_price=?,status=? WHERE id=?');
                $q->execute([$category,$name,$description===''?null:$description,$price,$status,$id]);
            } else {
                $q=$db->prepare('INSERT INTO products (category_id,product_type,stock_mode,name,slug,description,daily_price,status) VALUES (?,?,?,?,?,?,?,?)');
                $q->execute([$category,$type,$mode,$name,In::slug($name),$description===''?null:$description,$price,$status]);
                $id=(int)$db->lastInsertId();
                $q=$db->prepare('INSERT INTO inventory (product_id,total_units,maintenance_units) VALUES (?,0,0)');$q->execute([$id]);
                // Row created before locking to ensure all products have inventory.
                $oldTotal=0;
            }
            if ($mode==='components') {
                // Lock all referenced item products before validating and updating composition.
                $ids=array_keys($parts);sort($ids);
                foreach ($ids as $itemId) {
                    if ($itemId===$id) throw new InvalidArgumentException('Paket tidak bisa berisi dirinya sendiri.');
                    $q=$db->prepare('SELECT product_type,stock_mode,status FROM products WHERE id=? FOR UPDATE');$q->execute([$itemId]);$item=$q->fetch();
                    if (!$item || $item['product_type']!=='item' || $item['stock_mode']!=='direct' || $item['status']==='archived' || ($status==='active' && $item['status']!=='active')) throw new InvalidArgumentException('Komponen paket harus alat satuan yang tersedia, dan aktif jika paket aktif.');
                }
                // Hindari DELETE/INSERT untuk komposisi yang tak berubah: alokasi historis
                // bisa mengacu kepada ID package_components lama.
                if ($old===null || $previous!==$compare) {
                    if ($old!==null) {
                        $q=$db->prepare('SELECT COUNT(*) FROM booking_allocations a JOIN package_components pc ON pc.id=a.source_component_id WHERE pc.package_product_id=?');
                        $q->execute([$id]);
                        if ((int)$q->fetchColumn()>0) throw new InvalidArgumentException('Komposisi paket sudah digunakan pada riwayat alokasi. Komposisi lama dipertahankan; buat paket baru untuk susunan berbeda.');
                    }
                    $q=$db->prepare('DELETE FROM package_components WHERE package_product_id=?');$q->execute([$id]);
                    $q=$db->prepare('INSERT INTO package_components (package_product_id,component_product_id,units_per_package) VALUES (?,?,?)');
                    foreach ($parts as $itemId=>$qty) $q->execute([$id,$itemId,$qty]);
                }
            }
            if ($total!==$oldTotal) {
                if ($stockNote==='') throw new InvalidArgumentException('Alasan perubahan stok wajib dicatat.');
                $delta=$total-$oldTotal;
                $q=$db->prepare('UPDATE inventory SET total_units=? WHERE product_id=?');$q->execute([$total,$id]);
                $q=$db->prepare('INSERT INTO inventory_movements (inventory_id,movement_type,delta_total,delta_maintenance,actor_user_id,note) SELECT id,?, ?,0,?,? FROM inventory WHERE product_id=?');
                $q->execute([$delta>0?'stock_added':'stock_removed',$delta,$actorId,$stockNote,$id]);
            }
            StaffAudit::record($db,$actorId,$old===null?'product_created':'product_updated','product',$id,array_filter([
                'nama'=>$name,'tarif_harian'=>$price,'stok_total'=>$total,'status'=>$status,
                'tarif_lama'=>$old!==null && (int)$old['daily_price']!==$price ? (int)$old['daily_price'] : null,
            ],static fn($v)=>$v!==null));
            $db->commit();return $id;
        } catch(Throwable $e) { if ($db->inTransaction()) $db->rollBack();self::translateDb($e);throw $e; }
    }
    private static function hasHeldAllocation(PDO $db,int $productId): bool {
        $q=$db->prepare('SELECT COUNT(*) FROM booking_allocations a JOIN inventory i ON i.id=a.inventory_id WHERE i.product_id=? AND a.released_at IS NULL');$q->execute([$productId]);return (int)$q->fetchColumn()>0;
    }
    private static function usedByActivePackage(PDO $db,int $itemId): bool {
        $q=$db->prepare("SELECT COUNT(*) FROM package_components pc JOIN products p ON p.id=pc.package_product_id WHERE pc.component_product_id=? AND p.status='active'");
        $q->execute([$itemId]);return (int)$q->fetchColumn()>0;
    }
    private static function hasActiveBooking(PDO $db,int $productId): bool {
        $q=$db->prepare("SELECT COUNT(*) FROM bookings WHERE product_id=? AND (status IN ('confirmed','cancellation_pending','ongoing') OR (status='pending' AND payment_expires_at > UTC_TIMESTAMP()))");$q->execute([$productId]);return (int)$q->fetchColumn()>0;
    }
}
