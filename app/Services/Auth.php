<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
use PDO;
final class Auth {
    public static function user(): ?array {
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id) || $id < 1) { return null; }
        $stmt = Database::connection()->prepare('SELECT id, name, email, phone, role, is_active FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]); $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || (int)$user['is_active'] !== 1) { unset($_SESSION['user_id']);return null; }
        return $user;
    }
    public static function login(array $user): void {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        unset($_SESSION['login_attempts']);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    public static function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p=session_get_cookie_params();setcookie(session_name(),'',[
                'expires'=>time()-3600,'path'=>$p['path'],'domain'=>$p['domain'],
                'secure'=>$p['secure'],'httponly'=>$p['httponly'],'samesite'=>$p['samesite']??'Lax'
            ]);
        }
        session_destroy();
    }
    public static function destination(string $role): string {
        return match($role) { 'admin'=>'admin-dashboard','staff'=>'staff-dashboard',default=>'beranda' };
    }
    public static function routeAfterLogin(string $requested, string $role): string {
        // Never redirect to an arbitrary URL or into a different role's area.
        $default=self::destination($role);
        $allowed = [ 'beranda', $default, ...($role === 'user' ? ['profil','checkout','riwayat-sewa'] : []) ]; // Checkout will be added with Phase 4.
        return in_array($requested,$allowed,true) ? $requested : $default;
    }
}
