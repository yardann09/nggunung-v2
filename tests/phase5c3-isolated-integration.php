<?php
declare(strict_types=1);

/**
 * Nggunung.id V2 — Fase 5C3: integrasi perawatan dan penggantian, MariaDB terisolasi.
 *
 * php tests/phase5c3-isolated-integration.php self-test
 * php tests/phase5c3-isolated-integration.php check
 * php tests/phase5c3-isolated-integration.php run --isolated
 *
 * check dan self-test READ-ONLY. run membuat DB BARU dengan suffix acak,
 * mengimpor 18 tabel dasar + 2 tabel 5C23, menambah data sintetis di sana,
 * dan memanggil model ASLI. TIDAK DROP / ALTER / INSERT ke DB utama.
 * Database uji sengaja tetap ada untuk audit manual di phpMyAdmin.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
error_reporting(E_ALL);
ini_set('display_errors', 'stderr');

$root = dirname(__DIR__);
$mode = $argv[1] ?? '';
if (!in_array($mode, ['self-test', 'check', 'run'], true)
    || ($mode === 'run' && (($argv[2] ?? '') !== '--isolated' || count($argv) !== 3))
    || ($mode !== 'run' && count($argv) !== 2)) {
    fwrite(STDERR, "Pemakaian:\n  php tests/phase5c3-isolated-integration.php self-test\n  php tests/phase5c3-isolated-integration.php check\n  php tests/phase5c3-isolated-integration.php run --isolated\n");
    exit(2);
}

function stop5c3(string $message): never
{
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
}
function test5c3(bool $ok, string $message): void
{
    global $pass5c3, $fail5c3;
    $pass5c3 += (int) $ok;
    $fail5c3 += (int) !$ok;
    echo ($ok ? 'PASS' : 'FAIL') . ': ' . $message . "\n";
}
function must5c3(bool $ok, string $message): void
{
    test5c3($ok, $message);
    if (!$ok) throw new RuntimeException('Prasyarat gagal: ' . $message);
}
function scalar5c3(PDO $db, string $sql, array $params = []): mixed
{
    $q = $db->prepare($sql);
    $q->execute($params);
    return $q->fetchColumn();
}
function rejected5c3(callable $work): bool
{
    try { $work(); return false; }
    catch (InvalidArgumentException $e) { return true; }
}
function clock5c3(PDO $db, string $utc): void
{
    if (!preg_match('/^2026-12-(?:05|07) \d{2}:\d{2}:\d{2}$/D', $utc)) {
        throw new RuntimeException('Tanggal simulasi tidak diizinkan.');
    }
    $q = $db->prepare('SET @phase5a_test_clock = ?');
    $q->execute([$utc]);
    if (scalar5c3($db, 'SELECT CAST(@phase5a_test_clock AS DATETIME)') !== $utc) {
        throw new RuntimeException('Jam uji tidak tersetel.');
    }
}
function addBooking5c3(PDO $db, int $userId, int $productId, int $inventoryId, string $code): array
{
    $q = $db->prepare("INSERT INTO bookings
        (booking_code,user_id,product_id,quantity,start_date,end_date,duration_days,
         daily_price_snapshot,total_price,status,payment_status,payment_expires_at,
         return_due_at,grace_deadline_at)
        VALUES(?,?,?,2,'2026-12-05','2026-12-07',3,10000,60000,'confirmed','paid',NULL,
               '2026-12-07 10:00:00','2026-12-07 11:00:00')");
    $q->execute([$code, $userId, $productId]);
    $bookingId = (int) $db->lastInsertId();
    $q = $db->prepare("INSERT INTO booking_allocations
        (booking_id,inventory_id,allocation_role,units_per_booking_unit,allocated_units,start_date,end_date)
        VALUES(?,?,'primary',1,2,'2026-12-05','2026-12-07')");
    $q->execute([$bookingId, $inventoryId]);
    return [$bookingId, (int) $db->lastInsertId()];
}

/** Hapus komentar SQL sebelum pemisahan ';'; jangan jalankan statement di luar allowlist. */
function statements5c3(string $sql): array
{
    $clean = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    if (!is_string($clean)) throw new RuntimeException('BOM SQL tidak valid.');
    $clean = preg_replace('~/\*.*?\*/~s', '', $clean);
    if (!is_string($clean)) throw new RuntimeException('Komentar blok SQL tidak valid.');
    $clean = preg_replace('/^[\t ]*(?:--|#)[^\r\n]*(?:\r?\n|$)/m', '', $clean);
    if (!is_string($clean)) throw new RuntimeException('Komentar baris SQL tidak valid.');
    $statements = [];
    foreach (explode(';', $clean) as $raw) {
        if (($statement = trim($raw)) !== '') $statements[] = $statement;
    }
    return $statements;
}
function schema5c3(string $file): array
{
    $sql = file_get_contents($file);
    if (!is_string($sql)) throw new RuntimeException('Gagal membaca schema dasar.');
    $allowedSources = ['nggunung_v2_clean','alat_camping_clean'];
    $tables = [
        'users','categories','products','product_images','inventory','package_components',
        'bookings','booking_contacts','booking_allocations','booking_code_sequences',
        'cancellation_requests','booking_events','return_appointments','booking_returns',
        'booking_return_items','maintenance_records','inventory_movements','articles',
    ];
    $seen = [];
    $sourceCreate = null;
    $sourceUse = null;
    $createCount = 0;
    $useCount = 0;
    $safe = [];
    foreach (statements5c3($sql) as $s) {
        if (preg_match('/^CREATE\s+DATABASE\s+`([a-z0-9_]+)`\s+CHARACTER\s+SET\s+utf8mb4\s+COLLATE\s+utf8mb4_unicode_ci$/i', $s, $m)) {
            $sourceCreate = strtolower($m[1]); ++$createCount;
            if (!in_array($sourceCreate, $allowedSources, true)) throw new RuntimeException('Sumber CREATE DATABASE tidak diizinkan.');
            continue; // selalu diabaikan
        }
        if (preg_match('/^USE\s+`([a-z0-9_]+)`$/i', $s, $m)) {
            $sourceUse = strtolower($m[1]); ++$useCount;
            if (!in_array($sourceUse, $allowedSources, true)) throw new RuntimeException('Sumber USE tidak diizinkan.');
            continue; // selalu diabaikan
        }
        if (preg_match('/^SET\s+NAMES\s+utf8mb4\s+COLLATE\s+utf8mb4_unicode_ci$/i', $s)
            || preg_match('/^SET\s+time_zone\s*=\s*\'\+00:00\'$/i', $s)) {
            $safe[] = $s;
            continue;
        }
        if (!preg_match('/^CREATE\s+TABLE\s+`([a-z_]+)`\s*\(/i', $s, $m)) {
            throw new RuntimeException('Perintah tidak diizinkan dalam schema dasar: ' . substr($s, 0, 100));
        }
        $t = strtolower($m[1]);
        if (!in_array($t, $tables, true) || isset($seen[$t])) throw new RuntimeException('Tabel skema dasar asing atau duplikat: ' . $t);
        if (preg_match('/`[a-z0-9_]+`\s*\.\s*`[a-z0-9_]+`/i', $s)) throw new RuntimeException('Qualified table tidak diizinkan: ' . $t);
        if (!preg_match('/\)\s*ENGINE=InnoDB\b/i', $s)) throw new RuntimeException('Tabel dasar bukan InnoDB: ' . $t);
        $seen[$t] = true;
        $safe[] = $s;
    }
    if (count($seen) !== 18 || count(array_diff($tables, array_keys($seen))) !== 0
        || $createCount !== 1 || $useCount !== 1 || $sourceCreate !== $sourceUse) {
        throw new RuntimeException('Skema dasar 18 tabel tidak valid.');
    }
    return $safe;
}
function migration5c3(string $file): array
{
    $sql = file_get_contents($file);
    if (!is_string($sql)) throw new RuntimeException('Gagal membaca migrasi 5C23.');
    $expected = ['staff_audit_logs','replacement_cases'];
    $seen = [];
    foreach (statements5c3($sql) as $s) {
        if (!preg_match('/^CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`(staff_audit_logs|replacement_cases)`\s*\(/i', $s, $m)) {
            throw new RuntimeException('Perintah migrasi di luar allowlist: ' . substr($s, 0, 100));
        }
        $t = strtolower($m[1]);
        if (isset($seen[$t]) || preg_match('/`[a-z0-9_]+`\s*\.\s*`[a-z0-9_]+`/i', $s)) {
            throw new RuntimeException('Duplikat atau prefix database pada: ' . $t);
        }
        if (!preg_match('/\)\s*ENGINE=InnoDB\b/i', $s) || !str_contains($s, 'FOREIGN KEY')) {
            throw new RuntimeException('Struktur tabel tambahan tidak sesuai: ' . $t);
        }
        $seen[$t] = $s;
    }
    if (array_keys($seen) !== $expected) throw new RuntimeException('Migrasi harus memiliki 2 tabel berurutan.');
    // Validasi kontrak yang digunakan model agar mismatch tidak menampilkan PASS palsu.
    foreach (['maintenance_record_id','quantity','status','created_by_user_id','closed_by_user_id'] as $column) {
        if (!str_contains($seen['replacement_cases'], '`' . $column . '`')) throw new RuntimeException('Kolom penggantian hilang: ' . $column);
    }
    if (!str_contains($seen['staff_audit_logs'], 'actor_user_id')) throw new RuntimeException('Kolom audit hilang.');
    return array_values($seen);
}

