<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\View;
use App\Middleware\Guards;
use App\Models\RentalOperations;
use App\Services\OperationalRules;
use InvalidArgumentException;
use Throwable;

final class RentalOperationsController
{
    private static function staff(): array{return Guards::requireRole('staff','admin');}
    private static function id(string $method='GET'): int
    {
        $source=$method==='POST'?$_POST:$_GET;
        $raw=$source['id']??null;
        return is_scalar($raw)&&preg_match('/^[1-9][0-9]*$/D',(string)$raw)&&(int)$raw>0 ? (int)$raw : 0;
    }
    private static function issue(string $message,int $status=422): void
    {
        View::render('error',['title'=>'Tindakan tidak dapat diproses','page'=>'error','message'=>$message],$status);
    }
    private static function detailView(int $id,array $user,?string $error=null): void
    {
        try {
            $booking=RentalOperations::details($id);
            if (!$booking){self::issue('Booking tidak ditemukan.',404);return;}
            $now=(string)Database::connection()->query('SELECT UTC_TIMESTAMP()')->fetchColumn();
            View::render('operations-detail',['page'=>'ops-detail','title'=>'Proses booking','user'=>$user,'booking'=>$booking,'nowUtc'=>$now,'validationError'=>$error],$error===null?200:422,'staff');
        }catch(Throwable $e){error_log('Rental operations detail: '.$e::class.': '.$e->getMessage());self::issue('Data belum dapat ditampilkan. Coba lagi.',503);}
    }
    public function index(): void
    {
        $user=self::staff();
        $status=isset($_GET['status'])&&is_string($_GET['status'])?$_GET['status']:'all';
        $search=isset($_GET['q'])&&is_string($_GET['q'])?$_GET['q']:'';
        try {
            $rows=RentalOperations::listing($status,$search);
            $flash=$_SESSION['ops5a_flash']??null;unset($_SESSION['ops5a_flash']);
            View::render('operations-list',['page'=>'ops-list','title'=>'Antrean operasional','user'=>$user,'rows'=>$rows,'filterStatus'=>$status,'filterQ'=>$search,'flash'=>$flash],200,'staff');
        }catch(Throwable $e){error_log('Rental operations list: '.$e::class.': '.$e->getMessage());self::issue('Daftar booking belum bisa dimuat.',503);}
    }
    public function detail(): void
    {
        $user=self::staff();$id=self::id();if(!$id){self::issue('Booking tidak ditemukan.',404);return;}
        self::detailView($id,$user);
    }
    private static function after(string $result,int $id): never
    {
        $messages=[
            'picked_up'=>'Serah-terima pengambilan dicatat. Booking sekarang sedang disewa.',
            'completed'=>'Pengembalian seluruh unit berhasil dicatat. Booking selesai.',
            'scheduled'=>'Janji khusus pengembalian berhasil dicatat.',
            'already_picked_up'=>'Booking sudah pernah diserahkan; tidak ada aksi ganda.',
            'already_completed'=>'Booking sudah selesai; tidak ada aksi ganda.',
            'already_scheduled'=>'Janji khusus sudah ada; tidak ada duplikasi.',
        ];
        if (isset($messages[$result])) {
            $_SESSION['ops5a_flash']=$messages[$result];
            header('Location: '.url('operasional-detail',['id'=>$id]),true,303);exit;
        }
        $errors=[
            'not_found'=>'Booking tidak ditemukan.',
            'unavailable'=>'Status booking tidak mengizinkan tindakan ini.',
            'outside_pickup_window'=>'Pengambilan hanya selama periode sewa, pukul 08.00–17.00 WIB.',
            'outside_return_window'=>'Pengembalian diterima 08.00–17.00 WIB. Setelah 17.00 sampai 18.00 memerlukan janji khusus yang telah disetujui.',
            'appointment_past'=>'Waktu janji khusus sudah terlewati.',
        ];
        self::issue($errors[$result]??'Tindakan gagal. Muat ulang halaman.');exit;
    }
    public function pickup(): void
    {
        $user=self::staff();Csrf::requireValid();$id=self::id('POST');if(!$id){self::issue('Booking tidak ditemukan.',404);return;}
        if (($_POST['confirm_pickup']??'')!=='yes'){self::detailView($id,$user,'Pastikan perlengkapan telah diperiksa dan akan diserahkan.');return;}
        try{self::after(RentalOperations::pickup($id,(int)$user['id']),$id);}
        catch(InvalidArgumentException $e){self::detailView($id,$user,$e->getMessage());}
        catch(Throwable $e){error_log('Rental pickup failed: '.$e::class.': '.$e->getMessage());self::issue('Pencatatan pengambilan gagal. Data belum diubah.',503);}
    }
    public function appointment(): void
    {
        $user=self::staff();Csrf::requireValid();$id=self::id('POST');if(!$id){self::issue('Booking tidak ditemukan.',404);return;}
        try{self::after(RentalOperations::specialAppointment($id,(int)$user['id'],is_string($_POST['time']??null)?$_POST['time']:'',is_string($_POST['note']??null)?$_POST['note']:''),$id);}
        catch(InvalidArgumentException $e){self::detailView($id,$user,$e->getMessage());}
        catch(Throwable $e){error_log('Rental appointment failed: '.$e::class.': '.$e->getMessage());self::issue('Janji khusus gagal dicatat.',503);}
    }
    public function receive(): void
    {
        $user=self::staff();Csrf::requireValid();$id=self::id('POST');if(!$id){self::issue('Booking tidak ditemukan.',404);return;}
        if (($_POST['confirm_full_return']??'')!=='yes') {self::detailView($id,$user,'Konfirmasikan bahwa seluruh unit dan komponen telah diterima.');return;}
        try{self::after(RentalOperations::receive($id,(int)$user['id'],is_array($_POST['damaged']??null)?$_POST['damaged']:[],is_array($_POST['missing']??null)?$_POST['missing']:[],is_array($_POST['condition_note']??null)?$_POST['condition_note']:[],is_string($_POST['notes']??null)?$_POST['notes']:''),$id);}
        catch(InvalidArgumentException $e){self::detailView($id,$user,$e->getMessage());}
        catch(Throwable $e){error_log('Rental return failed: '.$e::class.': '.$e->getMessage());self::issue('Pengembalian gagal disimpan; transaksi dibatalkan.',503);}
    }
}
