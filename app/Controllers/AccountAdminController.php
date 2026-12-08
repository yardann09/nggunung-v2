<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Csrf;
use App\Core\View;
use App\Middleware\Guards;
use App\Models\AccountAdmin;
use App\Models\StaffAudit;
use App\Services\AccountRules;
use InvalidArgumentException;
use PDOException;
use Throwable;
final class AccountAdminController
{
    private static function admin():array{return Guards::requireRole('admin');}
    private static function error(string $message,int $code=422):void{View::render('error',['title'=>'Manajemen akun','page'=>'error','message'=>$message],$code);}
    private static function redirect():never{header('Location: '.url('akun-kelola'),true,303);exit;}
    private static function password():string{return is_string($_POST['admin_password']??null)?$_POST['admin_password']:'';}
    public function index():void
    {
        $user=self::admin();$q=is_string($_GET['q']??null)?substr(trim($_GET['q']),0,80):'';
        try{$rows=AccountAdmin::list($q);$flash=$_SESSION['p5c2_flash']??null;unset($_SESSION['p5c2_flash']);
            View::render('accounts',['page'=>'p5c2-accounts','title'=>'Manajemen akun','user'=>$user,'rows'=>$rows,'search'=>$q,'flash'=>$flash],200,'admin');}
        catch(Throwable $e){error_log('Accounts list: '.$e::class);self::error('Daftar akun belum dapat ditampilkan.',503);}
    }
    public function audit():void
    {
        $user=self::admin();$q=is_string($_GET['q']??null)?substr(trim($_GET['q']),0,60):'';
        $source=is_string($_GET['sumber']??null)?$_GET['sumber']:'';
        $actor=AccountRules::id($_GET['petugas']??'')??0;
        try{View::render('audit',['page'=>'p5c2-audit','title'=>'Audit aktivitas','user'=>$user,'rows'=>StaffAudit::recent($q,$source,$actor),'search'=>$q,
            'source'=>array_key_exists($source,StaffAudit::SOURCES)?$source:'','actorId'=>$actor,'officers'=>StaffAudit::officers()],200,'admin');}
        catch(Throwable $e){error_log('Staff audit list: '.$e::class.': '.$e->getMessage());self::error('Riwayat aktivitas belum tersedia.',503);}
    }
    public function create():void
    {
        $user=self::admin();Csrf::requireValid();
        if(($_POST['confirm_action']??'')!=='1'){self::error('Konfirmasikan penambahan akun.');return;}
        $role=is_string($_POST['role']??null)?$_POST['role']:'staff';
        try{
            AccountAdmin::createStaff((int)$user['id'],self::password(),$_POST,$role);
            $_SESSION['p5c2_flash']='Akun '.($role==='admin'?'Admin':'Staff').' berhasil dibuat. Kata sandi awal tidak ditampilkan kembali.';self::redirect();
        }catch(InvalidArgumentException $e){self::error($e->getMessage());}
        catch(PDOException $e){
            if(($e->errorInfo[0]??null)==='23000'){self::error('Email sudah terdaftar.');return;}
            error_log('Staff create: '.$e::class);self::error('Akun tidak berhasil dibuat; tidak ada perubahan.',503);
        }catch(Throwable $e){error_log('Staff create: '.$e::class);self::error('Akun tidak berhasil dibuat; tidak ada perubahan.',503);}
    }
    public function role():void
    {
        $user=self::admin();Csrf::requireValid();$id=AccountRules::id($_POST['id']??null);
        if($id===null){self::error('ID akun tidak valid.');return;}
        if(($_POST['confirm_action']??'')!=='1'){self::error('Konfirmasikan perubahan role.');return;}
        try{$result=AccountAdmin::updateRole((int)$user['id'],$id,self::password(),is_string($_POST['role']??null)?$_POST['role']:'');
            $_SESSION['p5c2_flash']=$result==='unchanged'?'Role akun tidak berubah.':'Role akun berhasil diperbarui.';self::redirect();
        }catch(InvalidArgumentException $e){self::error($e->getMessage());}
        catch(Throwable $e){error_log('Staff role edit: '.$e::class);self::error('Role akun tidak dapat diperbarui.',503);}
    }
    public function toggle():void
    {
        $user=self::admin();Csrf::requireValid();$id=AccountRules::id($_POST['id']??null);
        if($id===null){self::error('ID akun tidak valid.');return;}
        if(($_POST['confirm_action']??'')!=='1'){self::error('Konfirmasikan perubahan status akun.');return;}
        $val=$_POST['enabled']??null;
        if(!is_string($val)||!in_array($val,['0','1'],true)){self::error('Status akun tidak valid.');return;}
        try{$result=AccountAdmin::updateActive((int)$user['id'],$id,self::password(),$val==='1');
            $_SESSION['p5c2_flash']=$result==='unchanged'?'Status akun tidak berubah.':'Status akun berhasil diperbarui.';self::redirect();
        }catch(InvalidArgumentException $e){self::error($e->getMessage());}
        catch(Throwable $e){error_log('Staff active toggle: '.$e::class);self::error('Status akun tidak dapat diperbarui.',503);}
    }
}
