<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Csrf;
use App\Core\View;
use App\Middleware\Guards;
use App\Models\ArticleManager;
use InvalidArgumentException;
use Throwable;

final class ArticleManagementController
{
    private static function staff(): array { return Guards::requireRole('staff','admin'); }
    private static function id(mixed $v): ?int
    {
        if (!is_string($v) && !is_int($v)) return null;
        $s=(string)$v;
        return preg_match('/^[1-9][0-9]{0,17}$/D',$s) ? filter_var($s,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: null : null;
    }
    private static function redirect(): never { header('Location: '.url('artikel-kelola'),true,303); exit; }
    private static function error(string $message,int $status=503): void
    {
        View::render('error',['title'=>'Kelola artikel','page'=>'error','message'=>$message],$status);
    }
    public function index(): void
    {
        $user=self::staff();
        try {$rows=ArticleManager::listAll();}
        catch (Throwable $e) {error_log('Article admin list failed: '.$e::class);self::error('Daftar artikel belum dapat dibuka.');return;}
        $flash=is_string($_SESSION['article_flash']??null)?$_SESSION['article_flash']:null;
        $failure=is_string($_SESSION['article_error']??null)?$_SESSION['article_error']:null;
        unset($_SESSION['article_flash'],$_SESSION['article_error']);
        View::render('article-manager',['title'=>'Kelola artikel','page'=>'article-manager','user'=>$user,'rows'=>$rows,'flash'=>$flash,'failure'=>$failure],200,'staff');
    }
    public function form(): void
    {
        $user=self::staff();
        $raw=$_GET['id']??null;
        $id=$raw===null?null:self::id($raw);
        if ($raw!==null && $id===null) {self::error('Artikel tidak ditemukan.',404);return;}
        try {$article=$id===null?null:ArticleManager::find($id);}
        catch (Throwable $e) {error_log('Article edit failed: '.$e::class);self::error('Form belum dapat dibuka.');return;}
        if ($id!==null && !$article) {self::error('Artikel tidak ditemukan.',404);return;}
        View::render('article-editor',['title'=>$id?'Ubah artikel':'Tambah artikel','page'=>'article-manager','user'=>$user,'article'=>$article,'errors'=>[]],200,'staff');
    }
    public function save(): void
    {
        $user=self::staff(); Csrf::requireValid();
        $raw=$_POST['id']??'';
        $id=$raw===''?null:self::id($raw);
        if ($raw!=='' && $id===null) {self::error('Artikel tidak ditemukan.',404);return;}
        $fields=[];
        foreach (['title','slug','excerpt','body','status'] as $key) $fields[$key]=is_string($_POST[$key]??null)?$_POST[$key]:'';
        $fields['id']=$id;
        try {ArticleManager::save($id,$fields,(int)$user['id']);$_SESSION['article_flash']='Artikel berhasil disimpan.';self::redirect();}
        catch (InvalidArgumentException $e) {
            View::render('article-editor',['title'=>'Periksa artikel','page'=>'article-manager','user'=>$user,'article'=>$fields,'errors'=>[$e->getMessage()]],422,'staff');
        }
        catch (Throwable $e) {error_log('Article save failed: '.$e::class);self::error('Artikel belum berhasil disimpan. Data sebelumnya tidak diubah.');}
    }
    public function archive(): void
    {
        $user=self::staff(); Csrf::requireValid();
        $id=self::id($_POST['id']??null);
        if (($_POST['confirm_archive']??null)!=='1') {self::error('Centang konfirmasi arsip terlebih dahulu.',422);return;}
        if ($id===null) {self::error('Artikel tidak ditemukan.',404);return;}
        try {ArticleManager::archive($id,(int)$user['id']);$_SESSION['article_flash']='Artikel berhasil diarsipkan dan tidak tampil pada katalog publik.';self::redirect();}
        catch (InvalidArgumentException $e) {self::error($e->getMessage(),422);}
        catch (Throwable $e) {error_log('Article archive failed: '.$e::class);self::error('Artikel gagal diarsipkan.');}
    }
    public function delete(): void
    {
        $user=Guards::requireRole('admin'); Csrf::requireValid();
        $id=self::id($_POST['id']??null);
        if (($_POST['confirm_delete']??null)!=='1') {self::error('Centang konfirmasi hapus terlebih dahulu.',422);return;}
        if ($id===null) {self::error('Artikel tidak ditemukan.',404);return;}
        try {$title=ArticleManager::delete($id,(int)$user['id']);$_SESSION['article_flash']='Artikel "'.$title.'" dihapus permanen. Jejaknya tetap tercatat di audit aktivitas.';self::redirect();}
        catch (InvalidArgumentException $e) {$_SESSION['article_error']=$e->getMessage();self::redirect();}
        catch (Throwable $e) {error_log('Article delete failed: '.$e::class);self::error('Artikel gagal dihapus. Data tidak diubah.');}
    }
}
