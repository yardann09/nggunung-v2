<?php
declare(strict_types=1);
/** Pemeriksaan baca-saja pada database Nggunung V2 terpasang. */
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/app/bootstrap.php';
try{
    $db=\App\Core\Database::connection();
    echo 'Database: '.(string)$db->query('SELECT DATABASE()')->fetchColumn()."\n";
    echo 'Pending request: '.(int)$db->query("SELECT COUNT(*) FROM cancellation_requests WHERE status='pending'")->fetchColumn()."\n";
    $q=$db->query("SELECT c.id,b.booking_code,c.status AS request_status,b.status AS booking_status,b.payment_status FROM cancellation_requests c JOIN bookings b ON b.id=c.booking_id ORDER BY c.id DESC LIMIT 15");
    while($r=$q->fetch(PDO::FETCH_ASSOC))echo implode(' | ',$r)."\n";
    echo "CHECK ONLY: tidak ada perubahan database.\n";
}catch(Throwable $e){fwrite(STDERR,'FAIL: '.$e::class.': '.$e->getMessage()."\n");exit(1);}
