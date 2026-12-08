<?php
declare(strict_types=1);
/** No database required: verifies the rendered header contract for all roles. */
require dirname(__DIR__) . '/app/bootstrap.php';
$_SESSION = [];
$fixtureFile = tempnam(sys_get_temp_dir(), 'ngg-menu-');
if ($fixtureFile === false) { fwrite(STDERR, "FAIL: tidak bisa membuat fixture.\n"); exit(1); }
file_put_contents($fixtureFile, '<div id="fixture">Body test</div>');
function renderForRole(string $role, string $template): string
{
    $user = $role === 'guest' ? null : [
        'id' => 123, 'name' => strtoupper($role) . ' Demo',
        'email' => "$role@demo.test", 'role' => $role, 'is_active' => 1,
    ];
    $page = match($role) { 'admin' => 'admin', 'staff' => 'staff', 'user' => 'account', default => 'home' };
    // Sejak Fase 7B-6, halaman Staff/Admin dirender dalam grup workspace.
    $group = in_array($role, ['staff', 'admin'], true) ? $role : 'public';
    $title = 'Uji header';
    ob_start();
    require APP_ROOT . '/resources/views/layouts/public.php';
    return (string)ob_get_clean();
}
function assertMenu(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException('FAIL: ' . $message);
    echo 'PASS: ' . $message . "\n";
}
try {
    $staff = renderForRole('staff', $fixtureFile);
    $admin = renderForRole('admin', $fixtureFile);
    $user = renderForRole('user', $fixtureFile);
    $guest = renderForRole('guest', $fixtureFile);
    assertMenu(str_contains($staff, 'id="workspace-account"') && str_contains($admin, 'id="workspace-account"'), 'Dropdown Staff/Admin');
    assertMenu(!str_contains($user, 'id="workspace-account"') && !str_contains($guest, 'id="workspace-account"'), 'Header User/Guest tidak berubah');
    assertMenu(str_contains($staff, 'Menu akun STAFF Demo, Staff') && str_contains($admin, 'Menu akun ADMIN Demo, Admin'), 'Identitas dan role sesuai');
    assertMenu(str_contains($staff, 'Dashboard Staff') && str_contains($admin, 'Dashboard Admin'), 'Link dashboard sesuai role');
    assertMenu((bool)preg_match('/<form class="workspace-account-logout" method="post" action="index\.php\?r=logout"><input type="hidden" name="_csrf" value="[0-9a-f]{64}"/', $staff), 'Logout POST + token CSRF pada Staff');
    assertMenu((bool)preg_match('/<form class="workspace-account-logout" method="post" action="index\.php\?r=logout"><input type="hidden" name="_csrf" value="[0-9a-f]{64}"/', $admin), 'Logout POST + token CSRF pada Admin');
    assertMenu(substr_count($staff, 'id="theme-toggle"') === 1 && substr_count($admin, 'id="theme-toggle"') === 1, 'Satu tombol tema per halaman');
    // Versi aset sengaja diubah ketika cache perlu dibatalkan; uji tujuan file,
    // bukan nomor versi yang spesifik. Pemeriksaan ini tidak melonggarkan keberadaan CSS/JS.
    assertMenu((bool)preg_match('~assets/css/account-menu\.css\?v=[A-Za-z0-9.-]+~', $staff)
        && (bool)preg_match('~assets/js/account-menu\.js\?v=[A-Za-z0-9.-]+~', $staff), 'CSS dan JavaScript tersambung');
    assertMenu(is_file(APP_ROOT . '/public/assets/css/account-menu.css') && is_file(APP_ROOT . '/public/assets/js/account-menu.js'), 'File aset ada');
    echo "9/9 pemeriksaan kontrak PASS.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
} finally {
    @unlink($fixtureFile);
}
