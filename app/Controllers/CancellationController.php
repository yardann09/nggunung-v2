<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Csrf;
use App\Core\View;
use App\Middleware\Guards;
use App\Models\CancellationWorkflow as Workflow;
use InvalidArgumentException;
use Throwable;

/** Pembatalan User dan keputusan Staff/Admin. POST+CSRF untuk setiap mutasi. */
final class CancellationController
{
    private static function id(string $method = 'GET'): int
    {
        $raw = ($method === 'POST' ? $_POST : $_GET)['id'] ?? null;
        if (!is_scalar($raw) || !preg_match('/^[1-9][0-9]{0,17}$/D',(string)$raw))return 0;
        return (int)$raw > 0 ? (int)$raw : 0;
    }
    private static function error(string $message,int $status=422): void
    {
        View::render('error',['title'=>'Pembatalan tidak dapat diproses','message'=>$message,'page'=>'error'],$status);
    }
    private static function flash(string $message): void {$_SESSION['phase5b_notice']=$message;}
    private static function takeFlash(): ?string
    {
        $msg=$_SESSION['phase5b_notice']??null;unset($_SESSION['phase5b_notice']);return is_string($msg)?$msg:null;
    }
    public function userList(): void
    {
        $user=Guards::requireRole('user');
        try {View::render('cancellation-history',['title'=>'Permohonan pembatalan','page'=>'p5b-user-history','user'=>$user,'rows'=>Workflow::userRequests((int)$user['id']),'notice'=>self::takeFlash()],200,'user');}
        catch(Throwable $e){error_log('Cancellation userList: '.$e::class.': '.$e->getMessage());self::error('Riwayat pembatalan belum dapat dimuat.',503);}
    }
    private static function showUser(int $id,array $user,?string $error=null): void
    {
        try {
            $booking=Workflow::forUser((int)$user['id'],$id);
            if(!$booking){self::error('Booking tidak ditemukan pada akun ini.',404);return;}
            View::render('cancellation-form',['title'=>'Ajukan pembatalan','page'=>'p5b-user-form','user'=>$user,'booking'=>$booking,'notice'=>self::takeFlash(),'validationError'=>$error],$error?422:200,'user');
        } catch(Throwable $e) {error_log('Cancellation showUser: '.$e::class.': '.$e->getMessage());self::error('Data pembatalan belum dapat dimuat.',503);}
    }
    public function form(): void
    {
        $user=Guards::requireRole('user');$id=self::id();if(!$id){self::error('Booking tidak ditemukan.',404);return;}self::showUser($id,$user);
    }
    public function submit(): void
    {
        $user=Guards::requireRole('user');Csrf::requireValid();$id=self::id('POST');if(!$id){self::error('Booking tidak ditemukan.',404);return;}
        if(($_POST['ack']??'')!=='yes'){self::showUser($id,$user,'Konfirmasikan bahwa permohonan masih memerlukan persetujuan Staff/Admin.');return;}
        try {
            $result=Workflow::request($id,(int)$user['id'],$_POST['reason']??null);
            if(in_array($result,['requested','already_pending'],true)){
                self::flash($result==='requested'?'Permohonan tersimpan. Booking menunggu keputusan Staff/Admin; stok tetap ditahan.':'Permohonan sebelumnya masih menunggu; tidak ada duplikasi.');
                header('Location: '.url('pembatalan',['id'=>$id]),true,303);return;
            }
            if($result==='not_found'){self::error('Booking tidak ditemukan pada akun ini.',404);return;}
            self::showUser($id,$user,'Hanya booking terkonfirmasi, lunas simulasi, dan belum diambil yang dapat diajukan pembatalan.');
        }catch(InvalidArgumentException $e){self::showUser($id,$user,$e->getMessage());}
        catch(Throwable $e){error_log('Cancellation submit: '.$e::class.': '.$e->getMessage());self::error('Permohonan gagal disimpan. Tidak ada data yang diubah.',503);}
    }
    public function queue(): void
    {
        $user=Guards::requireRole('staff','admin');
        $status=isset($_GET['status'])&&is_string($_GET['status'])?$_GET['status']:'pending';
        $search=isset($_GET['q'])&&is_string($_GET['q'])?substr($_GET['q'],0,60):'';
        try{View::render('cancellation-queue',['title'=>'Antrean pembatalan','page'=>'p5b-queue','user'=>$user,'rows'=>Workflow::listing($status,$search),'filterStatus'=>$status,'filterQ'=>$search,'notice'=>self::takeFlash()],200,'staff');}
        catch(Throwable $e){error_log('Cancellation queue: '.$e::class.': '.$e->getMessage());self::error('Antrean pembatalan belum dapat dimuat.',503);}
    }
    private static function showDetail(int $id,array $user,?string $error=null): void
    {
        try{
            $request=Workflow::details($id);if(!$request){self::error('Permohonan tidak ditemukan.',404);return;}
            View::render('cancellation-review',['title'=>'Tinjau pembatalan','page'=>'p5b-review','user'=>$user,'request'=>$request,'validationError'=>$error,'notice'=>self::takeFlash()],$error?422:200,'staff');
        }catch(Throwable $e){error_log('Cancellation review: '.$e::class.': '.$e->getMessage());self::error('Permohonan belum dapat ditampilkan.',503);}
    }
    public function detail(): void
    {
        $user=Guards::requireRole('staff','admin');$id=self::id();if(!$id){self::error('Permohonan tidak ditemukan.',404);return;}self::showDetail($id,$user);
    }
    public function decide(): void
    {
        $user=Guards::requireRole('staff','admin');Csrf::requireValid();$id=self::id('POST');if(!$id){self::error('Permohonan tidak ditemukan.',404);return;}
        $decision=$_POST['decision']??null;
        if(!is_string($decision)){self::showDetail($id,$user,'Keputusan tidak valid.');return;}
        // Konfirmasi terpisah diperlukan agar tindakan berisiko tidak tertukar.
        if(($_POST['confirm_review']??'')!=='yes'){self::showDetail($id,$user,'Konfirmasikan keputusan setelah memeriksa booking dan catatan refund simulasi.');return;}
        try{
            $result=Workflow::decide($id,(int)$user['id'],$decision,is_string($_POST['note']??null)?$_POST['note']:'',$_POST['refund_amount']??null);
            if(in_array($result,['approved','rejected','already_reviewed'],true)){
                $message=['approved'=>'Pembatalan disetujui, stok dilepas, dan refund administratif simulasi dicatat. Tidak ada uang sungguhan dikirim.','rejected'=>'Pembatalan ditolak. Booking kembali terkonfirmasi dan alokasi tetap ditahan.','already_reviewed'=>'Permohonan sudah ditinjau sebelumnya. Tidak ada tindakan ganda.'][$result];
                self::flash($message);header('Location: '.url('pembatalan-detail',['id'=>$id]),true,303);return;
            }
            self::showDetail($id,$user,$result==='not_found'?'Permohonan tidak ditemukan.':'Status booking tidak memungkinkan keputusan ini. Muat ulang.');
        }catch(InvalidArgumentException $e){self::showDetail($id,$user,$e->getMessage());}
        catch(Throwable $e){error_log('Cancellation decide: '.$e::class.': '.$e->getMessage());self::error('Keputusan gagal disimpan. Tidak ada perubahan parsial.',503);}
    }
}
