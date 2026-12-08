<?php
declare(strict_types=1);

/**
 * Nggunung.id V2 | Fase 5A - integrasi MariaDB terisolasi dengan jam simulasi.
 * TIDAK memakai database nggunung_v2_clean untuk INSERT/UPDATE/DELETE.
 * TIDAK mengubah jam Windows/MySQL, route, atau kode produksi.
 *
 * php tests/phase5a-isolated-integration.php check
 * php tests/phase5a-isolated-integration.php run --isolated
 *
 * Membuat database BARU dengan nama unik. Database uji sengaja tidak dihapus
 * otomatis agar dapat diaudit di phpMyAdmin. Hapus secara manual sesudah audit.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
error_reporting(E_ALL);
ini_set('display_errors', 'stderr');

$root = dirname(__DIR__);
$mode = $argv[1] ?? '';
if (!in_array($mode, ['check', 'run'], true) || ($mode === 'run' && ($argv[2] ?? '') !== '--isolated')) {
    fwrite(STDERR, "Pemakaian:\n  php tests/phase5a-isolated-integration.php check\n  php tests/phase5a-isolated-integration.php run --isolated\n");
    exit(2);
}

function fail5a(string $message): never
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}
function ok5a(bool $ok, string $label): void
{
    global $countPass, $countFail;
    $countPass = ($countPass ?? 0) + (int) $ok;
    $countFail = ($countFail ?? 0) + (int) !$ok;
    echo ($ok ? 'PASS' : 'FAIL') . ': ' . $label . "\n";
}
function value5a(PDO $db, string $sql, array $params = []): mixed
{
    $q = $db->prepare($sql);
    $q->execute($params);
    return $q->fetchColumn();
}
function setClock5a(PDO $db, string $utc): void
{
    if (!preg_match('/^2026-12-\d{2} \d{2}:\d{2}:\d{2}$/D', $utc)) {
        fail5a('Jam simulasi harus tanggal uji pada Desember 2026.');
    }
    $q = $db->prepare('SET @phase5a_test_clock = ?');
    $q->execute([$utc]);
    $received = (string) $db->query('SELECT CAST(@phase5a_test_clock AS DATETIME)')->fetchColumn();
    if ($received !== $utc) fail5a('Jam simulasi gagal dipasang ke sesi database uji.');
    echo "  Waktu simulasi UTC: {$utc}\n";
}
function addBooking5a(PDO $db, int $userId, int $productId, int $inventoryId, string $code): array
{
    $q = $db->prepare("INSERT INTO bookings
        (booking_code,user_id,product_id,quantity,start_date,end_date,duration_days,
         daily_price_snapshot,total_price,status,payment_status,payment_expires_at,
         return_due_at,grace_deadline_at)
        VALUES (?,?,?,2,'2026-12-05','2026-12-07',3,10000,60000,'confirmed','paid',NULL,
                '2026-12-07 10:00:00','2026-12-07 11:00:00')");
    $q->execute([$code, $userId, $productId]);
    $bookingId = (int) $db->lastInsertId();
    $q = $db->prepare("INSERT INTO booking_allocations
        (booking_id,inventory_id,allocation_role,units_per_booking_unit,allocated_units,start_date,end_date)
        VALUES (?,?,'primary',1,2,'2026-12-05','2026-12-07')");
    $q->execute([$bookingId, $inventoryId]);
    return [$bookingId, (int) $db->lastInsertId()];
}

// Guard terhadap instalasi di folder lain atau schema yang tak cocok.
foreach ([
    'config/database.php',
    'database/migrations/001_existing_schema.sql',
    'app/Models/RentalOperations.php',
    'app/Services/OperationalRules.php',
    'tests/support/phase5a-test-database.php',
] as $relative) {
    if (!is_file($root . '/' . $relative)) fail5a('File tidak ditemukan: ' . $relative);
}
if (!extension_loaded('pdo_mysql')) fail5a('Ekstensi PHP pdo_mysql belum aktif. Gunakan PHP XAMPP.');
$config = require $root . '/config/database.php';
if (!is_array($config) || ($config['database'] ?? '') !== 'nggunung_v2_clean') {
    fail5a('Konfigurasi sumber harus nggunung_v2_clean. Tidak melakukan apa pun.');
}
$host = (string) ($config['host'] ?? '');
$port = (int) ($config['port'] ?? 0);
if (!in_array($host, ['127.0.0.1', 'localhost'], true) || $port < 1 || $port > 65535) {
    fail5a('Hanya MySQL/MariaDB di komputer lokal yang diizinkan.');
}
$schema = file_get_contents($root . '/database/migrations/001_existing_schema.sql');
if (!is_string($schema) || !str_contains($schema, 'CREATE TABLE `booking_returns`') ||
    !str_contains($schema, 'CREATE TABLE `maintenance_records`')) {
    fail5a('Schema 18 tabel Fase 5A tidak sesuai dengan referensi yang diperlukan.');
}
// Validasi seluruh perintah SQL SEBELUM membuat database uji.
// Mengabaikan komentar, tetapi tidak pernah mengabaikan perintah SQL yang tidak dikenal.
$cleanSchema = preg_replace('/^\\xEF\\xBB\\xBF/', '', $schema);
if (!is_string($cleanSchema)) fail5a('Gagal menormalisasi BOM skema.');
$cleanSchema = preg_replace('~/\\*.*?\\*/~s', '', $cleanSchema);
if (!is_string($cleanSchema)) fail5a('Gagal membersihkan komentar blok skema.');
$cleanSchema = preg_replace('/^[\\t ]*(?:--|#)[^\\r\\n]*(?:\\r?\\n|$)/m', '', $cleanSchema);
if (!is_string($cleanSchema)) fail5a('Gagal membersihkan komentar baris skema.');
// Source SQL dapat menyebut nama database LAMA (alat_camping_clean) atau
// blueprint V2 (nggunung_v2_clean). KEDUA directive diabaikan total:
// perintah tersebut tidak pernah dieksekusi, dan hanya database uji acak
// yang dibuat di blok `run` di bawah. Nama di luar dua sumber dikenal DITOLAK.
// CREATE DATABASE dan USE wajib menyebut sumber YANG SAMA.
$allowedSourceNames = ['nggunung_v2_clean', 'alat_camping_clean'];
$expectedTables = [
    'users', 'categories', 'products', 'product_images', 'inventory',
    'package_components', 'bookings', 'booking_contacts',
    'booking_allocations', 'booking_code_sequences', 'cancellation_requests',
    'booking_events', 'return_appointments', 'booking_returns',
    'booking_return_items', 'maintenance_records', 'inventory_movements',
    'articles',
];
// Nama tabel dijabarkan dari referensi skema Fase 5A: bila skema lokal
// berbeda, jangan mengarang/mengubah struktur. Tampilkan kesalahannya.
$ddlCount = 0;
$skippedCreate = 0;
$skippedUse = 0;
$createSource = null;
$useSource = null;
$seenTables = [];
$schemaStatements = [];
foreach (explode(';', $cleanSchema) as $index => $statement) {
    $statement = trim($statement);
    if ($statement === '') continue;
    if (preg_match('/^CREATE\s+DATABASE\s+`([a-z0-9_]+)`\s+CHARACTER\s+SET\s+utf8mb4\s+COLLATE\s+utf8mb4_unicode_ci\s*$/i', $statement, $m)) {
        $name = strtolower($m[1]);
        if (!in_array($name, $allowedSourceNames, true)) {
            fail5a('CREATE DATABASE di skema menyebut nama yang tidak dikenal: ' . $name);
        }
        ++$skippedCreate;
        $createSource = $name;
        continue; // tidak dieksekusi di database mana pun
    }
    if (preg_match('/^USE\s+`([a-z0-9_]+)`\s*$/i', $statement, $m)) {
        $name = strtolower($m[1]);
        if (!in_array($name, $allowedSourceNames, true)) {
            fail5a('USE di skema menyebut nama yang tidak dikenal: ' . $name);
        }
        ++$skippedUse;
        $useSource = $name;
        continue; // tidak dieksekusi di database mana pun
    }
    if (preg_match('/^SET\s+NAMES\s+utf8mb4\s+COLLATE\s+utf8mb4_unicode_ci\s*$/i', $statement)
        || preg_match('/^SET\s+time_zone\s*=\s*[\']\+00:00[\']\s*$/i', $statement)) {
        $schemaStatements[] = $statement;
        continue;
    }
    if (!preg_match('/^CREATE\s+TABLE\s+`([a-z_]+)`\s*\(/i', $statement, $m)) {
        $preview = preg_replace('/\s+/', ' ', substr($statement, 0, 180));
        fail5a('SQL skema di luar allowlist (pernyataan #' . ($index + 1) . '): ' . $preview . '. Import dibatalkan SEBELUM membuat database uji.');
    }
    $tableName = strtolower($m[1]);
    if (!in_array($tableName, $expectedTables, true) || isset($seenTables[$tableName])) {
        fail5a('Nama tabel skema asing atau duplikat: ' . $tableName . '. Import dibatalkan.');
    }
    // Tidak boleh ada `database`.`tabel` yang dapat mengarahkan DDL/FK
    // keluar dari database uji, bahkan jika nama database tampak dikenal.
    if (preg_match('/`[a-z0-9_]+`\s*\.\s*`[a-z0-9_]+`/i', $statement)) {
        fail5a('Skema memakai nama tabel dengan prefix database di ' . $tableName . '; import dibatalkan.');
    }
    $seenTables[$tableName] = true;
    $schemaStatements[] = $statement;
    ++$ddlCount;
}
$missingTables = array_values(array_diff($expectedTables, array_keys($seenTables)));
if ($ddlCount !== 18 || $skippedCreate !== 1 || $skippedUse !== 1 ||
    $createSource === null || $createSource !== $useSource || $missingTables !== []) {
    fail5a('Skema tidak cocok: ' . $ddlCount . ' tabel; CREATE DATABASE=' . $skippedCreate .
        '; USE=' . $skippedUse . '; sumber=' . ($createSource ?? '-') . '/' . ($useSource ?? '-') .
        '; tabel belum ada=' . implode(',', $missingTables) . '. Tidak ada database uji dibuat.');
}
echo 'Source database pada file SQL: ' . $createSource . " (CREATE DATABASE dan USE diabaikan)\n";

