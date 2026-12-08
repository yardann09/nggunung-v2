<?php
declare(strict_types=1);
/** Kontrak statis dan aturan Fase 4B. Tidak mengakses/mengubah database. */
$root=dirname(__DIR__);
$read=static fn(string $p)=>(string)file_get_contents($root.'/'.$p);
$payment=$read('app/Models/BookingPayment.php');
$life=$read('app/Models/BookingLifecycle.php');
$ctl=$read('app/Controllers/PaymentController.php');
$routes=$read('public/index.php');
$checkout=$read('app/Controllers/CheckoutController.php');
$receipt=$read('resources/views/public/booking-receipt.php');
$cli=$read('tools/expire-unpaid-phase4b.php');
$cases=[
    'Pembayaran hanya POST' => str_contains($routes, "->post('pembayaran-simulasi'") && !str_contains($routes,"->get('pembayaran-simulasi'"),
    'CSRF wajib pada aksi pembayaran' => str_contains($ctl, 'Csrf::requireValid()'),
    'Role User saja yang bisa simulasi' => str_contains($ctl, "\$user['role'] !== 'user'"),
    'Booking dibatasi oleh pemilik' => str_contains($payment,'WHERE id=? AND user_id=? FOR UPDATE'),
    'Transaksi READ COMMITTED' => str_contains($payment,'READ COMMITTED') && str_contains($life,'READ COMMITTED'),
    'Kunci baris mencegah balapan pembayaran/expiry' => str_contains($payment,'FOR UPDATE') && str_contains($life,'FOR UPDATE'),
    'Konfirmasi sebelum batas UTC saja' => str_contains($payment,'payment_expires_at > UTC_TIMESTAMP()'),
    'Konfirmasi menjadi confirmed/paid' => str_contains($payment,"status='confirmed',payment_status='paid'"),
    'Hanya pending/unpaid dapat dikonfirmasi' => str_contains($payment,"status='pending' AND payment_status='unpaid'"),
    'Tidak membuat event ganda saat klik ulang' => str_contains($payment,"return 'already_confirmed'") && str_contains($payment,'rowCount() === 1'),
    'Expiry saat deadline terlewati' => str_contains($life,'payment_expires_at <= UTC_TIMESTAMP()'),
    'Status expired cancelled' => str_contains($life,"status='cancelled'"),
    'Alokasi expired dilepas satu kali' => str_contains($life,'SET released_at=UTC_TIMESTAMP()') && str_contains($life,'released_at IS NULL'),
    'Event pembayaran simulasi tercatat' => str_contains($payment,"'payment_simulated'") && str_contains($payment,"'real_money_transferred' => false"),
    'Event expired_unpaid tercatat' => str_contains($life,"'booking_expired'") && str_contains($life,"'expired_unpaid'"),
    'Receipt menyegarkan expiry' => str_contains($checkout,'BookingLifecycle::expireOne'),
    'Receipt hanya memunculkan aksi pending' => str_contains($receipt,'if ($isPending)') && str_contains($receipt,'name="_csrf"'),
    'Receipt menyatakan transaksi dummy saja' => str_contains($receipt,'Tidak ada uang yang ditransfer'),
    'CLI hanya tersedia via terminal' => str_contains($cli,"PHP_SAPI !== 'cli'"),
    'CLI check tidak memodifikasi data' => (str_contains($cli,"if (\$mode==='check')") || str_contains($cli,"if (\$mode === 'check')")),
];
$bad=0;
foreach($cases as $name=>$ok) {echo ($ok?'PASS: ':'FAIL: ').$name."\n"; if(!$ok)$bad++;}
echo (count($cases)-$bad).'/'.count($cases)." pemeriksaan Fase 4B lulus.\n";
exit($bad?1:0);
