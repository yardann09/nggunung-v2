<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\View;
use App\Models\Articles;
use Throwable;

final class ArticleController
{
    public function index(): void
    {
        try { $articles = Articles::published(); }
        catch (Throwable $e) {
            error_log('Nggunung article list failed: '.$e::class);
            View::render('error',['title'=>'Panduan belum dapat dibuka','message'=>'Periksa koneksi kemudian coba lagi.'],503);
            return;
        }
        View::render('articles',['title'=>'Panduan camping','page'=>'articles','articles'=>$articles]);
    }

    public function show(): void
    {
        $slug = query('slug');
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) || strlen($slug) > 180) {
            View::render('error',['title'=>'Artikel tidak ditemukan','message'=>'Buka artikel dari daftar panduan.'],404);
            return;
        }
        try { $article = Articles::findPublished($slug); }
        catch (Throwable $e) {
            error_log('Nggunung article detail failed: '.$e::class);
            View::render('error',['title'=>'Panduan belum dapat dibuka','message'=>'Periksa koneksi kemudian coba lagi.'],503);
            return;
        }
        if ($article === null) {
            View::render('error',['title'=>'Artikel tidak ditemukan','message'=>'Artikel belum diterbitkan atau sudah diarsipkan.'],404);
            return;
        }
        View::render('article-detail',['title'=>$article['title'],'page'=>'article','article'=>$article]);
    }
}