$modelSource = file_get_contents($root . '/app/Models/RentalOperations.php');
if (!is_string($modelSource) || substr_count($modelSource, 'UTC_TIMESTAMP()') !== 5 ||
    !str_contains($modelSource, 'FOR UPDATE') || !str_contains($modelSource, 'READ COMMITTED')) {
    fail5a('Source RentalOperations berbeda dari patch Fase 5A yang diuji; hentikan agar simulasi tidak salah.');
}
try {
    $server = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4',
        (string) ($config['username'] ?? ''), (string) ($config['password'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );
    $server->exec("SET time_zone = '+00:00'");
    $version = (string) $server->query('SELECT VERSION()')->fetchColumn();
    echo "MariaDB/MySQL: {$version}\n";
    echo "Koneksi: {$host}:{$port}\n";
    echo "Source: {$root}\n";
    echo "Mode: {$mode}\n";
    if ($mode === 'check') {
        echo "PASS: preflight read-only; skema 18 tabel tervalidasi; database produksi tidak diubah.\n";
        echo "Lanjutkan dengan: C:\\xampp\\php\\php.exe tests\\phase5a-isolated-integration.php run --isolated\n";
        exit(0);
    }

    // Database baru acak; DDL di database ini saja. Tidak ada DROP.
    $testName = 'nggunung_v2_f5a_test_' . bin2hex(random_bytes(5));
    if (!preg_match('/^nggunung_v2_f5a_test_[a-f0-9]{10}$/D', $testName)) fail5a('Nama database test tidak valid.');
    $server->exec('CREATE DATABASE `' . $testName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $server->exec('USE `' . $testName . '`');
    echo "DATABASE UJI (BUKAN PRODUKSI): {$testName}\n";

    // Semua perintah telah diverifikasi pada preflight sebelum CREATE DATABASE.
    foreach ($schemaStatements as $statement) {
        $server->exec($statement);
    }
    echo "PASS: 18 tabel dibuat HANYA pada {$testName}\n";

    // Data seluruhnya sintetis dan hanya pada database uji; tanpa mengambil record user asli.
    $pw = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);
    $userInsert = $server->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)');
    $userInsert->execute(['TEST 5A Staff', 'staff-f5a-' . bin2hex(random_bytes(3)) . '@example.invalid', $pw, 'staff']);
    $staffId = (int) $server->lastInsertId();
    $userInsert->execute(['TEST 5A User', 'user-f5a-' . bin2hex(random_bytes(3)) . '@example.invalid', $pw, 'user']);
    $userId = (int) $server->lastInsertId();
    $server->exec("INSERT INTO products(product_type,stock_mode,name,slug,daily_price,status)
        VALUES('item','direct','Handuk TEST Fase 5A','handuk-test-fase-5a',10000,'active')");
    $productId = (int) $server->lastInsertId();
    $ins = $server->prepare('INSERT INTO inventory(product_id,total_units,maintenance_units) VALUES(?,10,0)');
    $ins->execute([$productId]);
    $inventoryId = (int) $server->lastInsertId();
    [$bookingOne, $allocationOne] = addBooking5a($server, $userId, $productId, $inventoryId, 'NGG-20261201-9001');
    [$bookingTwo, $allocationTwo] = addBooking5a($server, $userId, $productId, $inventoryId, 'NGG-20261201-9002');

    // Memuat service ASLI, model ASLI dengan SATU-SATUNYA perubahan test-only:
    // fungsi UTC_TIMESTAMP() SQL diganti pembacaan variabel clock sesi DB test.
    // File produksi tidak diubah; versi sementara di luar direktori proyek.
    require_once $root . '/tests/support/phase5a-test-database.php';
    require_once $root . '/app/Services/OperationalRules.php';
    $generated = str_replace('UTC_TIMESTAMP()', 'CAST(@phase5a_test_clock AS DATETIME)', $modelSource);
    $temporaryFile = tempnam(sys_get_temp_dir(), 'ngg_f5a_');
    if ($temporaryFile === false || file_put_contents($temporaryFile, $generated) !== strlen($generated)) {
        fail5a('Gagal membuat salinan model test di temp OS.');
    }
    try {
        require_once $temporaryFile;
    } finally {
        @unlink($temporaryFile);
    }
    \App\Core\Database::setIsolatedConnection($server);

    // Menggunakan model produksi secara langsung, bukan SQL reimplementasi.
    $operation = \App\Models\RentalOperations::class;
    echo "\n--- Pengambilan booking test 1 ---\n";
    setClock5a($server, '2026-12-01 02:00:00'); // 09.00 WIB, terlalu awal
    ok5a($operation::pickup($bookingOne, $staffId) === 'outside_pickup_window', 'Pengambilan sebelum tanggal sewa ditolak');
    ok5a(value5a($server, 'SELECT status FROM bookings WHERE id=?', [$bookingOne]) === 'confirmed', 'Booking tidak berubah setelah penolakan');
    setClock5a($server, '2026-12-05 02:00:00'); // 09.00 WIB
    ok5a($operation::pickup($bookingOne, $staffId) === 'picked_up', 'Pengambilan sah berhasil, menjadi ongoing');
    ok5a(value5a($server, 'SELECT status FROM bookings WHERE id=?', [$bookingOne]) === 'ongoing', 'Status ongoing tersimpan');
    ok5a(value5a($server, 'SELECT released_at FROM booking_allocations WHERE id=?', [$allocationOne]) === null, 'Alokasi tetap ditahan saat pickup');
    ok5a($operation::pickup($bookingOne, $staffId) === 'already_picked_up', 'Klik ulang pickup tidak menggandakan transaksi');
    ok5a((int) value5a($server, "SELECT COUNT(*) FROM booking_events WHERE booking_id=? AND event_type='equipment_picked_up'", [$bookingOne]) === 1, 'Event pickup tepat satu');

    echo "\n--- Pengembalian khusus dan alat rusak ---\n";
    setClock5a($server, '2026-12-07 10:30:00'); // 17.30 WIB
    ok5a($operation::receive($bookingOne, $staffId, [], [], 'Test tanpa janji') === 'outside_return_window', 'Pukul 17.30 tanpa janji ditolak');
    ok5a((int) value5a($server, 'SELECT COUNT(*) FROM booking_returns WHERE booking_id=?', [$bookingOne]) === 0, 'Penolakan pengembalian tidak menulis data');
    setClock5a($server, '2026-12-07 09:00:00'); // 16.00 WIB
    ok5a($operation::specialAppointment($bookingOne, $staffId, '17:30', 'Pengembalian dijanjikan pukul 17.30 WIB') === 'scheduled', 'Janji khusus berhasil dicatat');
    ok5a($operation::specialAppointment($bookingOne, $staffId, '17:30', 'Pengembalian dijanjikan pukul 17.30 WIB') === 'already_scheduled', 'Janji kedua tidak dibuat');
    setClock5a($server, '2026-12-07 10:30:00');
    ok5a($operation::receive($bookingOne, $staffId, [$allocationOne => '1'], [$allocationOne => 'Jahitan robek pada satu unit'], 'Dua unit kembali, satu memerlukan perawatan') === 'completed', 'Pengembalian penuh 17.30 WIB dengan janji berhasil');
    ok5a(value5a($server, 'SELECT status FROM bookings WHERE id=?', [$bookingOne]) === 'completed', 'Booking menjadi completed');
    ok5a((int) value5a($server, 'SELECT returned_units FROM booking_return_items WHERE booking_allocation_id=?', [$allocationOne]) === 2, 'Seluruh 2 unit dikembalikan');
    ok5a((int) value5a($server, 'SELECT damaged_units FROM booking_return_items WHERE booking_allocation_id=?', [$allocationOne]) === 1, 'Satu unit rusak tercatat');
    ok5a((int) value5a($server, 'SELECT maintenance_units FROM inventory WHERE id=?', [$inventoryId]) === 1, 'Stok perawatan bertambah tepat satu');
    ok5a((int) value5a($server, 'SELECT COUNT(*) FROM maintenance_records WHERE inventory_id=?', [$inventoryId]) === 1, 'Satu maintenance record dibuat');
    ok5a((int) value5a($server, 'SELECT COUNT(*) FROM inventory_movements WHERE inventory_id=? AND movement_type=?', [$inventoryId, 'maintenance_opened']) === 1, 'Pergerakan inventaris dicatat');
    ok5a(value5a($server, 'SELECT released_at FROM booking_allocations WHERE id=?', [$allocationOne]) !== null, 'Alokasi dilepas setelah return');
    ok5a(value5a($server, 'SELECT status FROM return_appointments WHERE booking_id=?', [$bookingOne]) === 'fulfilled', 'Janji khusus ditandai fulfilled');
    ok5a((int) value5a($server, "SELECT COUNT(*) FROM booking_events WHERE booking_id=? AND event_type='equipment_returned'", [$bookingOne]) === 1, 'Event pengembalian tepat satu');
    ok5a($operation::receive($bookingOne, $staffId, [], [], 'Tes ulang') === 'already_completed', 'Return ulang idempotent');
    ok5a((int) value5a($server, 'SELECT COUNT(*) FROM booking_returns WHERE booking_id=?', [$bookingOne]) === 1, 'Return ganda tidak tersimpan');

    echo "\n--- Rollback kondisi rusak invalid & return normal booking test 2 ---\n";
    setClock5a($server, '2026-12-05 03:00:00'); // 10.00 WIB
    ok5a($operation::pickup($bookingTwo, $staffId) === 'picked_up', 'Booking kedua diambil secara sah');
    setClock5a($server, '2026-12-07 09:30:00'); // 16.30 WIB
    $rejected = false;
    try {
        $operation::receive($bookingTwo, $staffId, [$allocationTwo => '3'], [$allocationTwo => 'Rusak tiga unit'], 'Harus ditolak');
    } catch (\InvalidArgumentException $e) {
        $rejected = true;
    }
    ok5a($rejected, 'Rusak 3 unit padahal alokasi 2 ditolak oleh model');
    ok5a(value5a($server, 'SELECT status FROM bookings WHERE id=?', [$bookingTwo]) === 'ongoing', 'Rollback mempertahankan ongoing');
    ok5a((int) value5a($server, 'SELECT COUNT(*) FROM booking_returns WHERE booking_id=?', [$bookingTwo]) === 0, 'Rollback tidak mencatat pengembalian parsial');
    ok5a($operation::receive($bookingTwo, $staffId, [$allocationTwo => '0'], [], 'Pengembalian normal semua baik') === 'completed', 'Pengembalian normal tanpa kerusakan berhasil');
    ok5a((int) value5a($server, 'SELECT maintenance_units FROM inventory WHERE id=?', [$inventoryId]) === 1, 'Stok perawatan tidak berubah akibat return normal');
    ok5a((int) value5a($server, 'SELECT COUNT(*) FROM booking_returns') === 2, 'Tepat dua booking return tercatat');
    ok5a((int) value5a($server, 'SELECT COUNT(*) FROM booking_allocations WHERE released_at IS NULL') === 0, 'Tidak ada alokasi tertahan setelah dua return');

    echo "\n--- Ringkasan ---\n";
    echo 'PASS: ' . $countPass . ' | FAIL: ' . $countFail . "\n";
    echo "Database audit: {$testName}\n";
    echo "Perhatian: database uji dibiarkan untuk verifikasi di phpMyAdmin; database asli tidak diubah.\n";
    exit($countFail === 0 ? 0 : 1);
} catch (\Throwable $e) {
    fwrite(STDERR, 'FAIL: ' . $e::class . ': ' . $e->getMessage() . "\n");
    fwrite(STDERR, "Database uji, jika sudah dibuat, tidak dihapus otomatis untuk memudahkan diagnosis.\n");
    exit(1);
}
