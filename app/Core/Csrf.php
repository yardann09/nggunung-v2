<?php
declare(strict_types=1);
namespace App\Core;
final class Csrf {
    public static function token(): string {
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
        return $_SESSION['csrf'];
    }
    public static function validate(): bool {
        $given = $_POST['_csrf'] ?? null;
        return is_string($given) && hash_equals(self::token(), $given);
    }
    public static function requireValid(): void {
        if (!self::validate()) {
            View::render('error',['title'=>'Sesi formulir berakhir','message'=>'Muat ulang halaman dan kirim kembali formulir.'],419);
            exit;
        }
    }
}
