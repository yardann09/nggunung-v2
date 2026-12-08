<?php
declare(strict_types=1);
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $route = 'beranda', array $params = []): string {
    return 'index.php?' . http_build_query(['r' => $route] + $params, '', '&', PHP_QUERY_RFC3986);
}
function query(string $key): string { $v = $_GET[$key] ?? ''; return is_string($v) ? trim($v) : ''; }
function rupiah(string|int $price): string { return 'Rp' . preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', (string)$price); }

/** Kontak usaha dari config/app.php; kolom kosong tidak ditampilkan. */
function app_contact(): array {
    static $contact = null;
    if ($contact === null) {
        $cfg = require APP_ROOT . '/config/app.php';
        $c = is_array($cfg['contact'] ?? null) ? $cfg['contact'] : [];
        $wa = preg_replace('/\D+/', '', (string)($c['whatsapp'] ?? ''));
        $ig = ltrim(trim((string)($c['instagram'] ?? '')), '@');
        $maps = trim((string)($c['maps_url'] ?? ''));
        $email = trim((string)($c['email'] ?? ''));
        $contact = [
            'is_demo' => (bool)($c['is_demo'] ?? true),
            'whatsapp' => $wa !== '' ? ['label' => (string)(($c['whatsapp_display'] ?? '') ?: $wa), 'href' => 'https://wa.me/' . $wa] : null,
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? ['label' => $email, 'href' => 'mailto:' . $email] : null,
            'instagram' => preg_match('/^[A-Za-z0-9._]{1,30}$/D', $ig) ? ['label' => '@' . $ig, 'href' => 'https://instagram.com/' . $ig] : null,
            'address' => trim((string)($c['address'] ?? '')),
            'maps' => str_starts_with($maps, 'https://') ? $maps : '',
        ];
    }
    return $contact;
}
