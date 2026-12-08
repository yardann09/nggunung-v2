<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use App\Services\Availability;
use App\Services\CatalogDisplay;
use Throwable;
final class Catalog {
    public static function read(?array $dates = null): array {
        $db = Database::connection();
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $db->beginTransaction();
        try {
            $categories = $db->query('SELECT id,name FROM categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();
            $rows = $db->query('SELECT p.id,p.category_id,p.product_type,p.stock_mode,p.name,p.description,p.daily_price,p.status,i.total_units,i.maintenance_units FROM products p LEFT JOIN inventory i ON i.product_id=p.id ORDER BY p.name,p.id')->fetchAll();
            $available = [];
            if ($dates !== null) {
                $parts = $db->query('SELECT pc.package_product_id,pc.component_product_id,pc.units_per_package,p.product_type FROM package_components pc JOIN products p ON p.id=pc.component_product_id')->fetchAll();
                $q = $db->prepare("SELECT i.product_id,a.start_date,a.end_date,a.allocated_units,b.status FROM booking_allocations a JOIN inventory i ON i.id=a.inventory_id JOIN bookings b ON b.id=a.booking_id WHERE a.released_at IS NULL AND a.start_date <= :end AND (a.end_date >= :start OR b.status='ongoing') AND (b.status IN ('confirmed','cancellation_pending','ongoing') OR (b.status='pending' AND b.payment_status='unpaid' AND b.payment_expires_at > UTC_TIMESTAMP()))");
                $q->execute(['end'=>$dates['end'],'start'=>$dates['start']]);
                $available = Availability::calculate($rows,$parts,$q->fetchAll(),$dates);
            }
            $media = [];
            // Optional product media; invalid or missing files fall back to labelled illustrations.
            try {
                $pictures = $db->query('SELECT product_id,image_path,alt_text FROM product_images ORDER BY product_id,is_primary DESC,sort_order ASC,id ASC')->fetchAll();
                foreach ($pictures as $picture) {
                    $url = CatalogDisplay::safeImagePath((string)$picture['image_path']);
                    if ($url !== null) {
                        $media[(int)$picture['product_id']][] = ['path'=>$url, 'alt'=>(string)$picture['alt_text']];
                    }
                }
            } catch (Throwable $ignored) {
                // An older demo DB may not have image rows yet. Never fail stock reads for optional media.
                error_log('Nggunung product images unavailable: ' . $ignored::class);
            }
            // Ringkasan isi paket (dari package_components) untuk kartu paket: isi, jumlah alat, harga satuan total.
            $packageInfo = [];
            $components = $db->query('SELECT pc.package_product_id,pc.component_product_id,pc.units_per_package,p.name,p.daily_price FROM package_components pc JOIN products p ON p.id=pc.component_product_id ORDER BY pc.package_product_id,p.daily_price DESC,p.name,p.id')->fetchAll();
            foreach ($components as $c) {
                $pid = (int)$c['package_product_id'];
                $units = (int)$c['units_per_package'];
                $packageInfo[$pid] ??= ['items'=>[], 'unit_count'=>0, 'separate_price'=>0];
                $packageInfo[$pid]['items'][] = ['id'=>(int)$c['component_product_id'], 'name'=>(string)$c['name'], 'units'=>$units, 'price'=>(int)$c['daily_price']];
                $packageInfo[$pid]['unit_count'] += $units;
                $packageInfo[$pid]['separate_price'] += $units * (int)$c['daily_price'];
            }
            $db->commit();
            $products = array_values(array_filter($rows, static fn(array $r): bool => $r['status']==='active'));
            return ['categories'=>$categories,'products'=>$products,'available'=>$available,'media'=>$media,'packageInfo'=>$packageInfo];
        } catch (Throwable $e) { if ($db->inTransaction()) { $db->rollBack(); } throw $e; }
    }
    /** Only documented components are displayed; no guessed package contents. */
    public static function packageContents(int $packageId): array
    {
        try {
            $q = Database::connection()->prepare(
                'SELECT p.name, pc.units_per_package FROM package_components pc JOIN products p ON p.id = pc.component_product_id WHERE pc.package_product_id = :id ORDER BY p.name, p.id'
            );
            $q->execute(['id' => $packageId]);
            return $q->fetchAll();
        } catch (Throwable $e) {
            error_log('Nggunung package components unavailable: ' . $e::class);
            return [];
        }
    }

}

