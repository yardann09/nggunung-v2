<?php
declare(strict_types=1);
namespace App\Middleware;
use App\Services\Auth;
use App\Core\View;
final class Guards {
    public static function requireRole(string ...$roles): array {
        $user = Auth::user();
        if (!$user) {
            $next = $roles===['user'] ? 'profil' : ($roles===['staff'] ? 'staff-dashboard' : ($roles===['admin'] ? 'admin-dashboard' : 'beranda'));
            header('Location: '.url('login', ['next'=> $next]), true, 303);
            exit;
        }
        if (!in_array($user['role'], $roles, true)) {
            View::render('error',['title'=>'Akses ditolak','message'=>'Akun ini tidak memiliki izin untuk membuka halaman tersebut.'],403);
            exit;
        }
        return $user;
    }
}
