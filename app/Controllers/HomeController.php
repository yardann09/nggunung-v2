<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\View;
use App\Models\Catalog;
use Throwable;
final class HomeController {
    public function index(): void {
        $data = ['title'=>'Sewa Alat Camping, Siap Nanjak.', 'categories'=>[], 'products'=>[], 'dbError'=>false];
        try { $data = array_replace($data, Catalog::read()); }
        catch (Throwable $e) { error_log('Nggunung catalog read failed: ' . $e::class); $data['dbError']=true; }
        View::render('home',$data);
    }
}
