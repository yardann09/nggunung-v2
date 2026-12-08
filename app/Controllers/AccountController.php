<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\View;
use App\Middleware\Guards;
use App\Models\UserProfile;
use Throwable;

final class AccountController
{
    public function profile(): void
    {
        $user = Guards::requireRole('user');
        $flash = $_SESSION['profile_flash'] ?? null;
        unset($_SESSION['profile_flash']);
        self::show($user, is_string($flash) ? $flash : null);
    }

    private static function show(array $user, ?string $flash = null, array $errors = [], ?array $form = null, int $status = 200): void
    {
        View::render('account', ['page' => 'account', 'title' => 'Profil', 'user' => $user, 'flash' => $flash,
            'errors' => $errors, 'form' => $form ?? ['name' => (string)$user['name'], 'email' => (string)$user['email'], 'phone' => (string)($user['phone'] ?? '')]], $status, 'user');
    }

    public function saveProfile(): void
    {
        $user = Guards::requireRole('user');
        Csrf::requireValid();
        $form = [];
        foreach (['name', 'email', 'phone'] as $k) {
            $form[$k] = is_string($_POST[$k] ?? null) ? mb_substr(trim($_POST[$k]), 0, 200) : '';
        }
        try {
            $errors = UserProfile::update((int)$user['id'], $_POST);
        } catch (Throwable $e) {
            error_log('Profile update: ' . $e::class);
            self::show($user, null, ['form' => 'Profil belum dapat disimpan. Coba lagi.'], $form, 503);
            return;
        }
        if ($errors) {
            self::show($user, null, $errors, $form, 422);
            return;
        }
        $_SESSION['profile_flash'] = 'Data pribadi berhasil diperbarui.';
        header('Location: ' . url('profil'), true, 303);
        exit;
    }

    public function changePassword(): void
    {
        $user = Guards::requireRole('user');
        Csrf::requireValid();
        try {
            $errors = UserProfile::changePassword((int)$user['id'], $_POST['current_password'] ?? null, $_POST['new_password'] ?? null, $_POST['new_password_confirm'] ?? null);
        } catch (Throwable $e) {
            error_log('Password change: ' . $e::class);
            self::show($user, null, ['form' => 'Kata sandi belum dapat diganti. Coba lagi.'], null, 503);
            return;
        }
        if ($errors) {
            self::show($user, null, $errors, null, 422);
            return;
        }
        session_regenerate_id(true);
        $_SESSION['profile_flash'] = 'Kata sandi berhasil diganti.';
        header('Location: ' . url('profil'), true, 303);
        exit;
    }

    public function staff(): void
    {
        // Ketentuan penilaian: Admin memiliki seluruh hak operasional Staff.
        $user = Guards::requireRole('staff', 'admin');
        View::render('staff', ['page' => 'staff', 'title' => 'Area Staff', 'user' => $user], 200, 'staff');
    }

    public function admin(): void
    {
        $user = Guards::requireRole('admin');
        View::render('admin', ['page' => 'admin', 'title' => 'Area Admin', 'user' => $user], 200, 'admin');
    }
}