$pass5c3 = 0;
$fail5c3 = 0;
$basePaths = [
    'config/database.php',
    'database/migrations/001_existing_schema.sql',
    'database/migrations/005_phase5c23.sql',
    'app/Models/RentalOperations.php',
    'app/Services/OperationalRules.php',
    'app/Models/MaintenanceManager.php',
    'app/Models/StaffAudit.php',
    'app/Services/MaintenanceRules.php',
    'app/Services/AccountRules.php',
    'tests/support/phase5c3-test-database.php',
];
foreach ($basePaths as $relative) {
    if (!is_file($root . '/' . $relative)) stop5c3('File belum ada: ' . $relative);
}
try {
    $base = schema5c3($root . '/database/migrations/001_existing_schema.sql');
    $extra = migration5c3($root . '/database/migrations/005_phase5c23.sql');
    $rentalSource = file_get_contents($root . '/app/Models/RentalOperations.php');
    $maintSource = file_get_contents($root . '/app/Models/MaintenanceManager.php');
    $auditSource = file_get_contents($root . '/app/Models/StaffAudit.php');
    if (!is_string($rentalSource) || substr_count($rentalSource, 'UTC_TIMESTAMP()') !== 5
        || !str_contains($rentalSource, 'READ COMMITTED') || !str_contains($rentalSource, 'FOR UPDATE')) {
        throw new RuntimeException('RentalOperations berubah; penyesuaian jam simulasi belum aman.');
    }
    if (!is_string($maintSource) || !str_contains($maintSource, 'READ COMMITTED')
        || !str_contains($maintSource, 'FOR UPDATE')
        || !str_contains($maintSource, 'requestReplacement')
        || !str_contains($maintSource, 'closeReplacement')
        || !str_contains($maintSource, 'StaffAudit::record')) {
        throw new RuntimeException('MaintenanceManager berbeda dari versi yang diperiksa.');
    }
    if (!is_string($auditSource) || !str_contains($auditSource, 'replacement_received')
        || !str_contains($auditSource, 'maintenance_resolved')) {
        throw new RuntimeException('StaffAudit tidak sesuai kontrak Fase 5C3.');
    }
    if ($mode === 'self-test') {
        // Parser harus menolak SQL merusak / mengarah ke luar, tanpa koneksi DB.
        $bad = "-- komentar; aman\nDROP TABLE `users`;";
        $cleaned = statements5c3($bad);
        must5c3(count($base) === 20, 'Schema dasar 18 tabel + 2 SET siap');
        must5c3(count($extra) === 2, 'Migrasi tambahan tepat 2 tabel');
        must5c3(count($cleaned) === 1 && str_starts_with($cleaned[0], 'DROP'), 'Parser membuang komentar sebelum split');
        $invalid = false;
        $tmp = tempnam(sys_get_temp_dir(), 'ngg_sql_');
        if ($tmp === false) throw new RuntimeException('File temp untuk self-test gagal.');
        try {
            file_put_contents($tmp, "DROP TABLE `users`;");
            try { migration5c3($tmp); } catch (RuntimeException $e) { $invalid = true; }
        } finally { @unlink($tmp); }
        must5c3($invalid, 'Migration allowlist menolak DROP TABLE');
        echo "PASS: self-test read-only; tidak mengakses database.\n";
        exit(0);
    }
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('pdo_mysql belum aktif. Gunakan PHP XAMPP.');
    $config = require $root . '/config/database.php';
    if (!is_array($config) || ($config['database'] ?? '') !== 'nggunung_v2_clean') {
        throw new RuntimeException('Nama database konfigurasi tidak cocok dengan V2.');
    }
    $host = (string) ($config['host'] ?? '');
    $port = (int) ($config['port'] ?? 0);
    if (!in_array($host, ['127.0.0.1', 'localhost'], true) || $port < 1 || $port > 65535) {
        throw new RuntimeException('Hanya MariaDB lokal yang diizinkan.');
    }
    $db = new PDO('mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4',
        (string) ($config['username'] ?? ''), (string) ($config['password'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    $db->exec("SET time_zone = '+00:00'");
    echo 'MariaDB/MySQL: ' . scalar5c3($db, 'SELECT VERSION()') . "\n";
    echo "Sumber konfigurasi: {$config['database']}\n";
    echo "Mode: {$mode}\n";
    if ($mode === 'check') {
        echo "PASS: preflight read-only; 18 tabel dasar + 2 tabel tambahan tervalidasi.\n";
        echo "Database utama tidak diubah. Untuk uji: php tests/phase5c3-isolated-integration.php run --isolated\n";
        exit(0);
    }

    // HANYA database kosong baru, tidak pernah membuka tabel produksinya.
    $testName = 'nggunung_v2_f5c3_test_' . bin2hex(random_bytes(6));
    if (preg_match('/^nggunung_v2_f5c3_test_[a-f0-9]{12}$/D', $testName) !== 1) {
        throw new RuntimeException('Penamaan DB isolasi tidak valid.');
    }
    $db->exec('CREATE DATABASE `' . $testName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $db->exec('USE `' . $testName . '`');
    if ((string) scalar5c3($db, 'SELECT DATABASE()') !== $testName) {
        throw new RuntimeException('Koneksi bukan DB yang baru dibuat.');
    }
    echo "DATABASE UJI BARU: {$testName}\n";
    foreach (array_merge($base, $extra) as $sql) {
        $db->exec($sql);
    }
    must5c3((int) scalar5c3($db, 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE=\'BASE TABLE\'') === 20,
        '20 tabel dibuat pada DB terisolasi');
    must5c3((int) scalar5c3($db, 'SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL') === 34,
        '34 foreign key dibuat pada DB terisolasi');

    $passhash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $insUser = $db->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)');
    $insUser->execute(['TEST 5C3 Staff', 'staff-' . bin2hex(random_bytes(4)) . '@example.invalid', $passhash, 'staff']);
    $staff = (int) $db->lastInsertId();
    $insUser->execute(['TEST 5C3 Penyewa', 'user-' . bin2hex(random_bytes(4)) . '@example.invalid', $passhash, 'user']);
    $user = (int) $db->lastInsertId();
    $db->exec("INSERT INTO products(product_type,stock_mode,name,slug,daily_price,status) VALUES('item','direct','Handuk TEST 5C3','handuk-test-5c3',10000,'active')");
    $product = (int) $db->lastInsertId();
    $q = $db->prepare('INSERT INTO inventory(product_id,total_units,maintenance_units) VALUES(?,10,0)');
    $q->execute([$product]);
    $inventory = (int) $db->lastInsertId();
    [$book1, $alloc1] = addBooking5c3($db, $user, $product, $inventory, 'NGG-20261205-9301');
    [$book2, $alloc2] = addBooking5c3($db, $user, $product, $inventory, 'NGG-20261205-9302');

    // Kelas Database versi test mengunci koneksi DB; model aplikasi ASLI dipanggil.
    require_once $root . '/tests/support/phase5c3-test-database.php';
    require_once $root . '/app/Services/AccountRules.php';
    require_once $root . '/app/Services/MaintenanceRules.php';
    require_once $root . '/app/Services/OperationalRules.php';
    require_once $root . '/app/Models/StaffAudit.php';
    require_once $root . '/app/Models/MaintenanceManager.php';
    $temporarySource = str_replace('UTC_TIMESTAMP()', 'CAST(@phase5a_test_clock AS DATETIME)', $rentalSource);
    $tempFile = tempnam(sys_get_temp_dir(), 'ngg_f5c3_');
    if ($tempFile === false || file_put_contents($tempFile, $temporarySource) !== strlen($temporarySource)) {
        throw new RuntimeException('Tidak dapat membuat salinan model RentalOperations di lokasi temp OS.');
    }
    try { require_once $tempFile; } finally { @unlink($tempFile); }
    \App\Core\Database::setIsolatedConnection($db);
    $rental = \App\Models\RentalOperations::class;
    $maintenance = \App\Models\MaintenanceManager::class;

    echo "\n--- Alur pengembalian rusak (model produksi) ---\n";
    clock5c3($db, '2026-12-05 02:00:00');
    must5c3($rental::pickup($book1, $staff) === 'picked_up', 'Booking pertama diambil sah');
    clock5c3($db, '2026-12-07 09:00:00');
    must5c3($rental::receive($book1, $staff, [$alloc1 => '1'], [$alloc1 => 'Jahitan alat robek saat disewa'], 'Dua unit dikembalikan, satu rusak') === 'completed',
        'Return penuh dua unit dengan satu rusak');
    must5c3((int) scalar5c3($db, 'SELECT maintenance_units FROM inventory WHERE id=?', [$inventory]) === 1,
        'Satu unit masuk ke stok perawatan');
    must5c3((int) scalar5c3($db, 'SELECT damaged_units FROM booking_return_items WHERE booking_allocation_id=?', [$alloc1]) === 1,
        'Kondisi satu unit rusak dicatat');
    $maintenanceId = (int) scalar5c3($db, 'SELECT id FROM maintenance_records WHERE inventory_id=? ORDER BY id LIMIT 1', [$inventory]);
    must5c3($maintenanceId > 0, 'Maintenance record terbentuk');
    must5c3(count($maintenance::listing()) === 1, 'Daftar perawatan memuat catatan rusak');

    echo "\n--- Penggantian dan validasi ---\n";
    $note = 'Permintaan penggantian satu alat yang rusak.';
    must5c3(rejected5c3(static fn() => $maintenance::requestReplacement($maintenanceId, $staff, 'singkat')),
        'Catatan terlalu pendek ditolak');
    must5c3(rejected5c3(static fn() => $maintenance::requestReplacement(999999, $staff, $note)),
        'ID perawatan tak dikenal ditolak');
    must5c3((int) scalar5c3($db, 'SELECT COUNT(*) FROM replacement_cases') === 0,
        'Tidak ada kasus penggantian dari permintaan gagal');
    must5c3($maintenance::requestReplacement($maintenanceId, $staff, $note) === 'requested',
        'Kewajiban penggantian dibuat');
    $caseId = (int) scalar5c3($db, 'SELECT id FROM replacement_cases WHERE maintenance_record_id=?', [$maintenanceId]);
    must5c3($caseId > 0, 'Kasus terkait maintenance yang benar');
    must5c3(rejected5c3(static fn() => $maintenance::requestReplacement($maintenanceId, $staff, $note)),
        'Permintaan penggantian ganda ditolak');
    must5c3(rejected5c3(static fn() => $maintenance::resolve($maintenanceId, $staff, 'Alat telah selesai diperiksa')),
        'Perawatan tak boleh selesai saat penggantian requested');
    must5c3((int) scalar5c3($db, 'SELECT maintenance_units FROM inventory WHERE id=?', [$inventory]) === 1,
        'Rollback menjaga stok tetap 1 saat resolve ditolak');
    must5c3(scalar5c3($db, 'SELECT status FROM maintenance_records WHERE id=?', [$maintenanceId]) === 'open',
        'Rollback menjaga maintenance open');
    must5c3(rejected5c3(static fn() => $maintenance::closeReplacement($caseId, $staff, 'invalid', 'Keputusan tidak valid')),
        'Status penggantian di luar allowlist ditolak');
    must5c3($maintenance::closeReplacement($caseId, $staff, 'received', 'Unit pengganti diterima, masih harus inspeksi') === 'received',
        'Penerimaan pengganti tercatat');
    must5c3((int) scalar5c3($db, 'SELECT maintenance_units FROM inventory WHERE id=?', [$inventory]) === 1,
        'Pengganti diterima tidak otomatis melepaskan stok perawatan');
    must5c3(scalar5c3($db, 'SELECT status FROM maintenance_records WHERE id=?', [$maintenanceId]) === 'open',
        'Penerimaan pengganti tidak otomatis menyelesaikan perawatan');
    must5c3($maintenance::closeReplacement($caseId, $staff, 'received', 'Klik ulang tidak berpengaruh') === 'already_closed',
        'Penerimaan ulang idempotent');
    must5c3((int) scalar5c3($db, "SELECT COUNT(*) FROM staff_audit_logs WHERE action='replacement_received' AND target_id=?", [$caseId]) === 1,
        'Penerimaan pengganti diaudit tepat satu kali');
    must5c3($maintenance::resolve($maintenanceId, $staff, 'Unit telah diperiksa secara fisik dan layak sewa') === 'resolved',
        'Perawatan selesai setelah pemeriksaan kelayakan');
    must5c3((int) scalar5c3($db, 'SELECT maintenance_units FROM inventory WHERE id=?', [$inventory]) === 0,
        'Unit perawatan kembali tersedia');
    must5c3($maintenance::resolve($maintenanceId, $staff, 'Ulang tidak boleh mengubah stok') === 'already_resolved',
        'Penyelesaian ulang idempotent');
    must5c3((int) scalar5c3($db, "SELECT COUNT(*) FROM inventory_movements WHERE inventory_id=? AND movement_type='maintenance_resolved'", [$inventory]) === 1,
        'Pergerakan stok penyelesaian hanya satu');
    must5c3((int) scalar5c3($db, "SELECT COUNT(*) FROM staff_audit_logs WHERE action='maintenance_resolved' AND target_id=?", [$maintenanceId]) === 1,
        'Audit penyelesaian hanya satu');
    must5c3(rejected5c3(static fn() => $maintenance::requestReplacement($maintenanceId, $staff, $note)),
        'Tidak bisa membuat penggantian setelah resolved');

    echo "\n--- Kasus pembatalan penggantian dan rollback return invalid ---\n";
    clock5c3($db, '2026-12-05 03:00:00');
    must5c3($rental::pickup($book2, $staff) === 'picked_up', 'Booking kedua diambil');
    clock5c3($db, '2026-12-07 09:30:00');
    must5c3(rejected5c3(static fn() => $rental::receive($book2, $staff,
        [$alloc2 => '3'], [$alloc2 => 'Tiga unit rusak, padahal dua dialokasikan'], 'Ditolak')),
        'Input 3 rusak dari 2 unit ditolak');
    must5c3((int) scalar5c3($db, 'SELECT COUNT(*) FROM booking_returns WHERE booking_id=?', [$book2]) === 0,
        'Return invalid tidak membuat data');
    must5c3($rental::receive($book2, $staff, [$alloc2 => '1'], [$alloc2 => 'Lapisan robek pada bagian penutup'], 'Pengembalian kedua, satu rusak') === 'completed',
        'Return kedua yang valid berhasil');
    must5c3((int) scalar5c3($db, 'SELECT maintenance_units FROM inventory WHERE id=?', [$inventory]) === 1,
        'Stok perawatan menjadi 1 setelah kerusakan kedua');
    $maintenance2 = (int) scalar5c3($db, 'SELECT id FROM maintenance_records WHERE inventory_id=? ORDER BY id DESC LIMIT 1', [$inventory]);
    must5c3($maintenance::requestReplacement($maintenance2, $staff, 'Penggantian kedua untuk kerusakan unit') === 'requested',
        'Permintaan penggantian kedua tercatat');
    $case2 = (int) scalar5c3($db, 'SELECT id FROM replacement_cases WHERE maintenance_record_id=?', [$maintenance2]);
    must5c3($maintenance::closeReplacement($case2, $staff, 'cancelled', 'Kewajiban batal setelah pemeriksaan teknisi') === 'cancelled',
        'Kewajiban penggantian dibatalkan dengan alasan');
    must5c3((int) scalar5c3($db, 'SELECT maintenance_units FROM inventory WHERE id=?', [$inventory]) === 1,
        'Pembatalan penggantian tidak otomatis mengubah stok');
    must5c3($maintenance::resolve($maintenance2, $staff, 'Kondisi barang telah dipulihkan dan lolos pemeriksaan') === 'resolved',
        'Perawatan setelah kasus cancelled berhasil diselesaikan');
    must5c3((int) scalar5c3($db, 'SELECT maintenance_units FROM inventory WHERE id=?', [$inventory]) === 0,
        'Stok perawatan akhir 0');
    must5c3((int) scalar5c3($db, 'SELECT COUNT(*) FROM replacement_cases') === 2,
        'Tepat dua kasus penggantian berbeda');
    must5c3((int) scalar5c3($db, 'SELECT COUNT(*) FROM staff_audit_logs') === 6,
        'Audit mencatat 6 tindakan penggantian/perawatan yang valid');
    must5c3((int) scalar5c3($db, 'SELECT COUNT(*) FROM inventory_movements WHERE inventory_id=?', [$inventory]) === 4,
        'Tepat 2 pembukaan dan 2 penyelesaian perawatan');
    must5c3((int) scalar5c3($db, 'SELECT COUNT(*) FROM booking_allocations WHERE released_at IS NULL') === 0,
        'Tidak ada alokasi tertahan setelah dua return');
    must5c3(scalar5c3($db, 'SELECT status FROM bookings WHERE id=?', [$book1]) === 'completed'
        && scalar5c3($db, 'SELECT status FROM bookings WHERE id=?', [$book2]) === 'completed',
        'Dua booking selesai tanpa pengembalian parsial');

    echo "\n--- Ringkasan Fase 5C3 ---\n";
    echo "PASS: {$pass5c3} | FAIL: {$fail5c3}\n";
    echo "Database audit: {$testName}\n";
    echo "Database uji ditinggalkan untuk pengecekan phpMyAdmin; DB utama tidak digunakan untuk DML.\n";
    exit($fail5c3 === 0 ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL: ' . $e::class . ': ' . $e->getMessage() . "\n");
    fwrite(STDERR, "Jika run sudah membuat database uji, database itu tidak dihapus otomatis.\n");
    exit(1);
}
