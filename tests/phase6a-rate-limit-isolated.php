<?php
declare(strict_types=1);

// CLI test tanpa users, booking atau database aplikasi. Membuat database uji acak
// dengan prefix tetap, menjalankan simulasi kegagalan login, lalu menghapus DB uji.
// Usage: php tests/phase6a-rate-limit-isolated.php run --isolated
if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== 'run' || ($argv[2] ?? '') !== '--isolated') {
    fwrite(STDERR, "Usage: php tests/phase6a-rate-limit-isolated.php run --isolated\n");
    exit(2);
}
define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/app/Services/LoginRateLimiter.php';
use App\Services\LoginRateLimiter;

$config = require APP_ROOT . '/config/database.php';
if (($config['database'] ?? '') !== 'nggunung_v2_clean') {
    fwrite(STDERR, "STOP: konfigurasi DB V2 tidak sesuai.\n");
    exit(2);
}
$host = $config['host'] ?? '127.0.0.1';
$port = (int) ($config['port'] ?? 3306);
$dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
$root = new PDO($dsn, (string) $config['username'], (string) $config['password'], $options);
$dbName = 'nggunung_v2_6a_test_' . bin2hex(random_bytes(5));
$created = false;
$pass = 0;
$fail = 0;
$exitCode = 0;
function assertion(bool $condition, string $name): void {
    global $pass, $fail;
    if ($condition) { $pass++; echo "PASS: {$name}\n"; }
    else { $fail++; echo "FAIL: {$name}\n"; }
}
try {
    $root->exec("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    echo "Database pengujian TERISOLASI: {$dbName}\n";
    $db = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", (string) $config['username'], (string) $config['password'], $options);
    $db->exec("SET time_zone = '+00:00'");
    $sql = file_get_contents(APP_ROOT . '/database/migrations/006_phase6a_rate_limit.sql');
    if (!is_string($sql)) { throw new RuntimeException('Migration 006 tidak ditemukan.'); }
    $db->exec($sql);
    $deny = static fn(PDO $unused): ?array => null;
    $allow = static fn(PDO $unused): ?array => ['id' => 99, 'role' => 'staff'];

    // 5 kegagalan mengunci akun, lintas IP/browser.
    $email = 'test-a@example.test';
    for ($i = 1; $i <= 4; $i++) {
        $result = LoginRateLimiter::checkAndVerify($db, $email, '127.0.0.1', $deny);
        assertion($result['status'] === 'invalid', "Kegagalan {$i} masih 422");
    }
    $fifth = LoginRateLimiter::checkAndVerify($db, $email, '127.0.0.1', $deny);
    assertion($fifth['status'] === 'limited', 'Kegagalan kelima menghasilkan 429');
    assertion($fifth['retry_after'] > 0 && $fifth['retry_after'] <= 900, 'Retry-After dalam batas 15 menit');
    $across = LoginRateLimiter::checkAndVerify($db, $email, '127.0.0.2', $allow);
    assertion($across['status'] === 'limited', 'Akun terkunci tetap dibatasi dari IP lain');
    $other = LoginRateLimiter::checkAndVerify($db, 'test-b@example.test', '127.0.0.2', $allow);
    assertion($other['status'] === 'success', 'Akun lain tidak terkena limit akun pertama');

    // Lewati 15 menit pada database pengujian saja (tanpa sleep).
    $key = hash('sha256', 'account:' . $email);
    $stmt = $db->prepare("UPDATE login_rate_limits SET window_started_at = UTC_TIMESTAMP(6) - INTERVAL 16 MINUTE WHERE scope = 'account' AND identity_hash = ?");
    $stmt->execute([$key]);
    $expired = LoginRateLimiter::checkAndVerify($db, $email, '127.0.0.2', $allow);
    assertion($expired['status'] === 'success', 'Batas akun pulih setelah window berakhir');

    // IP limit diuji dengan email berbeda, agar limit akun tidak dominan.
    $ip = '198.51.100.40';
    for ($i = 1; $i <= 29; $i++) {
        $r = LoginRateLimiter::checkAndVerify($db, "spray{$i}@example.test", $ip, $deny);
        if ($r['status'] !== 'invalid') { throw new RuntimeException("Kegagalan IP #{$i} tidak sesuai."); }
    }
    assertion(true, '29 kegagalan lintas akun masih di bawah batas IP');
    $ipLast = LoginRateLimiter::checkAndVerify($db, 'spray30@example.test', $ip, $deny);
    assertion($ipLast['status'] === 'limited', 'Kegagalan IP ke-30 terkena pembatasan');
    $ipCross = LoginRateLimiter::checkAndVerify($db, 'spray31@example.test', $ip, $allow);
    assertion($ipCross['status'] === 'limited', 'Batas IP berlaku untuk akun lain di IP yang sama');

    // Login sukses me-reset batas akun, tetapi tidak menghapus counter IP.
    $resetEmail = 'reset@example.test';
    LoginRateLimiter::checkAndVerify($db, $resetEmail, '203.0.113.10', $deny);
    LoginRateLimiter::checkAndVerify($db, $resetEmail, '203.0.113.10', $deny);
    $good = LoginRateLimiter::checkAndVerify($db, $resetEmail, '203.0.113.10', $allow);
    assertion($good['status'] === 'success', 'Login benar diterima setelah 2 kegagalan');
    $stmt = $db->prepare("SELECT failed_attempts FROM login_rate_limits WHERE scope='account' AND identity_hash=?");
    $stmt->execute([hash('sha256', 'account:' . $resetEmail)]);
    assertion((int) $stmt->fetchColumn() === 0, 'Login sukses mereset counter akun');
    echo "\nRingkasan: {$pass} PASS / {$fail} FAIL\n";
    if ($fail > 0) { $exitCode = 1; }
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL: ' . $e->getMessage() . "\n");
    $exitCode = 1;
} finally {
    // Hanya drop database pengujian yang dibuat skrip pada eksekusi ini.
    if ($created && preg_match('/^nggunung_v2_6a_test_[0-9a-f]{10}$/D', $dbName)) {
        try {
            $root->exec("DROP DATABASE `{$dbName}`");
            echo "Database pengujian telah dibersihkan: {$dbName}\n";
        } catch (Throwable $cleanupError) {
            fwrite(STDERR, "PERINGATAN: database uji {$dbName} belum terhapus: " . $cleanupError->getMessage() . "\n");
            $exitCode = 1;
        }
    }
}

exit($exitCode);
