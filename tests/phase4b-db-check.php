<?php
declare(strict_types=1);
/** Hanya SELECT, untuk audit status booking Fase 4B di XAMPP. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require dirname(__DIR__).'/app/bootstrap.php';
try {
    $db=\App\Core\Database::connection();
    $counts=[
        'pending_unpaid_expired'=>"SELECT COUNT(*) FROM bookings WHERE status='pending' AND payment_status='unpaid' AND payment_expires_at <= UTC_TIMESTAMP()",
        'confirmed_paid'=>"SELECT COUNT(*) FROM bookings WHERE status='confirmed' AND payment_status='paid'",
        'expired_released'=>"SELECT COUNT(DISTINCT b.id) FROM bookings b JOIN booking_events e ON e.booking_id=b.id AND e.event_type='booking_expired' WHERE b.status='cancelled' AND NOT EXISTS (SELECT 1 FROM booking_allocations a WHERE a.booking_id=b.id AND a.released_at IS NULL)",
        'confirmed_released_anomaly'=>"SELECT COUNT(DISTINCT b.id) FROM bookings b JOIN booking_allocations a ON a.booking_id=b.id WHERE b.status='confirmed' AND b.payment_status='paid' AND a.released_at IS NOT NULL",
        'expired_unreleased_anomaly'=>"SELECT COUNT(DISTINCT b.id) FROM bookings b JOIN booking_events e ON e.booking_id=b.id AND e.event_type='booking_expired' JOIN booking_allocations a ON a.booking_id=b.id WHERE a.released_at IS NULL",
        'duplicate_payment_events'=>"SELECT COUNT(*) FROM (SELECT booking_id FROM booking_events WHERE event_type='payment_simulated' GROUP BY booking_id HAVING COUNT(*)>1) t",
        'duplicate_expiry_events'=>"SELECT COUNT(*) FROM (SELECT booking_id FROM booking_events WHERE event_type='booking_expired' GROUP BY booking_id HAVING COUNT(*)>1) t",
    ];
    echo "Database: nggunung_v2_clean\n";
    foreach ($counts as $label=>$sql) {
        $n=(int)$db->query($sql)->fetchColumn();
        $problem=str_ends_with($label,'_anomaly') || str_starts_with($label,'duplicate_');
        echo ($problem && $n>0 ? 'FAIL: ' : 'INFO: ').$label.' = '.$n."\n";
        if ($problem && $n>0) $bad=true;
    }
    exit(!empty($bad)?1:0);
} catch(Throwable $e) {
    fwrite(STDERR,'FAIL DB CHECK: '.$e::class.': '.$e->getMessage()."\n");exit(1);
}
