<?php
declare(strict_types=1);
/**
 * Fase 5B — transaksi pembatalan di database BUATAN sendiri, bukan database V2.
 * php tests/phase5b-isolated-integration.php check
 * php tests/phase5b-isolated-integration.php run --isolated
 * Database uji dipertahankan untuk pemeriksaan manual di phpMyAdmin.
 */
if(PHP_SAPI!=='cli'){http_response_code(403);exit(1);}
$root=dirname(__DIR__);$mode=$argv[1]??'';
if(!in_array($mode,['check','run'],true)||($mode==='run'&&($argv[2]??'')!=='--isolated')){
    fwrite(STDERR,"Gunakan php tests/phase5b-isolated-integration.php check | run --isolated\n");exit(2);
}
function fail5b(string $message): never {fwrite(STDERR,"FAIL: $message\n");exit(1);}
function assert5b(bool $value,string $label):void{global $passed,$failed;$passed=($passed??0)+(int)$value;$failed=($failed??0)+(int)!$value;echo ($value?'PASS':'FAIL').": $label\n";}
function query5b(PDO $db,string $sql,array $args=[]):mixed{$q=$db->prepare($sql);$q->execute($args);return $q->fetchColumn();}
foreach(['config/database.php','app/Models/CancellationWorkflow.php','database/migrations/001_existing_schema.sql','tests/support/phase5b-test-database.php'] as $relative){if(!is_file($root.'/'.$relative))fail5b('Berkas tidak tersedia: '.$relative);}
if(!extension_loaded('pdo_mysql'))fail5b('Gunakan PHP XAMPP yang memiliki pdo_mysql.');
$config=require $root.'/config/database.php';
if(!is_array($config)||($config['database']??null)!=='nggunung_v2_clean')fail5b('Konfigurasi database utama V2 tidak sesuai; operasi dibatalkan.');
$host=(string)($config['host']??'');$port=(int)($config['port']??0);
if(!in_array($host,['127.0.0.1','localhost'],true)||$port<1||$port>65535)fail5b('Hanya host MariaDB lokal yang diizinkan.');
// Validasi SQL terlebih dahulu; tidak menjalankan CREATE DATABASE/USE dari berkas sumber.
$schema=file_get_contents($root.'/database/migrations/001_existing_schema.sql');
if(!is_string($schema))fail5b('Skema tidak terbaca.');
$clean=preg_replace('/^\xEF\xBB\xBF/','',$schema);
$clean=preg_replace('~/\*.*?\*/~s','',$clean??'');
$clean=preg_replace('/^[\t ]*(?:--|#)[^\r\n]*(?:\r?\n|$)/m','',$clean??'');
if(!is_string($clean))fail5b('Skema tidak dapat dinormalisasi.');
$names=['users','categories','products','product_images','inventory','package_components','bookings','booking_contacts','booking_allocations','booking_code_sequences','cancellation_requests','booking_events','return_appointments','booking_returns','booking_return_items','maintenance_records','inventory_movements','articles'];
$seen=[];$statements=[];$createName=null;$useName=null;
foreach(explode(';',$clean) as $index=>$statement){
    $statement=trim($statement);if($statement==='')continue;
    if(preg_match('/^CREATE\s+DATABASE\s+`([a-z0-9_]+)`\s+CHARACTER\s+SET\s+utf8mb4\s+COLLATE\s+utf8mb4_unicode_ci\s*$/i',$statement,$m)){
        if(!in_array($m[1],['nggunung_v2_clean','alat_camping_clean'],true)||$createName!==null)fail5b('CREATE DATABASE sumber tidak dikenal / ganda.');$createName=$m[1];continue;
    }
    if(preg_match('/^USE\s+`([a-z0-9_]+)`\s*$/i',$statement,$m)){
        if(!in_array($m[1],['nggunung_v2_clean','alat_camping_clean'],true)||$useName!==null)fail5b('USE sumber tidak dikenal / ganda.');$useName=$m[1];continue;
    }
    if(preg_match('/^SET\s+NAMES\s+utf8mb4\s+COLLATE\s+utf8mb4_unicode_ci\s*$/i',$statement)||preg_match('/^SET\s+time_zone\s*=\s*[\']\+00:00[\']\s*$/i',$statement)){$statements[]=$statement;continue;}
    if(!preg_match('/^CREATE\s+TABLE\s+`([a-z_]+)`\s*\(/i',$statement,$m))fail5b('SQL tidak diizinkan pada bagian #'.($index+1).': '.substr(preg_replace('/\s+/',' ',$statement),0,95));
    $name=strtolower($m[1]);if(!in_array($name,$names,true)||isset($seen[$name]))fail5b('Tabel tidak dikenal/duplikat: '.$name);
    if(preg_match('/`[a-z0-9_]+`\s*\.\s*`[a-z0-9_]+`/i',$statement))fail5b('Prefix database di skema ditolak.');
    $seen[$name]=true;$statements[]=$statement;
}
if(count($seen)!==18||$createName===null||$createName!==$useName||array_diff($names,array_keys($seen)))fail5b('Skema belum cocok dengan 18 tabel blueprint.');
$modelSource=(string)file_get_contents($root.'/app/Models/CancellationWorkflow.php');
if(!str_contains($modelSource,'FOR UPDATE')||!str_contains($modelSource,'READ COMMITTED')||!str_contains($modelSource,'refund_administrative_recorded'))fail5b('Model pembatalan Fase 5B tidak sesuai.');
try{
    $pdo=new PDO("mysql:host=$host;port=$port;charset=utf8mb4",(string)($config['username']??''),(string)($config['password']??''),[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    echo "MariaDB: ".$pdo->query('SELECT VERSION()')->fetchColumn()." | koneksi $host:$port\n";
    echo "Skema 18 tabel tervalidasi; deklarasi sumber '$createName' tidak akan dijalankan.\n";
    if($mode==='check'){echo "PASS: preflight read-only. Belum membuat database uji.\n";exit(0);}
    $testDb='nggunung_v2_f5b_test_'.bin2hex(random_bytes(5));
    if(!preg_match('/^nggunung_v2_f5b_test_[a-f0-9]{10}$/D',$testDb))fail5b('Nama database uji tidak aman.');
    $pdo->exec('CREATE DATABASE `'.$testDb.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `'.$testDb.'`');
    echo "DATABASE UJI SAJA: $testDb\n";
    foreach($statements as $statement)$pdo->exec($statement);
    assert5b((int)query5b($pdo,'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()')===18,'18 tabel baru tercipta pada database uji');

    // Data pengguna/booking sintetis, tidak mengambil password atau data produksi.
    $pw=password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT);
    $addUser=$pdo->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)');
    $addUser->execute(['User TEST 5B','user5b@example.invalid',$pw,'user']);$userId=(int)$pdo->lastInsertId();
    $addUser->execute(['Staff TEST 5B','staff5b@example.invalid',$pw,'staff']);$staffId=(int)$pdo->lastInsertId();
    $addUser->execute(['User lain TEST 5B','other5b@example.invalid',$pw,'user']);$otherId=(int)$pdo->lastInsertId();
    $pdo->exec("INSERT INTO products(product_type,stock_mode,name,slug,daily_price,status) VALUES('item','direct','Handuk UJI 5B','handuk-5b-uji',10000,'active')");
    $productId=(int)$pdo->lastInsertId();
    $q=$pdo->prepare('INSERT INTO inventory(product_id,total_units,maintenance_units) VALUES(?,10,0)');$q->execute([$productId]);$inventoryId=(int)$pdo->lastInsertId();
    $book=function(string $code)use($pdo,$userId,$productId,$inventoryId):int{
        $q=$pdo->prepare("INSERT INTO bookings(booking_code,user_id,product_id,quantity,start_date,end_date,duration_days,daily_price_snapshot,total_price,status,payment_status,payment_expires_at,return_due_at,grace_deadline_at) VALUES (?,?,?,2,'2026-12-05','2026-12-07',3,10000,60000,'confirmed','paid',NULL,'2026-12-07 10:00:00','2026-12-07 11:00:00')");
        $q->execute([$code,$userId,$productId]);$id=(int)$pdo->lastInsertId();
        $q=$pdo->prepare("INSERT INTO booking_allocations(booking_id,inventory_id,allocation_role,units_per_booking_unit,allocated_units,start_date,end_date) VALUES (?,?,'primary',1,2,'2026-12-05','2026-12-07')");$q->execute([$id,$inventoryId]);return $id;
    };
    $one=$book('NGG-20261201-9801');$two=$book('NGG-20261201-9802');$three=$book('NGG-20261201-9803');
    require_once $root.'/tests/support/phase5b-test-database.php';
    require_once $root.'/app/Models/CancellationWorkflow.php';
    \App\Core\Database::setIsolatedConnection($pdo);
    $c=\App\Models\CancellationWorkflow::class;
    echo "\n--- Pengajuan & persetujuan ---\n";
    assert5b($c::request($one,$otherId,'Perjalanan mendadak dibatalkan')==='not_found','Akun lain tidak dapat mengajukan booking orang');
    assert5b($c::request($one,$userId,'Jadwal kuliah berubah mendadak')==='requested','User mengajukan pembatalan');
    assert5b(query5b($pdo,'SELECT status FROM bookings WHERE id=?',[$one])==='cancellation_pending','Status berubah menjadi cancellation_pending');
    assert5b(query5b($pdo,'SELECT released_at FROM booking_allocations WHERE booking_id=?',[$one])===null,'Alokasi tetap ditahan ketika menunggu');
    assert5b($c::request($one,$userId,'Jadwal berubah lagi mendadak')==='already_pending','Pengajuan ganda tidak membuat permohonan baru');
    $r1=(int)query5b($pdo,'SELECT id FROM cancellation_requests WHERE booking_id=?',[$one]);
    assert5b($c::decide($r1,$staffId,'approve','Refund simulasi sesuai persetujuan',30000)==='approved','Staff menyetujui pembatalan dan nominal simulasi');
    assert5b(query5b($pdo,'SELECT status FROM bookings WHERE id=?',[$one])==='cancelled','Booking approved menjadi cancelled');
    assert5b(query5b($pdo,'SELECT payment_status FROM bookings WHERE id=?',[$one])==='refunded','Status pembayaran menjadi refunded (simulasi)');
    assert5b(query5b($pdo,'SELECT released_at IS NOT NULL FROM booking_allocations WHERE booking_id=?',[$one])==1,'Alokasi approved dilepaskan');
    assert5b(query5b($pdo,'SELECT status FROM cancellation_requests WHERE id=?',[$r1])==='approved','Permohonan approved tercatat');
    assert5b((int)query5b($pdo,"SELECT COUNT(*) FROM booking_events WHERE booking_id=? AND event_type='refund_administrative_recorded'",[$one])===1,'Event refund simulasi tercatat sekali');
    assert5b($c::decide($r1,$staffId,'approve','Pemeriksaan ulang tidak dibutuhkan',30000)==='already_reviewed','Persetujuan ulang aman');
    echo "\n--- Penolakan dan stok tetap ditahan ---\n";
    assert5b($c::request($two,$userId,'Jadwal berubah untuk booking kedua')==='requested','Booking kedua diajukan');
    $r2=(int)query5b($pdo,'SELECT id FROM cancellation_requests WHERE booking_id=?',[$two]);
    assert5b($c::decide($r2,$staffId,'reject','Alasan tidak memenuhi kesepakatan')==='rejected','Penolakan berhasil');
    assert5b(query5b($pdo,'SELECT status FROM bookings WHERE id=?',[$two])==='confirmed','Booking ditolak kembali confirmed');
    assert5b(query5b($pdo,'SELECT released_at FROM booking_allocations WHERE booking_id=?',[$two])===null,'Stok tetap dialokasikan jika ditolak');
    assert5b((int)query5b($pdo,"SELECT COUNT(*) FROM booking_events WHERE booking_id=? AND event_type='refund_administrative_recorded'",[$two])===0,'Penolakan tidak membuat refund');
    echo "\n--- Nominal tidak valid & rollback ---\n";
    assert5b($c::request($three,$userId,'Perjalanan untuk booking ketiga batal')==='requested','Booking ketiga diajukan');
    $r3=(int)query5b($pdo,'SELECT id FROM cancellation_requests WHERE booking_id=?',[$three]);
    $rejected=false;
    try{$c::decide($r3,$staffId,'approve','Nominal sengaja melampaui total',60001);}catch(InvalidArgumentException){$rejected=true;}
    assert5b($rejected,'Nominal refund > total ditolak');
    assert5b(query5b($pdo,'SELECT status FROM bookings WHERE id=?',[$three])==='cancellation_pending','Rollback menjaga status booking');
    assert5b(query5b($pdo,'SELECT status FROM cancellation_requests WHERE id=?',[$r3])==='pending','Rollback menjaga status permohonan');
    assert5b(query5b($pdo,'SELECT released_at FROM booking_allocations WHERE booking_id=?',[$three])===null,'Rollback menjaga alokasi');
    assert5b($c::decide($r3,$staffId,'approve','Disetujui tanpa refund simulasi',0)==='approved','Refund simulasi Rp0 dapat dicatat');
    assert5b(query5b($pdo,'SELECT payment_status FROM bookings WHERE id=?',[$three])==='paid','Refund Rp0 tidak mengubah status pembayaran menjadi refunded');
    echo "\nRINGKASAN: PASS=".($passed??0)." FAIL=".($failed??0)."\n";
    echo "Database audit (bukan produksi): $testDb\n";
    exit(($failed??0)>0?1:0);
}catch(Throwable $e){fwrite(STDERR,'FAIL: '.$e::class.': '.$e->getMessage()."\n");exit(1);}
