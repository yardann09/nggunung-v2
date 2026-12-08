<?php
declare(strict_types=1);
/** Read-only UI contract checks. Does not connect to DB or write booking data. */
$root = dirname(__DIR__);
$read = static fn(string $file): string => (string)file_get_contents($root . '/' . $file);
$layout=$read('resources/views/layouts/public.php');
$checkout=$read('resources/views/public/checkout.php');
$receipt=$read('resources/views/public/booking-receipt.php');
$history=$read('resources/views/user/booking-history.php');
$historyCtl=$read('app/Controllers/BookingHistoryController.php');
$reader=$read('app/Models/BookingReader.php');
$profile=$read('resources/views/user/account.php');
$lookup=$read('resources/views/public/booking-lookup.php');
$cancel=$read('resources/views/user/cancellation-form.php');
$payment=$read('app/Controllers/PaymentController.php');
$writer=$read('app/Models/BookingWriter.php');
$css=$read('public/assets/css/phase7b5-user.css');
$js=$read('public/assets/js/phase7b5-user.js');
$cases=[
 'Stylesheet halaman user ditautkan'=>str_contains($layout,'phase7b5-user.css') && str_contains($layout,'phase7b5-user.js'),
 'Form checkout memakai POST dan CSRF'=>str_contains($checkout,'method="post"') && str_contains($checkout,"url('checkout-simpan')") && str_contains($checkout,'Csrf::token()'),
 'Stok tidak cukup membuat submit disabled'=>str_contains($checkout,'$stockEnough') && str_contains($checkout,"\$stockEnough?'':'disabled'"),
 'Satu alat/paket per booking'=>str_contains($checkout,'Satu booking untuk satu') && !str_contains($checkout,'keranjang'),
 'Total dari nilai backend'=>str_contains($checkout,"rupiah($".'preview[\'total\'])'),
 'Checkout tetap menghitung ulang stok dalam transaksi'=>str_contains($writer,'FOR UPDATE') && str_contains($writer,'CalendarCapacity::available'),
 'Tidak ada simulasi pembayaran GET'=>str_contains($payment,'Csrf::requireValid()') && str_contains($payment,"BookingPayment::simulate"),
 'Receipt pembayaran hanya pada pending'=>str_contains($receipt,'if ($isPending)') && str_contains($receipt,'Csrf::token()'),
 'Status dari database'=>str_contains($receipt,"$".'booking[\'status\']') && str_contains($receipt,'BookingDisplay::status'),
 'Riwayat filter memakai whitelist'=>str_contains($reader, "in_array($".'status, $allowed, true)') && str_contains($reader, ' AND b.status = :status'),
 'Riwayat filter juga memengaruhi total'=>str_contains($reader,'COUNT(*)') && str_contains($reader,'$whereStatus'),
 'Riwayat filter diteruskan oleh controller'=>str_contains($historyCtl,'$selectedStatus') && str_contains($historyCtl,'BookingReader::forUser'),
 'Riwayat memisahkan kondisi kosong'=>str_contains($history,'if (!$rows)') && str_contains($history,'f7u-empty'),
 'Profil hanya menampilkan data user'=>str_contains($profile, "e((string)$".'user[\'email\'])') && !str_contains($profile,'UPDATE users'),
 'Verifikasi booking tetap POST'=>str_contains($lookup,"url('verifikasi-booking')") && str_contains($lookup,'method="post"'),
 'Pembatalan tetap konfirmasi dan CSRF'=>str_contains($cancel,"name=\"ack\"") && str_contains($cancel,'Csrf::token()'),
 'JS menjaga submit simulasi ganda'=>str_contains($js,'data-f7u-submit') && str_contains($js,'button.disabled = true'),
 'Tema dan responsive pada CSS'=>str_contains($css,'var(--surface)') && str_contains($css,'@media(max-width:560px)'),
 'Aset gambar inventaris tidak dikarang'=>str_contains((string)file_get_contents($root.'/resources/views/public/rules.php'),'ilustrasi suasana, bukan foto lokasi atau inventaris') && !str_contains($checkout,'Ilustrasi suasana') && !str_contains($profile,'Ilustrasi suasana'),
 'Semua file navigasi terpasang'=>is_file($root.'/resources/views/components/user-nav.php') && str_contains($history,'user-nav.php'),
];
$pass=0;
foreach($cases as $name=>$ok){echo ($ok?'PASS: ':'FAIL: ').$name.PHP_EOL; if($ok)$pass++;}
echo "$pass/".count($cases)." kontrak Fase 7B-5 lulus.\n";
exit($pass===count($cases)?0:1);
