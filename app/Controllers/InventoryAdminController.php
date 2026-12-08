<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Csrf;
use App\Core\View;
use App\Middleware\Guards;
use App\Models\InventoryManager as Inventory;
use App\Services\InventoryInput as In;
use InvalidArgumentException;
use PDOException;
use Throwable;

/** Role guard at every endpoint, including POST; no unverified user IDs. */
final class InventoryAdminController
{
    private static function staff(): array { return Guards::requireRole('staff','admin'); }
    private static function idFromGet(): ?int { return In::id($_GET['id']??null); }
    private static function idFromPost(): ?int { return In::id($_POST['id']??null); }
    private static function redirect(string $route,array $params=[]): never { header('Location: '.url($route,$params),true,303);exit; }
    private static function failed(Throwable $e, string $message, string $route): void {
        error_log('Nggunung inventory failed: '.$e::class.' '.$e->getMessage());
        View::render('error',['title'=>'Pengelolaan inventaris terkendala','message'=>$message.' Coba lagi setelah koneksi diperiksa.','page'=>'error'],503);
    }
    public function index(): void {
        $user=self::staff();
        try {$products=Inventory::products();}catch(Throwable $e) {self::failed($e,'Daftar produk belum dapat dimuat.','inventaris');return;}
        View::render('inventory-list',['title'=>'Kelola alat dan paket','page'=>'inventory','user'=>$user,'products'=>$products],200,'staff');
    }
    public function categories(): void {
        $user=self::staff();
        try {$categories=Inventory::categories();}catch(Throwable $e) {self::failed($e,'Kategori belum dapat dimuat.','kategori');return;}
        View::render('categories',['title'=>'Kelola kategori','page'=>'categories','user'=>$user,'categories'=>$categories],200,'staff');
    }
    public function categoryForm(): void {
        $user=self::staff();$id=self::idFromGet();
        if (query('id')!=='' && $id===null) {self::notFound();return;}
        try {$category=Inventory::category($id);}catch(Throwable $e) {self::failed($e,'Kategori belum dapat dimuat.','kategori');return;}
        if ($id!==null && !$category) {self::notFound();return;}
        View::render('category-form',['title'=>$id?'Ubah kategori':'Tambah kategori','page'=>'categories','user'=>$user,'category'=>$category,'errors'=>[]],200,'staff');
    }
    public function categorySave(): void {
        $actor=self::staff();Csrf::requireValid();$id=self::idFromPost();
        if (isset($_POST['id']) && $_POST['id']!=='' && $id===null) {self::notFound();return;}
        $data=['id'=>$id,'name'=>is_string($_POST['name']??null)?$_POST['name']:'','description'=>is_string($_POST['description']??null)?$_POST['description']:'','is_active'=>$_POST['is_active']??'0'];
        try {Inventory::saveCategory($id,$data,(int)$actor['id']);$_SESSION['inventory_flash']='Kategori berhasil disimpan.';self::redirect('kategori');}
        catch(InvalidArgumentException $e) {View::render('category-form',['title'=>'Periksa kategori','page'=>'categories','user'=>self::staff(),'category'=>$data,'errors'=>[$e->getMessage()]],422,'staff');}
        catch(Throwable $e) {self::failed($e,'Kategori gagal disimpan.','kategori');}
    }
    public function categoryDelete(): void {
        $actor=Guards::requireRole('admin');Csrf::requireValid();$id=self::idFromPost();
        if (($_POST['confirm_delete']??null)!=='1') {$_SESSION['inventory_error']='Centang konfirmasi hapus terlebih dahulu.';self::redirect('kategori');}
        if ($id===null) {self::notFound();return;}
        try {$name=Inventory::deleteCategory($id,(int)$actor['id']);$_SESSION['inventory_flash']='Kategori "'.$name.'" dihapus permanen. Jejaknya tetap tercatat di audit aktivitas.';self::redirect('kategori');}
        catch(InvalidArgumentException $e) {$_SESSION['inventory_error']=$e->getMessage();self::redirect('kategori');}
        catch(Throwable $e) {self::failed($e,'Kategori belum berhasil dihapus. Data tidak diubah.','kategori');}
    }
    public function productForm(): void {
        $user=self::staff();$id=self::idFromGet();
        if (query('id')!=='' && $id===null) {self::notFound();return;}
        try {
            $product=Inventory::product($id);
            if ($id!==null && !$product) {self::notFound();return;}
            $cats=Inventory::categories();$items=Inventory::itemOptions();$parts=$id!==null?Inventory::components($id):[];
        }catch(Throwable $e) {self::failed($e,'Form produk belum dapat dimuat.','inventaris');return;}
        View::render('inventory-form',['title'=>$id?'Ubah perlengkapan':'Tambah perlengkapan','page'=>'inventory','user'=>$user,'product'=>$product,'categories'=>$cats,'items'=>$items,'parts'=>$parts,'errors'=>[]],200,'staff');
    }
    public function productSave(): void {
        $user=self::staff();Csrf::requireValid();$id=self::idFromPost();
        if (isset($_POST['id']) && $_POST['id']!=='' && $id===null) {self::notFound();return;}
        try {Inventory::saveProduct($id,$_POST,(int)$user['id']);$_SESSION['inventory_flash']='Produk dan data stok berhasil disimpan.';self::redirect('inventaris');}
        catch(InvalidArgumentException $e) {
            try {
                $prior=$id!==null?Inventory::product($id):null;
                $cats=Inventory::categories();$items=Inventory::itemOptions();
                $parts=[];
                if (is_array($_POST['component_id']??null)) foreach($_POST['component_id'] as $index=>$compId) {
                    $parts[]=['component_product_id'=>is_scalar($compId)?(string)$compId:'','units_per_package'=>is_scalar($_POST['component_qty'][$index]??null)?(string)$_POST['component_qty'][$index]:'1'];
                }
            } catch(Throwable $dbE) {self::failed($dbE,'Form produk gagal dimuat.','inventaris');return;}
            $product=$_POST + ['id'=>$id];
            if ($prior) {$product['id']=$id;$product['maintenance_units']=$prior['maintenance_units'];}
            View::render('inventory-form',['title'=>'Periksa data perlengkapan','page'=>'inventory','user'=>$user,'product'=>$product,'categories'=>$cats,'items'=>$items,'parts'=>$parts,'errors'=>[$e->getMessage()]],422,'staff');
        }
        catch(Throwable $e) {self::failed($e,'Produk tidak berhasil disimpan.','inventaris');}
    }
    private static function notFound(): void {View::render('error',['title'=>'Data tidak ditemukan','message'=>'Kembali ke daftar dan pilih data yang tersedia.','page'=>'error'],404);}
}
