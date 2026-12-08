<?php
declare(strict_types=1);

// Pengujian kecil ini memeriksa daftar role yang diminta controller,
// bukan menggantikan uji login/403 pada browser dan database nyata.
namespace App\Middleware {
    final class Guards
    {
        public static array $last = [];

        public static function requireRole(string ...$roles): array
        {
            self::$last = $roles;
            return ['id' => 1, 'name' => 'Akun Test', 'role' => $roles[0] ?? ''];
        }
    }
}

namespace App\Core {
    final class View
    {
        public static string $template = '';
        public static function render(string $name, array $data = [], int $status = 200, string $layout = ''): void
        {
            self::$template = $name;
        }
    }
}

namespace {
    require dirname(__DIR__) . '/app/Controllers/AccountController.php';

    $controller = new \App\Controllers\AccountController();
    $checks = [];

    $controller->profile();
    $checks['Profil hanya untuk User'] = \App\Middleware\Guards::$last === ['user'];

    $controller->staff();
    $checks['Area Staff untuk Staff dan Admin'] = \App\Middleware\Guards::$last === ['staff', 'admin'];

    $controller->admin();
    $checks['Area Admin khusus Admin'] = \App\Middleware\Guards::$last === ['admin'];

    $fail = 0;
    foreach ($checks as $title => $ok) {
        echo ($ok ? 'PASS: ' : 'FAIL: ') . $title . "\n";
        if (!$ok) { $fail++; }
    }
    exit($fail ? 1 : 0);
}
