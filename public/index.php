<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
require dirname(__DIR__) . '/app/bootstrap.php';
use App\Controllers\HomeController;
use App\Controllers\CatalogController;
use App\Controllers\ProductController;
use App\Controllers\ArticleController;
use App\Controllers\AuthController;
use App\Controllers\AccountController;
use App\Controllers\InventoryAdminController;
use App\Core\Router;
use App\Core\View;
$router = new Router();
$router->get('beranda', [new HomeController(),'index']);
$router->get('katalog', [new CatalogController(),'index']);
$router->get('produk', [new ProductController(),'show']);
$articles = new ArticleController();
$router->get('artikel', [$articles,'index']);
$router->get('baca-artikel', [$articles,'show']);
$router->get('aturan-sewa', static fn()=>View::render('rules',['title'=>'Aturan sewa','page'=>'rules']));
$auth=new AuthController();
$router->get('login', [$auth,'showLogin']);
$router->post('login',[$auth,'login']);
$router->get('register',[$auth,'showRegister']);
$router->post('register',[$auth,'register']);
$router->post('logout',[$auth,'logout']);
$account=new AccountController();
$router->get('profil',[$account,'profile']);
$router->post('profil-simpan',[$account,'saveProfile']);
$router->post('kata-sandi-simpan',[$account,'changePassword']);
$router->get('staff-dashboard',[new \App\Controllers\OperationsDashboardController(),'staff']);
$router->get('admin-dashboard',[new \App\Controllers\OperationsDashboardController(),'admin']);
$inventoryAdmin = new InventoryAdminController();
$router->get('inventaris',[$inventoryAdmin,'index']);
$router->get('inventaris-produk',[$inventoryAdmin,'productForm']);
$router->post('inventaris-simpan',[$inventoryAdmin,'productSave']);
$router->get('kategori',[$inventoryAdmin,'categories']);
$router->get('kategori-form',[$inventoryAdmin,'categoryForm']);
$router->post('kategori-simpan',[$inventoryAdmin,'categorySave']);
$router->post('kategori-hapus',[$inventoryAdmin,'categoryDelete']);
$checkout = new \App\Controllers\CheckoutController();
$router->get('checkout',[$checkout,'show']);
$router->post('checkout-simpan',[$checkout,'create']);
$router->get('pesanan',[$checkout,'receipt']);
$history = new \App\Controllers\BookingHistoryController();
$router->get('riwayat-sewa', [$history,'history']);
$router->get('cek-booking', [$history,'lookupForm']);
$router->post('verifikasi-booking', [$history,'lookupSubmit']);
$router->get('status-booking', [$history,'status']);
$router->get('kartu-pengambilan', [$history,'pickup']);
$payment = new \App\Controllers\PaymentController();
$router->post('pembayaran-simulasi',[$payment,'simulate']);
$operations = new \App\Controllers\RentalOperationsController();
$router->get('operasional', [$operations,'index']);
$router->get('operasional-detail', [$operations,'detail']);
$router->post('operasional-ambil', [$operations,'pickup']);
$router->post('operasional-janji', [$operations,'appointment']);
$router->post('operasional-kembali', [$operations,'receive']);
$cancel = new \App\Controllers\CancellationController();
$router->get('pembatalan', [$cancel,'form']);
$router->post('pembatalan-kirim', [$cancel,'submit']);
$router->get('pembatalan-saya', [$cancel,'userList']);
$router->get('pembatalan-antrean', [$cancel,'queue']);
$router->get('pembatalan-detail', [$cancel,'detail']);
$router->post('pembatalan-keputusan', [$cancel,'decide']);
$articleAdmin = new \App\Controllers\ArticleManagementController();
$router->get('artikel-kelola',[$articleAdmin,'index']);
$router->get('artikel-form',[$articleAdmin,'form']);
$router->post('artikel-simpan',[$articleAdmin,'save']);
$router->post('artikel-arsip',[$articleAdmin,'archive']);
$router->post('artikel-hapus',[$articleAdmin,'delete']);
$adminAccounts = new \App\Controllers\AccountAdminController();
$router->get('akun-kelola',[$adminAccounts,'index']);
$router->post('akun-staff-buat',[$adminAccounts,'create']);
$router->post('akun-ubah-role',[$adminAccounts,'role']);
$router->post('akun-ubah-status',[$adminAccounts,'toggle']);
$router->get('audit-aktivitas',[$adminAccounts,'audit']);
$maintenance = new \App\Controllers\MaintenanceController();
$router->get('perawatan-kelola',[$maintenance,'index']);
$router->post('perawatan-aksi',[$maintenance,'action']);
$script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$directory = rtrim(str_replace('\\', '/', dirname($script)), '/') . '/';
$path = parse_url($_SERVER['REQUEST_URI'] ?? $script, PHP_URL_PATH);
if (basename($script) !== 'index.php' || ($path !== $directory && $path !== $directory . 'index.php')) {
    http_response_code(404); echo 'Not Found'; exit;
}
// NGGUNUNG_F7B616_EXPIRY_SWEEP — GET katalog/produk/checkout, maks. 50 booking/kunjungan.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && in_array((string)($_GET['r'] ?? 'beranda'), ['katalog', 'produk', 'checkout'], true)) {
    try {
        \App\Models\BookingLifecycle::expireDue(50);
    } catch (\Throwable $e) {
        error_log('F7B616 expiry sweep gagal: '.$e::class.': '.$e->getMessage());
        \App\Core\View::render('error', [
            'title' => 'Stok belum dapat diperiksa',
            'message' => 'Coba kembali saat layanan tersedia.'
        ], 503);
        exit;
    }
}
try { $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', array_key_exists('r',$_GET) ? query('r') : 'beranda'); }
catch (Throwable $e) { error_log('Nggunung request failed: ' . $e::class . ': ' . $e->getMessage()); View::render('error',['title'=>'Halaman belum dapat dibuka','page'=>'error','message'=>'Coba kembali atau muat ulang halaman.'],500); }
