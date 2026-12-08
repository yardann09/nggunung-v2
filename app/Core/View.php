<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(
        string $page,
        array $data = [],
        int $status = 200,
        string $group = 'public'
    ): void {
        if (
            !in_array($group, ['public', 'auth', 'user', 'staff', 'admin'], true)
            || !preg_match('/^[a-z0-9-]+$/D', $page)
        ) {
            throw new \InvalidArgumentException('View tidak valid');
        }

        $template = APP_ROOT . '/resources/views/' . $group . '/' . $page . '.php';

        if (!is_file($template)) {
            throw new \RuntimeException('Template tidak ditemukan');
        }

        if ($status === 419) {
            header('HTTP/1.1 419 Authentication Timeout');
        } else {
            http_response_code($status);
        }

        extract($data, EXTR_SKIP);

        require APP_ROOT . '/resources/views/layouts/public.php';
    }
}

