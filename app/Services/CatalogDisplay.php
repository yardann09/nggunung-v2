<?php
declare(strict_types=1);
namespace App\Services;

/** Presentation-only helpers. Generated artwork is never passed off as an inventory photo. */
final class CatalogDisplay
{
    public static function fallback(array $product): string
    {
        if (($product['product_type'] ?? '') === 'package') {
            return 'assets/images/catalog/package.svg';
        }
        $name = strtolower((string) ($product['name'] ?? ''));
        foreach ([
            'tent' => ['tenda', 'tent'],
            'bag' => ['carrier', 'ransel', 'backpack', 'tas'],
            'sleep' => ['sleeping', 'matras', 'kasur'],
            'light' => ['lampu', 'headlamp', 'lantern', 'senter'],
            'cook' => ['kompor', 'nesting', 'panci'],
        ] as $image => $words) {
            foreach ($words as $word) {
                if (str_contains($name, $word)) {
                    return 'assets/images/catalog/' . $image . '.svg';
                }
            }
        }
        return 'assets/images/catalog/gear.svg';
    }

    /** Only allow existing, local images from the designated public product folders. */
    public static function safeImagePath(string $path): ?string
    {
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');
        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }
        if (!preg_match('~^(?:uploads/products|assets/uploads/products|assets/images/products)/[a-zA-Z0-9_/-]+\.(?:jpg|jpeg|png|webp|avif)$~D', $path)) {
            return null;
        }
        if (str_contains($path, '..') || !is_file(APP_ROOT . '/public/' . $path)) {
            return null;
        }
        return $path;
    }

    /** Label jujur untuk foto produk sesuai config/app.php → product_photos. */
    public static function photoLabels(): array
    {
        static $labels = null;
        if ($labels === null) {
            $cfg = require APP_ROOT . '/config/app.php';
            $own = ($cfg['product_photos'] ?? 'contoh') === 'inventaris';
            $labels = $own
                ? ['card' => '', 'flag' => 'Foto inventaris', 'caption' => 'Foto berasal dari berkas inventaris yang telah tercatat pada sistem.']
                : ['card' => '', 'flag' => 'Foto contoh produk sejenis', 'caption' => 'Foto contoh produk sejenis sebagai gambaran. Merek, warna, dan kondisi unit yang disewakan bisa berbeda.'];
        }
        return $labels;
    }

    /** Kredit atribusi untuk foto berlisensi CC (config/photo_credits.php), null bila tidak perlu. */
    public static function photoCredit(string $path): ?array
    {
        static $credits = null;
        if ($credits === null) {
            $file = APP_ROOT . '/config/photo_credits.php';
            $credits = is_file($file) ? (array) require $file : [];
        }
        $key = pathinfo(str_replace('\\', '/', $path), PATHINFO_FILENAME);
        $credit = $credits[$key] ?? null;
        return is_array($credit) && !empty($credit['author']) && !empty($credit['license']) ? $credit : null;
    }

    /**
     * Data kartu paket: hingga 3 foto komponen (termahal dulu), sisa jenis alat, total unit,
     * dan selisih harga dibanding menyewa satuan. Semua dihitung dari database, tidak dikarang.
     */
    public static function packageCard(array $product, array $packageInfo, array $media): ?array
    {
        if (($product['product_type'] ?? '') !== 'package') {
            return null;
        }
        $info = $packageInfo[(int)($product['id'] ?? 0)] ?? null;
        if (!$info || empty($info['items'])) {
            return null;
        }
        $photos = [];
        foreach ($info['items'] as $item) {
            $img = $media[$item['id']][0] ?? null;
            if ($img !== null && count($photos) < 3) {
                $photos[] = ['src' => $img['path'], 'name' => $item['name']];
            }
        }
        $savings = max(0, (int)$info['separate_price'] - (int)($product['daily_price'] ?? 0));
        $contents = array_map(static fn(array $i): string => $i['units'] . '× ' . $i['name'], $info['items']);
        return [
            'photos' => count($photos) === 3 ? $photos : [],
            'more' => max(0, count($info['items']) - 3),
            'unit_count' => (int)$info['unit_count'],
            'savings' => $savings,
            'contents' => implode(' · ', $contents),
        ];
    }

    public static function picture(array $product, array $media = []): array
    {
        $images = $media[(int) ($product['id'] ?? 0)] ?? [];
        if ($images) {
            return ['src' => $images[0]['path'], 'alt' => $images[0]['alt'] ?: (string) ($product['name'] ?? ''), 'illustration' => false];
        }
        return ['src' => self::fallback($product), 'alt' => '', 'illustration' => true];
    }
}
