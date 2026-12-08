<?php
declare(strict_types=1);

/**
 * Pengisi katalog Nggunung.id (alat satuan + paket) untuk database V2.
 *
 * - Memakai InventoryManager milik aplikasi, jadi semua aturan stok/paket tetap berlaku.
 * - Aman dijalankan berulang: produk yang slug-nya sudah ada TIDAK ditimpa.
 * - Foto: letakkan file di public/assets/images/products/<slug>.webp (atau .jpg/.jpeg/.png),
 *   lalu jalankan --apply lagi. Hanya foto yang belum terdaftar yang ditambahkan.
 *
 * Pemakaian (dari folder proyek):
 *   C:\xampp\php\php.exe tools\seed-katalog.php --check
 *   C:\xampp\php\php.exe tools\seed-katalog.php --apply
 *
 * Harga & jumlah unit bisa diubah di array $categories / $items / $packages di bawah
 * SEBELUM --apply pertama. Setelah produk dibuat, ubah lewat menu Inventaris.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\InventoryManager;
use App\Services\InventoryInput;

// ---------------------------------------------------------------- DATA KATALOG
// Harga sewa per hari (Rupiah). Acuan: tarif rental alat outdoor di Solo (tenda dome
// 4 orang Rp25.000–38.000/hari, dome 2–3 orang Rp20.000/hari); item lain perkiraan pasaran.
$categories = [
    'tenda'     => ['Tenda', 'Tenda dome dan pelindung hujan.'],
    'tas'       => ['Tas & Carrier', 'Carrier untuk pendakian dan perjalanan bermalam.'],
    'tidur'     => ['Perlengkapan Tidur', 'Sleeping bag, matras, dan hammock.'],
    'masak'     => ['Peralatan Masak', 'Kompor portable dan nesting.'],
    'penerangan'=> ['Penerangan', 'Headlamp dan lampu tenda.'],
    'pendukung' => ['Perlengkapan Pendukung', 'Trekking pole, kursi, dan meja lipat.'],
];

// [kategori, nama, unit, harga/hari, deskripsi]
$items = [
    ['tenda', 'Tenda Dome 2 Orang', 6, 20000, "Tenda dome double layer untuk 2 orang. Rangka fiber, pintu berjaring nyamuk, lengkap dengan pasak dan tas.\nCocok untuk camping ringan dan pendakian berdua."],
    ['tenda', 'Tenda Dome 4 Orang', 5, 35000, "Tenda dome double layer untuk 4 orang. Rangka fiber, ventilasi berjaring, lengkap dengan flysheet, pasak, dan tas.\nCocok untuk camping keluarga atau rombongan kecil."],
    ['tenda', 'Tenda Dome 6 Orang', 0, 50000, "Tenda dome besar untuk 6 orang dengan ruang depan.\nUnit belum tersedia untuk disewa."],
    ['tenda', 'Flysheet 3x4 Meter', 6, 10000, "Lembar pelindung hujan ukuran 3 x 4 meter dengan tali dan ring di setiap sudut.\nDipasang di atas tenda atau sebagai atap area masak."],
    ['tas', 'Carrier 45 Liter', 5, 15000, "Tas carrier 45 liter dengan backsystem dan rain cover.\nCukup untuk pendakian 1–2 hari."],
    ['tas', 'Carrier 60 Liter', 5, 20000, "Tas carrier 60 liter dengan backsystem, hip belt, dan rain cover.\nCocok untuk pendakian 2–3 hari atau membawa perlengkapan bersama."],
    ['tidur', 'Sleeping Bag Polar', 12, 7000, "Sleeping bag berbahan polar, bisa dibuka penuh menjadi selimut.\nDicuci setelah setiap penyewaan."],
    ['tidur', 'Matras Spons Gulung', 12, 4000, "Matras spons gulung sebagai alas tidur di dalam tenda.\nMengurangi rasa dingin dari tanah."],
    ['tidur', 'Hammock', 4, 8000, "Hammock parasut lengkap dengan tali webbing dan carabiner.\nUntuk bersantai di area camping yang memiliki pohon kuat."],
    ['masak', 'Kompor Portable', 6, 12000, "Kompor portable untuk gas kaleng butana.\nGas tidak termasuk; bawa atau beli terpisah."],
    ['masak', 'Nesting Set', 6, 8000, "Set panci nesting aluminium untuk 2–3 orang: panci, wajan kecil, dan mangkuk.\nDikembalikan dalam keadaan bersih."],
    ['penerangan', 'Headlamp', 10, 5000, "Lampu kepala LED dengan beberapa mode cahaya.\nBaterai tidak termasuk."],
    ['penerangan', 'Lampu Tenda LED', 8, 5000, "Lampu gantung LED untuk penerangan di dalam tenda.\nBaterai tidak termasuk."],
    ['pendukung', 'Trekking Pole', 6, 8000, "Tongkat trekking aluminium yang bisa diatur panjangnya.\nMembantu keseimbangan saat naik dan turun jalur."],
    ['pendukung', 'Kursi Lipat', 6, 10000, "Kursi lipat portable dengan tas penyimpanan.\nUntuk area camping atau piknik."],
    ['pendukung', 'Meja Lipat Portable', 3, 12000, "Meja lipat portable untuk memasak dan makan di area camping."],
];

// [nama, kapasitas paket, harga/hari, deskripsi, [nama komponen => unit per paket]]
$packages = [
    ['Paket Camping Hemat 2 Orang', 4, 40000, "Satu set untuk camping berdua: tenda, alas tidur, dan lampu.\nLebih hemat dibanding menyewa satuan.",
        ['Tenda Dome 2 Orang' => 1, 'Matras Spons Gulung' => 2, 'Sleeping Bag Polar' => 2, 'Lampu Tenda LED' => 1]],
    ['Paket Camping Keluarga 4 Orang', 3, 90000, "Satu set untuk camping berempat, termasuk peralatan masak.\nGas kompor tidak termasuk.",
        ['Tenda Dome 4 Orang' => 1, 'Matras Spons Gulung' => 4, 'Sleeping Bag Polar' => 4, 'Kompor Portable' => 1, 'Nesting Set' => 1, 'Lampu Tenda LED' => 1]],
    ['Paket Pendakian 1 Orang', 4, 38000, "Perlengkapan pribadi untuk satu pendaki: carrier, tidur, dan penerangan.\nTenda disewa terpisah atau berbagi dengan rombongan.",
        ['Carrier 60 Liter' => 1, 'Sleeping Bag Polar' => 1, 'Matras Spons Gulung' => 1, 'Headlamp' => 1, 'Trekking Pole' => 1]],
];

// Data coba lama yang dirapikan.
$legacyCategoryRename = ['Tenda dump' => 'Tenda'];
$legacyProductsToHide = ['Handuk'];

// ---------------------------------------------------------------- PROSES
$mode = $argv[1] ?? '--check';
if (!in_array($mode, ['--check', '--apply'], true)) {
    fwrite(STDERR, "Penggunaan: php tools/seed-katalog.php [--check|--apply]\n");
    exit(2);
}
$apply = $mode === '--apply';
$rp = static fn(int $v): string => 'Rp' . number_format($v, 0, ',', '.');

try {
    $db = Database::connection();
    $schema = (string)$db->query('SELECT DATABASE()')->fetchColumn();
    if (!Database::isAllowedName((string)$schema)) {
        throw new RuntimeException('DB guard: hanya database V2 yang diizinkan; terdeteksi ' . $schema);
    }
    $actor = (int)$db->query("SELECT id FROM users WHERE role='admin' AND is_active=1 ORDER BY id LIMIT 1")->fetchColumn();
    if ($actor < 1) {
        throw new RuntimeException('Tidak ada akun Admin aktif untuk dicatat sebagai pelaku perubahan stok.');
    }
    echo "Database: {$schema}\nMode    : " . ($apply ? 'APPLY' : 'CHECK (baca saja)') . "\n\n";

    $categoryByName = static function (string $name) use ($db): ?array {
        $q = $db->prepare('SELECT id,name,slug,is_active FROM categories WHERE name=? OR slug=? ORDER BY id LIMIT 1');
        $q->execute([$name, InventoryInput::slug($name)]);
        $r = $q->fetch();
        return $r ?: null;
    };
    $productBySlug = static function (string $name) use ($db): ?array {
        $q = $db->prepare('SELECT id,name,status FROM products WHERE slug=? LIMIT 1');
        $q->execute([InventoryInput::slug($name)]);
        $r = $q->fetch();
        return $r ?: null;
    };

    // 1. Rapikan kategori lama.
    echo "== Kategori\n";
    $renamedTo = [];
    foreach ($legacyCategoryRename as $old => $new) {
        $q = $db->prepare('SELECT id,name FROM categories WHERE name=? LIMIT 1');
        $q->execute([$old]);
        $oldCat = $q->fetch();
        if (!$oldCat) { continue; }
        if ($categoryByName($new) !== null && $categoryByName($new)['id'] !== $oldCat['id']) {
            echo "[SKIP] '{$old}' tidak diganti: kategori '{$new}' sudah ada\n";
            continue;
        }
        echo ($apply ? '[DONE]' : '[TODO]') . " Ganti nama kategori '{$old}' -> '{$new}'\n";
        $renamedTo[$new] = (int)$oldCat['id'];
        if ($apply) {
            InventoryManager::saveCategory((int)$oldCat['id'], ['name' => $new, 'description' => $categories['tenda'][1], 'is_active' => '1']);
        }
    }
    $categoryIds = [];
    foreach ($categories as $key => [$name, $desc]) {
        $cat = $categoryByName($name);
        if ($cat === null && isset($renamedTo[$name])) {
            echo "[OK]   Kategori '{$name}' (hasil ganti nama)\n";
            $categoryIds[$key] = $renamedTo[$name];
            continue;
        }
        if ($cat !== null) {
            echo "[OK]   Kategori '{$name}' sudah ada\n";
            $categoryIds[$key] = (int)$cat['id'];
            continue;
        }
        echo ($apply ? '[DONE]' : '[TODO]') . " Buat kategori '{$name}'\n";
        $categoryIds[$key] = $apply ? InventoryManager::saveCategory(null, ['name' => $name, 'description' => $desc, 'is_active' => '1']) : 0;
    }

    // 2. Sembunyikan produk coba lama.
    echo "\n== Produk lama\n";
    foreach ($legacyProductsToHide as $name) {
        $p = $productBySlug($name);
        if ($p === null || $p['status'] !== 'active') { continue; }
        $full = InventoryManager::product((int)$p['id']);
        if (!$apply) { echo "[TODO] Sembunyikan '{$name}' dari katalog (arsip, atau draft bila masih ada booking aktif)\n"; continue; }
        $payload = ['name' => $full['name'], 'product_type' => $full['product_type'], 'stock_mode' => $full['stock_mode'],
            'daily_price' => (string)$full['daily_price'], 'total_units' => (string)$full['total_units'],
            'description' => (string)($full['description'] ?? ''), 'category_id' => (string)($full['category_id'] ?? ''), 'stock_note' => ''];
        try {
            InventoryManager::saveProduct((int)$p['id'], $payload + ['status' => 'archived'], $actor);
            echo "[DONE] '{$name}' diarsipkan\n";
        } catch (InvalidArgumentException $e) {
            InventoryManager::saveProduct((int)$p['id'], $payload + ['status' => 'draft'], $actor);
            echo "[DONE] '{$name}' dijadikan draft (tersembunyi dari katalog). Arsip ditolak: " . $e->getMessage() . "\n";
        }
    }

    // 3. Alat satuan.
    echo "\n== Alat satuan\n";
    $itemIds = [];
    foreach ($items as [$catKey, $name, $units, $price, $desc]) {
        $p = $productBySlug($name);
        if ($p !== null) {
            echo "[OK]   {$name} sudah ada (tidak ditimpa)\n";
            $itemIds[$name] = (int)$p['id'];
            continue;
        }
        echo ($apply ? '[DONE]' : '[TODO]') . sprintf(" %-26s %2d unit  %s/hari\n", $name, $units, $rp($price));
        if ($apply) {
            $itemIds[$name] = InventoryManager::saveProduct(null, [
                'name' => $name, 'product_type' => 'item', 'stock_mode' => 'direct', 'status' => 'active',
                'daily_price' => (string)$price, 'total_units' => (string)$units, 'description' => $desc,
                'category_id' => (string)$categoryIds[$catKey], 'stock_note' => 'Stok awal katalog',
            ], $actor);
        }
    }

    // 4. Paket (komponen).
    echo "\n== Paket camping\n";
    $packageIds = [];
    foreach ($packages as [$name, $capacity, $price, $desc, $parts]) {
        $p = $productBySlug($name);
        if ($p !== null) {
            echo "[OK]   {$name} sudah ada (tidak ditimpa)\n";
            $packageIds[$name] = (int)$p['id'];
            continue;
        }
        $satuan = 0;
        foreach ($parts as $part => $qty) {
            foreach ($items as $it) { if ($it[1] === $part) { $satuan += $it[3] * $qty; } }
        }
        echo ($apply ? '[DONE]' : '[TODO]') . sprintf(" %-32s kapasitas %d  %s/hari (satuan %s)\n", $name, $capacity, $rp($price), $rp($satuan));
        if ($apply) {
            $ids = []; $qtys = [];
            foreach ($parts as $part => $qty) {
                if (!isset($itemIds[$part])) { throw new RuntimeException("Komponen '{$part}' untuk {$name} tidak ditemukan."); }
                $ids[] = (string)$itemIds[$part]; $qtys[] = (string)$qty;
            }
            $packageIds[$name] = InventoryManager::saveProduct(null, [
                'name' => $name, 'product_type' => 'package', 'stock_mode' => 'components', 'status' => 'active',
                'daily_price' => (string)$price, 'total_units' => (string)$capacity, 'description' => $desc,
                'category_id' => '', 'component_id' => $ids, 'component_qty' => $qtys, 'stock_note' => 'Kapasitas awal paket',
            ], $actor);
        }
    }

    // 5. Foto produk dari public/assets/images/products/<slug>.<ext>.
    echo "\n== Foto produk (public/assets/images/products/)\n";
    $dir = APP_ROOT . '/public/assets/images/products';
    $all = array_merge(array_column($items, 1), array_column($packages, 0));
    $found = 0; $missing = [];
    foreach ($all as $name) {
        $slug = InventoryInput::slug($name);
        $file = null;
        foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
            if (is_file("{$dir}/{$slug}.{$ext}")) { $file = "assets/images/products/{$slug}.{$ext}"; break; }
        }
        if ($file === null) { $missing[] = "{$slug}.webp"; continue; }
        $found++;
        $p = $productBySlug($name);
        $pid = $p !== null ? (int)$p['id'] : 0;
        if ($pid > 0) {
            $q = $db->prepare('SELECT COUNT(*) FROM product_images WHERE product_id=? AND image_path=?');
            $q->execute([$pid, $file]);
            if ((int)$q->fetchColumn() > 0) { echo "[OK]   {$file}\n"; continue; }
        }
        echo ($apply ? '[DONE]' : '[TODO]') . " Pasang {$file}\n";
        if ($apply && $pid > 0) {
            $db->prepare('UPDATE product_images SET is_primary=0 WHERE product_id=?')->execute([$pid]);
            $db->prepare('INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (?,?,?,0,1)')
               ->execute([$pid, $file, mb_substr('Foto ' . $name, 0, 160)]);
        }
    }
    echo "Foto ditemukan: {$found}/" . count($all) . "\n";
    if ($missing) {
        echo "Belum ada foto (produk memakai ilustrasi berlabel):\n  " . implode("\n  ", $missing) . "\n";
    }

    echo "\n" . ($apply ? "SELESAI. Buka Katalog dan tekan Ctrl+Shift+R.\n" : "CHECK ONLY: belum ada perubahan. Export database dulu, lalu jalankan --apply.\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "\nERROR " . get_class($e) . ': ' . $e->getMessage() . "\n");
    fwrite(STDERR, "Langkah yang sudah [DONE] tetap tersimpan; jalankan --check untuk melihat sisa.\n");
    exit(1);
}
