<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Csrf;
use App\Core\View;
use App\Middleware\Guards;
use App\Models\MaintenanceManager;
use App\Services\MaintenanceRules;
use Throwable;
use InvalidArgumentException;
final class MaintenanceController {
 private static function staff():array{return Guards::requireRole('staff','admin');}
 public function index():void {$user=self::staff();try{$rows=MaintenanceManager::listing();$flash=$_SESSION['p5c3_flash']??null;$flashError=$_SESSION['p5c3_error']??null;unset($_SESSION['p5c3_flash'],$_SESSION['p5c3_error']);View::render('maintenance',['title'=>'Perawatan alat','page'=>'p5c3-maintenance','user'=>$user,'rows'=>$rows,'flash'=>$flash,'flashError'=>$flashError],200,'staff');}catch(Throwable $e){error_log('Maintenance listing: '.$e::class);View::render('error',['title'=>'Perawatan','message'=>'Data perawatan belum dapat dimuat.'],503);}}
 public function action():void {$user=self::staff();Csrf::requireValid();if(($_POST['confirm_action']??'')!=='1'){self::fail('Konfirmasi tindakan wajib dicentang.');return;}
  try {$id=MaintenanceRules::id($_POST['id']??null);$note=MaintenanceRules::note($_POST['note']??null);$action=$_POST['action']??null;
   $result=match($action){'resolve'=>MaintenanceManager::resolve($id,(int)$user['id'],$note),'request'=>MaintenanceManager::requestReplacement($id,(int)$user['id'],$note),'received','cancelled'=>MaintenanceManager::closeReplacement($id,(int)$user['id'],$action,$note),default=>throw new InvalidArgumentException('Tindakan tidak dikenal.')};
   $_SESSION['p5c3_flash']=self::resultMessage((string)$result);header('Location: '.url('perawatan-kelola'),true,303);exit;
  }catch(InvalidArgumentException $e){self::fail($e->getMessage());}catch(Throwable $e){error_log('Maintenance action: '.$e::class);self::fail('Tindakan tidak dapat diproses; perubahan dibatalkan.',503);}
 }
 /** Penolakan ditampilkan di atas tabel Perawatan (Staff tetap di halaman yang sama), bukan halaman error terpisah. */
 private static function fail(string $s,int $code=422):void {$_SESSION['p5c3_error']=$s;header('Location: '.url('perawatan-kelola'),true,303);exit;}
 private static function resultMessage(string $r):string {return match($r){
  'resolved'=>'Perawatan selesai. Unit kembali tersedia untuk disewa.',
  'already_resolved'=>'Perawatan ini sudah selesai sebelumnya. Tidak ada perubahan.',
  'requested'=>'Kewajiban penggantian dicatat. Selesaikan perawatan setelah pengganti diterima dan diperiksa.',
  'received'=>'Pengganti dicatat sudah diterima. Periksa kelayakannya, lalu selesaikan perawatan.',
  'cancelled'=>'Penggantian dibatalkan.',
  'already_closed'=>'Penggantian ini sudah ditutup sebelumnya. Tidak ada perubahan.',
  default=>'Tindakan perawatan tersimpan.'};}
}
