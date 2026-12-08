<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use PDO;
use PDOException;

/** Pengubahan data pribadi dan kata sandi oleh pemilik akun sendiri. */
final class UserProfile
{
    private static function chars(string $s): int
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
    }

    /**
     * Validasi input profil. Mengembalikan [data, errors].
     * @return array{0: array{name:string,email:string,phone:?string}, 1: array<string,string>}
     */
    public static function validate(array $input): array
    {
        $name = trim(is_string($input['name'] ?? null) ? $input['name'] : '');
        $email = strtolower(trim(is_string($input['email'] ?? null) ? $input['email'] : ''));
        $phone = trim(is_string($input['phone'] ?? null) ? $input['phone'] : '');
        $errors = [];
        if (preg_match('//u', $name) !== 1 || self::chars($name) < 2 || self::chars($name) > 120) {
            $errors['name'] = 'Nama harus 2–120 karakter.';
        }
        if (strlen($email) > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Masukkan alamat email yang valid.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9\s().-]{8,25}$/D', $phone)) {
            $errors['phone'] = 'Nomor telepon tidak valid (8–25 digit, boleh diawali +).';
        }
        return [['name' => $name, 'email' => $email, 'phone' => $phone === '' ? null : $phone], $errors];
    }

    /**
     * Simpan profil. Mengganti email wajib disertai kata sandi saat ini.
     * @return array<string,string> errors (kosong bila berhasil)
     */
    public static function update(int $userId, array $input): array
    {
        [$data, $errors] = self::validate($input);
        if ($errors) {
            return $errors;
        }
        $db = Database::connection();
        $q = $db->prepare('SELECT email,password_hash FROM users WHERE id=? AND is_active=1 LIMIT 1');
        $q->execute([$userId]);
        $current = $q->fetch(PDO::FETCH_ASSOC);
        if (!$current) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }
        if (strtolower((string)$current['email']) !== $data['email']) {
            $password = $input['current_password'] ?? '';
            if (!is_string($password) || $password === '' || !password_verify($password, (string)$current['password_hash'])) {
                return ['current_password' => 'Masukkan kata sandi saat ini untuk mengganti email.'];
            }
        }
        try {
            $q = $db->prepare('UPDATE users SET name=?, email=?, phone=? WHERE id=?');
            $q->execute([$data['name'], $data['email'], $data['phone'], $userId]);
        } catch (PDOException $e) {
            if (($e->errorInfo[0] ?? '') === '23000') {
                return ['email' => 'Email sudah dipakai akun lain.'];
            }
            throw $e;
        }
        return [];
    }

    /** @return array<string,string> errors (kosong bila berhasil) */
    public static function changePassword(int $userId, mixed $current, mixed $new, mixed $confirm): array
    {
        $errors = [];
        if (!is_string($new) || strlen($new) < 8 || strlen($new) > 72) {
            $errors['new_password'] = 'Kata sandi baru harus 8–72 karakter (byte).';
        }
        if (!is_string($confirm) || !is_string($new) || $confirm !== $new) {
            $errors['new_password_confirm'] = 'Konfirmasi kata sandi baru tidak cocok.';
        }
        $db = Database::connection();
        $q = $db->prepare('SELECT password_hash FROM users WHERE id=? AND is_active=1 LIMIT 1');
        $q->execute([$userId]);
        $hash = $q->fetchColumn();
        if (!is_string($hash) || !is_string($current) || !password_verify($current, $hash)) {
            $errors['current_password_pw'] = 'Kata sandi saat ini salah.';
        } elseif (is_string($new) && password_verify($new, $hash)) {
            $errors['new_password'] = 'Kata sandi baru harus berbeda dari kata sandi lama.';
        }
        if ($errors) {
            return $errors;
        }
        $q = $db->prepare('UPDATE users SET password_hash=? WHERE id=?');
        $q->execute([password_hash((string)$new, PASSWORD_DEFAULT), $userId]);
        return [];
    }
}
