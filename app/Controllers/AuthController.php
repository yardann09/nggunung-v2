<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Database;
use App\Core\Csrf;
use App\Core\View;
use App\Services\Auth;
use App\Services\LoginRateLimiter;
use PDO;
use PDOException;
final class AuthController {
    private static function text(string $name): string { $v = $_POST[$name] ?? ''; return is_string($v) ? trim($v) : ''; }
    private static function length(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s,'UTF-8') : strlen($s); }
    private static function nextRoute(string $raw): string { return in_array($raw,['beranda','profil','staff-dashboard','admin-dashboard','checkout','riwayat-sewa'],true) ? $raw : ''; }
    private static function redirect(string $route, array $params=[]): never { header('Location: '.url($route,$params),true,303);exit; }
    public function showLogin(): void {
        $existing=Auth::user();
        if ($existing) {self::redirect(Auth::destination($existing['role']));}
        View::render('login',['title'=>'Masuk','page'=>'login','next'=>self::nextRoute(query('next')),'error'=>null,'email'=>''],200,'auth');
    }
    public function login(): void {
        Csrf::requireValid();
        $email = strtolower(self::text('email'));
        $password = $_POST['password'] ?? '';
        $next = self::nextRoute(self::text('next'));
        $validInput = is_string($password)
            && filter_var($email, FILTER_VALIDATE_EMAIL)
            && strlen($email) <= 191
            && strlen($password) <= 1024;

        // Jangan percaya X-Forwarded-For tanpa konfigurasi trusted reverse proxy.
        $remoteIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $result = LoginRateLimiter::checkAndVerify(
            Database::connection(),
            substr($email, 0, 191),
            $remoteIp,
            static function (PDO $db) use ($email, $password, $validInput): ?array {
                if (!$validInput) {
                    return null;
                }
                $stmt = $db->prepare(
                    'SELECT id, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1'
                );
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                // Respons generik untuk akun tidak dikenal maupun tidak aktif.
                $fake = '$2y$10$7vKclDwUFvPQfjGLQExqhO9LTjzPlgYW1If6p.6uScwLT9hFRrqZq';
                $hash = ($user && is_string($user['password_hash']))
                    ? $user['password_hash'] : $fake;
                $ok = password_verify($password, $hash);
                if (!$user || !$ok || (int) $user['is_active'] !== 1) {
                    return null;
                }
                $update = $db->prepare('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = ?');
                $update->execute([(int) $user['id']]);
                return $user;
            }
        );

        if ($result['status'] === 'success') {
            Auth::login($result['user']);
            self::redirect(Auth::routeAfterLogin($next, $result['user']['role']));
        }
        $limited = $result['status'] === 'limited';
        if ($limited) {
            $retryAfter = (int) $result['retry_after'];
            header('Retry-After: ' . $retryAfter);
            $minutes = max(1, (int) ceil($retryAfter / 60));
            $error = 'Terlalu banyak percobaan. Coba lagi dalam sekitar ' . $minutes . ' menit.';
        } else {
            $error = 'Email atau kata sandi salah.';
        }
        View::render('login', [
            'title' => 'Masuk', 'page' => 'login', 'next' => $next,
            'error' => $error, 'email' => $email
        ], $limited ? 429 : 422, 'auth');
    }
    public function showRegister(): void {
        if ($existing=Auth::user()) { self::redirect(Auth::destination($existing['role'])); }
        View::render('register',['title'=>'Daftar','page'=>'register','errors'=>[],'form'=>[]],200,'auth');
    }
    public function register(): void {
        Csrf::requireValid();
        $name=self::text('name');$email=strtolower(self::text('email'));
        $phone=self::text('phone');$pass=$_POST['password']??'';$confirm=$_POST['password_confirm']??'';
        $errors=[];
        if (self::length($name)<2||self::length($name)>120) { $errors['name']='Nama harus 2–120 karakter.'; }
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>191) { $errors['email']='Masukkan alamat email yang valid.'; }
        if ($phone!=='' && !preg_match('/^\+?[0-9\s().-]{8,25}$/D',$phone)) { $errors['phone']='Nomor telepon tidak valid.'; }
        if (!is_string($pass)||strlen($pass)<8||strlen($pass)>72) { $errors['password']='Kata sandi harus 8–72 karakter (byte).'; }
        if (!is_string($confirm)||!is_string($pass)||$confirm!==$pass) { $errors['password_confirm']='Konfirmasi kata sandi tidak cocok.'; }
        if (!$errors) {
            try {
                $hash=password_hash($pass,PASSWORD_DEFAULT);
                $stmt=Database::connection()->prepare("INSERT INTO users (name,email,phone,password_hash,role,is_active) VALUES (?,?,?,?,'user',1)");
                $stmt->execute([$name,$email,$phone===''?null:$phone,$hash]);
                $_SESSION['flash']='Pendaftaran berhasil. Silakan masuk menggunakan akunmu.';
                self::redirect('login');
            } catch (PDOException $e) {
                if (($e->errorInfo[0]??'')==='23000') { $errors['email']='Email sudah terdaftar. Gunakan email lain.'; }
                else { throw $e; }
            }
        }
        View::render('register',['title'=>'Daftar','page'=>'register','errors'=>$errors,'form'=>['name'=>$name,'email'=>$email,'phone'=>$phone]],422,'auth');
    }
    public function logout(): void { Csrf::requireValid();Auth::logout();self::redirect('beranda'); }
}
