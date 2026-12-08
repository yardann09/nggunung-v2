<?php
declare(strict_types=1);
/**
 * Nggunung.id V2 — Fase 5D (MODEL-LEVEL E2E, bukan tes browser/HTTP).
 * Self-test dan check baca-saja. Mode run membuat schema BARU acak dan memanggil model aplikasi asli.
 * Tidak melakukan DROP/ALTER/UPDATE/INSERT/DELETE terhadap database utama.
 *
 * php tests/phase5d-isolated-integration.php self-test
 * php tests/phase5d-isolated-integration.php check
 * php tests/phase5d-isolated-integration.php run --isolated
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
error_reporting(E_ALL);
ini_set('display_errors', 'stderr');
$root = dirname(__DIR__);
$mode = $argv[1] ?? '';
if (!in_array($mode, ['self-test','check','run'], true)
    || ($mode === 'run' && (count($argv) !== 3 || $argv[2] !== '--isolated'))
    || ($mode !== 'run' && count($argv) !== 2)) {
    fwrite(STDERR, "Pemakaian:\n php tests/phase5d-isolated-integration.php self-test\n php tests/phase5d-isolated-integration.php check\n php tests/phase5d-isolated-integration.php run --isolated\n");
    exit(2);
}

function report5d(bool $passed, string $message): void
{
    global $pass5d, $fail5d;
    $pass5d += $passed ? 1 : 0;
    $fail5d += $passed ? 0 : 1;
    echo ($passed ? 'PASS' : 'FAIL') . ': ' . $message . "\n";
    if (!$passed) throw new RuntimeException('Pengujian gagal: ' . $message);
}
function val5d(PDO $pdo, string $sql, array $args = []): mixed
{
    $q = $pdo->prepare($sql);
    $q->execute($args);
    return $q->fetchColumn();
}
function row5d(PDO $pdo, string $sql, array $args = []): array
{
    $q=$pdo->prepare($sql); $q->execute($args);
    return $q->fetch(PDO::FETCH_ASSOC) ?: [];
}
function invalid5d(callable $run): bool
{
    try { $run(); return false; }
    catch (InvalidArgumentException $e) { return true; }
}
function eventCount5d(PDO $db, int $bookingId, string $event): int
{
    return (int)val5d($db,'SELECT COUNT(*) FROM booking_events WHERE booking_id=? AND event_type=?',[$bookingId,$event]);
}
function newBooking5d(int $userId,int $product,int $quantity,string $start,string $end): array
{
    return \App\Models\BookingWriter::create($userId,
        ['product_id'=>$product,'qty'=>$quantity,'start'=>$start,'end'=>$end],
        ['contact_name'=>'Penyewa Pengujian 5D','email'=>'penyewa@example.invalid','phone'=>'081234567890']);
}
function rentalClock5d(PDO $db, string $date, string $localClock): void
{
    if (!preg_match('/^\d{4}-\d\d-\d\d$/D',$date) || !preg_match('/^\d\d:\d\d:00$/D',$localClock)) {
        throw new RuntimeException('Jam pengujian tidak sesuai format.');
    }
    $local = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', "$date $localClock", new DateTimeZone('Asia/Jakarta'));
    if (!$local || $local->format('Y-m-d H:i:s') !== "$date $localClock") throw new RuntimeException('Jam uji tidak valid.');
    $utc = $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $stmt = $db->prepare('SET @phase5d_test_clock = ?');
    $stmt->execute([$utc]);
    if (val5d($db,'SELECT CAST(@phase5d_test_clock AS DATETIME)')!==$utc) throw new RuntimeException('Gagal memasang jam model uji.');
}

$pass5d=0;
$fail5d=0;
$testName=null;
$required = [
    'config/database.php',
    'database/migrations/001_existing_schema.sql',
    'database/migrations/005_phase5c23.sql',
    'app/Models/BookingWriter.php', 'app/Models/BookingPayment.php',
    'app/Models/BookingLifecycle.php', 'app/Models/RentalOperations.php',
    'app/Models/CancellationWorkflow.php', 'app/Models/MaintenanceManager.php',
    'app/Models/StaffAudit.php', 'app/Services/BookingRules.php',
    'app/Services/RentalDates.php', 'app/Services/CalendarCapacity.php',
    'app/Services/OperationalRules.php', 'app/Services/MaintenanceRules.php',
    'tests/support/phase5d-schema.php', 'tests/support/phase5d-test-database.php',
];
foreach($required as $rel) {
    if (!is_file($root . '/' . $rel)) {fwrite(STDERR, "FAIL: file belum ada: $rel\n");exit(1);}
}

try {
    require_once $root . '/tests/support/phase5d-schema.php';
    $schema = schema5d($root . '/database/migrations/001_existing_schema.sql');
    $extra = migration5d($root . '/database/migrations/005_phase5c23.sql');
    $rentalSource = file_get_contents($root . '/app/Models/RentalOperations.php');
    $bookingSource = file_get_contents($root . '/app/Models/BookingWriter.php');
    if (!is_string($rentalSource) || substr_count($rentalSource,'UTC_TIMESTAMP()') !== 5
        || !str_contains($rentalSource,'READ COMMITTED') || !str_contains($rentalSource,'FOR UPDATE')) {
        throw new RuntimeException('Model operasional berubah; simulasi waktu harus diperiksa ulang.');
    }
    if (!is_string($bookingSource) || !str_contains($bookingSource,'READ COMMITTED') || !str_contains($bookingSource,'FOR UPDATE')
        || !str_contains($bookingSource,'CalendarCapacity::available')) {
        throw new RuntimeException('Model booking tidak sesuai kontrak yang direview.');
    }
    if ($mode === 'self-test') {
        report5d(count($schema) === 20,'18 tabel dasar + 2 instruksi SET');
        report5d(count($extra) === 2,'2 tabel Fase 5C2-5C3 dari migrasi 005');
        $tmp = tempnam(sys_get_temp_dir(), 'ngg5dsql_');
        if ($tmp === false) throw new RuntimeException('Lokasi file temp tidak tersedia.');
        try {
            file_put_contents($tmp, 'DROP TABLE `users`;');
            $rejected=false;
            try {migration5d($tmp);} catch(RuntimeException $e){$rejected=true;}
            report5d($rejected,'SQL destruktif ditolak oleh allowlist');
        } finally {@unlink($tmp);}
        report5d(!str_contains(implode(' ',array_merge($schema,$extra)), 'DROP TABLE'), 'Tidak ada DROP pada rencana schema');
        echo "Ringkasan self-test: {$pass5d} PASS / {$fail5d} FAIL; database tidak diakses.\n";
        exit(0);
    }
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('pdo_mysql belum aktif; gunakan PHP XAMPP.');
    $config = require $root . '/config/database.php';
    if (!is_array($config) || ($config['database']??null) !== 'nggunung_v2_clean') {
        throw new RuntimeException('Konfigurasi tidak menunjuk V2 clean; hentikan pengujian.');
    }
    $host=(string)($config['host']??''); $port=(int)($config['port']??0);
    if (!in_array($host,['127.0.0.1','localhost'],true) || $port<1 || $port>65535) {
        throw new RuntimeException('Hanya koneksi MariaDB lokal yang diizinkan.');
    }
    $db=new PDO('mysql:host='.$host.';port='.$port.';charset=utf8mb4',
        (string)($config['username']??''),(string)($config['password']??''),[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false,
            PDO::ATTR_TIMEOUT=>5,
        ]);
    $db->exec("SET time_zone = '+00:00'");
    echo 'MariaDB/MySQL: '.val5d($db,'SELECT VERSION()')."\n";
    echo 'Konfigurasi awal: '.$config['database']."; Mode: {$mode}\n";
    if ($mode === 'check') {
        echo "PASS: preflight read-only (skema 20 tabel tervalidasi, koneksi server).\n";
        echo "Lanjut: C:\\xampp\\php\\php.exe tests\\phase5d-isolated-integration.php run --isolated\n";
        exit(0);
    }

    // DDL diizinkan HANYA untuk membuat DB baru dengan nama hasil random_bytes.
    $testName='nggunung_v2_f5d_test_'.bin2hex(random_bytes(6));
    if (!preg_match('/^nggunung_v2_f5d_test_[a-f0-9]{12}$/D',$testName)) throw new RuntimeException('Nama DB uji tidak sah.');
    $db->exec('CREATE DATABASE `'.$testName.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $db->exec('USE `'.$testName.'`');
    if (val5d($db,'SELECT DATABASE()') !== $testName) throw new RuntimeException('Gagal mengunci database uji.');
    echo "DATABASE UJI BARU: {$testName}\n";
    foreach(array_merge($schema,$extra) as $sql) $db->exec($sql);
    report5d((int)val5d($db,"SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")===20,
        '20 tabel baru pada database uji');
    report5d((int)val5d($db,'SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL')===34,
        '34 foreign key terpasang');

    require_once $root . '/tests/support/phase5d-test-database.php';
    // Model dan rule ASLI, tidak mengimpor bootstrap web / config Database produksi.
    foreach([
        'app/Services/RentalDates.php','app/Services/CalendarCapacity.php',
        'app/Services/BookingRules.php','app/Services/OperationalRules.php',
        'app/Services/MaintenanceRules.php',
        'app/Models/BookingLifecycle.php','app/Models/BookingWriter.php',
        'app/Models/BookingPayment.php','app/Models/CancellationWorkflow.php',
        'app/Models/StaffAudit.php','app/Models/MaintenanceManager.php',
    ] as $rel) require_once $root . '/' . $rel;
    // Operasional: hanya pengganti jam pada salinan di memori proses uji, bukan file model asli.
    $patched=str_replace('UTC_TIMESTAMP()', 'CAST(@phase5d_test_clock AS DATETIME)', $rentalSource);
    $tmp=tempnam(sys_get_temp_dir(),'ngg5dmodel_');
    if($tmp===false || file_put_contents($tmp,$patched)!==strlen($patched)) throw new RuntimeException('Gagal menyiapkan model operasional sementara.');
    try {require_once $tmp;} finally {@unlink($tmp);}
    \App\Core\Database::setIsolatedConnection($db);
    $rental=\App\Models\RentalOperations::class;
    $pay=\App\Models\BookingPayment::class;
    $life=\App\Models\BookingLifecycle::class;
    $cancel=\App\Models\CancellationWorkflow::class;
    $maint=\App\Models\MaintenanceManager::class;

    $passhash=password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT);
    $userAdd=$db->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)');
    foreach([['Penyewa A 5D','user'],['Penyewa B 5D','user'],['Staff 5D','staff']] as [$name,$role]) {
        $userAdd->execute([$name, strtolower(str_replace(' ','-',$name)).'@example.invalid', $passhash, $role]);
        $uids[]=(int)$db->lastInsertId();
    }
    [$userId,$otherId,$staffId]=$uids;
    $db->exec("INSERT INTO products(product_type,stock_mode,name,slug,daily_price,status) VALUES ('item','direct','Handuk UJI 5D','handuk-uji-5d',10000,'active')");
    $itemId=(int)$db->lastInsertId();
    $q=$db->prepare('INSERT INTO inventory(product_id,total_units,maintenance_units) VALUES(?,10,0)');$q->execute([$itemId]);
    $invId=(int)$db->lastInsertId();
    $start=(new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')))->modify('+3 days')->format('Y-m-d');
    $end=(new DateTimeImmutable($start))->modify('+2 days')->format('Y-m-d');
    $next=(new DateTimeImmutable($end))->modify('+7 days')->format('Y-m-d');
    $nextEnd=(new DateTimeImmutable($next))->modify('+2 days')->format('Y-m-d');
    $prior=(new DateTimeImmutable($start))->modify('-1 day')->format('Y-m-d');

    echo "\n--- A. Reservasi -> bayar simulasi -> pickup -> return rusak -> perawatan ---\n";
    $first=newBooking5d($userId,$itemId,2,$start,$end);
    $b1=(int)$first['id'];
    report5d($b1>0 && preg_match('/^NGG-\d{8}-\d{4}$/D',$first['code'])===1,'Booking dibuat dengan kode valid');
    $firstState=row5d($db,'SELECT status,payment_status,total_price FROM bookings WHERE id=?',[$b1]);
    report5d(($firstState['status']??null)==='pending' && ($firstState['payment_status']??null)==='unpaid'
        && (int)($firstState['total_price']??-1)===60000,'Status pending/unpaid, 3 hari inklusif x 2 x Rp10.000');
    report5d((int)val5d($db,'SELECT allocated_units FROM booking_allocations WHERE booking_id=?',[$b1])===2,'Pending menahan 2 unit stok');
    report5d(invalid5d(fn()=>newBooking5d($otherId,$itemId,9,$start,$end)),'Overbooking 9 unit pada kapasitas tersisa 8 ditolak');
    report5d($pay::simulate($b1,$otherId)==='not_found','User lain tidak dapat membayar booking orang');
    report5d($pay::simulate($b1,$userId)==='confirmed','Pembayaran simulasi mengonfirmasi booking');
    report5d($pay::simulate($b1,$userId)==='already_confirmed','Pembayaran ulang idempotent');
    report5d(eventCount5d($db,$b1,'payment_simulated')===1,'Event pembayaran hanya satu');
    report5d(val5d($db,'SELECT released_at FROM booking_allocations WHERE booking_id=?',[$b1])===null,'Alokasi tertahan setelah pembayaran');
    report5d(\App\Models\BookingWriter::ownedBooking($b1,$otherId)===null,'Detail booking tidak bocor ke penyewa lain');
    rentalClock5d($db,$prior,'09:00:00');
    report5d($rental::pickup($b1,$staffId)==='outside_pickup_window','Pengambilan sebelum periode ditolak');
    rentalClock5d($db,$start,'09:00:00');
    report5d($rental::pickup($b1,$staffId)==='picked_up','Pickup sah: confirmed -> ongoing');
    report5d($rental::pickup($b1,$staffId)==='already_picked_up','Pickup ulang idempotent');
    $alloc=(int)val5d($db,'SELECT id FROM booking_allocations WHERE booking_id=?',[$b1]);
    rentalClock5d($db,$end,'10:00:00');
    report5d(invalid5d(fn()=>$rental::receive($b1,$staffId,[$alloc=>'3'],[$alloc=>'Tiga unit rusak padahal dua dikembalikan'],'Return uji tidak sah')),
        'Jumlah rusak melebihi alokasi ditolak');
    report5d((int)val5d($db,'SELECT COUNT(*) FROM booking_returns WHERE booking_id=?',[$b1])===0,'Return invalid rollback total');
    report5d($rental::receive($b1,$staffId,[$alloc=>'1'],[$alloc=>'Kondisi jahitan robek pada pemeriksaan'], 'Pengembalian penuh 2 unit, 1 rusak')==='completed',
        'Pengembalian rusak sah -> completed');
    report5d((int)val5d($db,'SELECT maintenance_units FROM inventory WHERE id=?',[$invId])===1,'Unit perawatan menjadi 1');
    report5d(val5d($db,'SELECT released_at IS NOT NULL FROM booking_allocations WHERE booking_id=?',[$b1])==1,'Alokasi dilepas setelah return');
    report5d($rental::receive($b1,$staffId,[],[],'Klik ulang')==='already_completed','Return ulang idempotent');
    $mid=(int)val5d($db,'SELECT id FROM maintenance_records WHERE inventory_id=? ORDER BY id DESC LIMIT 1',[$invId]);
    report5d($mid>0,'Catatan perawatan terbentuk');
    report5d(invalid5d(fn()=>newBooking5d($otherId,$itemId,10,$next,$nextEnd)),'Unit rusak membatasi stok booking baru');
    report5d($maint::requestReplacement($mid,$staffId,'Permintaan penggantian untuk satu unit yang rusak')==='requested','Kewajiban penggantian dibuat');
    $caseId=(int)val5d($db,'SELECT id FROM replacement_cases WHERE maintenance_record_id=?',[$mid]);
    report5d(invalid5d(fn()=>$maint::resolve($mid,$staffId,'Unit sudah diperiksa tetapi penggantian belum ditutup')),
        'Tidak boleh resolve sebelum kewajiban penggantian ditutup');
    report5d($maint::closeReplacement($caseId,$staffId,'received','Pengganti telah diterima dan menunggu pemeriksaan')==='received',
        'Pengganti diterima administratif');
    report5d((int)val5d($db,'SELECT maintenance_units FROM inventory WHERE id=?',[$invId])===1,'Penerimaan pengganti tidak membebaskan stok otomatis');
    report5d($maint::resolve($mid,$staffId,'Pengganti diperiksa secara fisik dan sudah layak sewa')==='resolved','Perawatan selesai setelah inspeksi');
    report5d((int)val5d($db,'SELECT maintenance_units FROM inventory WHERE id=?',[$invId])===0,'Stok perawatan kembali 0');
    report5d($maint::resolve($mid,$staffId,'Tidak boleh mengubah stok lagi')==='already_resolved','Resolve ulang aman');
    report5d((int)val5d($db,"SELECT COUNT(*) FROM staff_audit_logs WHERE action='maintenance_resolved' AND target_id=?",[$mid])===1,'Audit perawatan tepat satu');

    echo "\n--- B. Kapasitas kembali tersedia setelah perawatan, dan expiry ---\n";
    $full=newBooking5d($userId,$itemId,10,$next,$nextEnd);
    $bFull=(int)$full['id'];
    report5d((int)val5d($db,'SELECT allocated_units FROM booking_allocations WHERE booking_id=?',[$bFull])===10,'Setelah perawatan, booking 10 unit dapat dibuat');
    report5d(invalid5d(fn()=>newBooking5d($otherId,$itemId,1,$next,$nextEnd)),'Full allocation mencegah overbooking');
    $db->prepare('UPDATE bookings SET payment_expires_at=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE) WHERE id=?')->execute([$bFull]);
    report5d($life::expireOne($bFull,$otherId)==='not_found','Expiry privat menolak pemilik lain');
    report5d($life::expireOne($bFull,$userId)==='expired','Booking pending lewat waktu jadi cancelled');
    report5d($life::expireOne($bFull,$userId)==='unchanged','Expiry ulang idempotent');
    report5d((int)val5d($db,'SELECT released_at IS NOT NULL FROM booking_allocations WHERE booking_id=?',[$bFull])===1,'Stok booking expired dilepas');
    report5d(eventCount5d($db,$bFull,'booking_expired')===1,'Event expiry tepat satu');
    report5d($pay::simulate($bFull,$userId)==='unavailable','Pembayaran lewat status expired ditolak');
    $due=newBooking5d($otherId,$itemId,1,$next,$nextEnd);$dueId=(int)$due['id'];
    $db->prepare('UPDATE bookings SET payment_expires_at=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE) WHERE id=?')->execute([$dueId]);
    report5d($life::expireDue(5)===1,'Sapuan expiry memproses tepat satu booking');
    report5d($life::expireDue(5)===0,'Sapuan expiry berulang tidak menduplikasi');
    report5d(eventCount5d($db,$dueId,'booking_expired')===1,'Event sapuan expiry tepat satu');
    $late=newBooking5d($otherId,$itemId,1,$next,$nextEnd);$lateId=(int)$late['id'];
    $db->prepare('UPDATE bookings SET payment_expires_at=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE) WHERE id=?')->execute([$lateId]);
    report5d($pay::simulate($lateId,$otherId)==='expired','Pembayaran terlambat memicu expiry atomik');
    report5d(eventCount5d($db,$lateId,'booking_expired')===1,'Expiry pembayaran tidak berulang');

    echo "\n--- C. Pembatalan approved/refund simulasi dan rejected/operasional ---\n";
    $approved=newBooking5d($userId,$itemId,2,$start,$end);$bApprove=(int)$approved['id'];
    report5d($pay::simulate($bApprove,$userId)==='confirmed','Booking pembatalan pertama dibayar');
    report5d($cancel::request($bApprove,$otherId,'Orang lain tidak boleh membatalkan booking')==='not_found','Pembatalan pihak lain ditolak');
    report5d($cancel::request($bApprove,$userId,'Jadwal perjalanan dibatalkan mendadak')==='requested','User mengajukan pembatalan');
    report5d($cancel::request($bApprove,$userId,'Pengajuan diulang lagi')==='already_pending','Permohonan pembatalan ganda tidak tercipta');
    report5d(val5d($db,'SELECT released_at FROM booking_allocations WHERE booking_id=?',[$bApprove])===null,'Stok ditahan saat cancellation_pending');
    $req=(int)val5d($db,'SELECT id FROM cancellation_requests WHERE booking_id=? ORDER BY id DESC LIMIT 1',[$bApprove]);
    report5d(invalid5d(fn()=>$cancel::decide($req,$staffId,'approve','Nominal refund uji melebihi total booking',60001)),'Refund melebihi biaya ditolak');
    report5d(val5d($db,'SELECT status FROM bookings WHERE id=?',[$bApprove])==='cancellation_pending','Rollback menjaga status cancellation_pending');
    report5d($cancel::decide($req,$staffId,'approve','Persetujuan refund simulasi administratif',30000)==='approved','Staff setujui pembatalan');
    report5d(row5d($db,'SELECT status,payment_status FROM bookings WHERE id=?',[$bApprove])===['status'=>'cancelled','payment_status'=>'refunded'],
        'Approved -> cancelled/refunded simulasi');
    report5d(val5d($db,'SELECT released_at IS NOT NULL FROM booking_allocations WHERE booking_id=?',[$bApprove])==1,'Alokasi approved dilepas');
    report5d(eventCount5d($db,$bApprove,'refund_administrative_recorded')===1,'Refund administratif dicatat sekali');
    report5d($cancel::decide($req,$staffId,'approve','Klik ulang tidak boleh mengubah hasil',30000)==='already_reviewed','Keputusan ganda idempotent');

    $rejected=newBooking5d($otherId,$itemId,1,$start,$end);$bReject=(int)$rejected['id'];
    report5d($pay::simulate($bReject,$otherId)==='confirmed','Booking penolakan dibayar');
    report5d($cancel::request($bReject,$otherId,'Permintaan batal untuk pengujian keputusan')==='requested','Permohonan kedua diajukan');
    $reqReject=(int)val5d($db,'SELECT id FROM cancellation_requests WHERE booking_id=?',[$bReject]);
    report5d($cancel::decide($reqReject,$staffId,'reject','Permohonan tidak memenuhi kesepakatan')==='rejected','Staff menolak pembatalan');
    report5d(val5d($db,'SELECT status FROM bookings WHERE id=?',[$bReject])==='confirmed','Booking kembali confirmed');
    report5d(val5d($db,'SELECT released_at FROM booking_allocations WHERE booking_id=?',[$bReject])===null,'Alokasi tetap ditahan saat rejected');
    rentalClock5d($db,$start,'09:30:00');
    report5d($rental::pickup($bReject,$staffId)==='picked_up','Booking ditolak pembatalannya bisa diambil');
    rentalClock5d($db,$end,'10:30:00');
    report5d($rental::receive($bReject,$staffId,[],[],'Pengembalian normal seluruh perlengkapan')==='completed','Booking rejected selesai normal');
    report5d(eventCount5d($db,$bReject,'equipment_returned')===1,'Pengembalian setelah rejected tercatat satu kali');
    report5d(eventCount5d($db,$bReject,'refund_administrative_recorded')===0,'Penolakan tidak menghasilkan refund');

    echo "\n--- D. Paket dengan pembatasan komponen stok ---\n";
    $db->exec("INSERT INTO products(product_type,stock_mode,name,slug,daily_price,status) VALUES ('item','direct','Kompor UJI 5D','kompor-uji-5d',5000,'active')");
    $component=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO inventory(product_id,total_units,maintenance_units) VALUES(?,4,0)')->execute([$component]);
    $componentInv=(int)$db->lastInsertId();
    $db->exec("INSERT INTO products(product_type,stock_mode,name,slug,daily_price,status) VALUES ('package','components','Paket UJI 5D','paket-uji-5d',20000,'active')");
    $package=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO inventory(product_id,total_units,maintenance_units) VALUES(?,3,0)')->execute([$package]);
    $packageInv=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO package_components(package_product_id,component_product_id,units_per_package) VALUES(?,?,2)')->execute([$package,$component]);
    $packBook=newBooking5d($userId,$package,2,$next,$nextEnd);$packId=(int)$packBook['id'];
    report5d((int)val5d($db,'SELECT COUNT(*) FROM booking_allocations WHERE booking_id=?',[$packId])===2,'Paket mengalokasikan stok paket dan komponen');
    report5d((int)val5d($db,"SELECT allocated_units FROM booking_allocations WHERE booking_id=? AND allocation_role='component'",[$packId])===4,
        'Paket 2 unit menahan 4 komponen');
    report5d(invalid5d(fn()=>newBooking5d($otherId,$package,1,$next,$nextEnd)),'Paket tambahan diblokir saat komponen habis');
    report5d(invalid5d(fn()=>newBooking5d($otherId,$component,1,$next,$nextEnd)),'Alat komponen tidak bisa dipesan saat habis oleh paket');
    report5d($pay::simulate($packId,$userId)==='confirmed','Paket terkonfirmasi');
    report5d($cancel::request($packId,$userId,'Pembatalan paket dalam pengujian integrasi')==='requested','Paket bisa ajukan pembatalan');
    $pReq=(int)val5d($db,'SELECT id FROM cancellation_requests WHERE booking_id=?',[$packId]);
    report5d($cancel::decide($pReq,$staffId,'approve','Pembatalan paket disetujui tanpa refund',0)==='approved','Paket dibatalkan dengan refund Rp0');
    report5d((int)val5d($db,'SELECT COUNT(*) FROM booking_allocations WHERE booking_id=? AND released_at IS NOT NULL',[$packId])===2,
        'Dua alokasi paket dan komponen dilepas');
    $afterPack=newBooking5d($otherId,$package,1,$next,$nextEnd);
    report5d((int)$afterPack['id']>0,'Ketersediaan paket pulih setelah pembatalan');
    $ap=(int)$afterPack['id'];
    $db->prepare('UPDATE bookings SET payment_expires_at=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE) WHERE id=?')->execute([$ap]);
    report5d($life::expireOne($ap,$otherId)==='expired','Paket uji tambahan dibersihkan via expiry');

    echo "\n--- E. Konsistensi akhir transaksi dan audit ---\n";
    report5d((int)val5d($db,'SELECT COUNT(*) FROM booking_allocations a JOIN bookings b ON b.id=a.booking_id WHERE a.released_at IS NULL AND b.status IN (\'cancelled\',\'completed\')')===0,
        'Tidak ada alokasi tertahan pada booking terminal');
    report5d((int)val5d($db,'SELECT COUNT(*) FROM maintenance_records WHERE status<>\'resolved\'')===0,'Semua perawatan pengujian terselesaikan');
    report5d((int)val5d($db,'SELECT COUNT(*) FROM replacement_cases WHERE status=\'requested\'')===0,'Tidak ada penggantian masih pending');
    report5d((int)val5d($db,'SELECT COUNT(*) FROM booking_events WHERE event_type=\'payment_simulated\'')>=3,'Jejak pembayaran simulasi tersimpan');
    report5d((int)val5d($db,'SELECT COUNT(*) FROM staff_audit_logs WHERE action IN (\'replacement_requested\',\'replacement_received\',\'maintenance_resolved\')')===3,
        'Audit proses perawatan/penggantian tepat tiga tindakan');
    report5d((int)val5d($db,'SELECT COUNT(*) FROM booking_code_sequences')===1,'Penomoran booking terpusat per tanggal');
    report5d((int)val5d($db,'SELECT COUNT(DISTINCT booking_code) FROM bookings')===(int)val5d($db,'SELECT COUNT(*) FROM bookings'),
        'Semua kode booking unik');
    echo "\nRINGKASAN 5D (MODEL-LEVEL E2E): {$pass5d} PASS / {$fail5d} FAIL\n";
    echo "Database audit terisolasi: {$testName}\n";
    echo "Koneksi model hanya diarahkan ke DB tersebut. DB utama tidak dituju DML oleh runner.\n";
    echo "Belum mencakup HTTP/CSRF/role endpoint atau concurrency paralel (Fase 6A-6C).\n";
    exit($fail5d>0?1:0);
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL: '.$e::class.': '.$e->getMessage()."\n");
    if($testName!==null) fwrite(STDERR,"Jika database uji sempat dibuat, ia tetap ada untuk inspeksi phpMyAdmin.\n");
    exit(1);
}
