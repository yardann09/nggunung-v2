<?php
declare(strict_types=1);
/** Fase 4C, pure & contract checks. No DB writes and no network. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\BookingLookup;
use App\Services\BookingDisplay;

$root=dirname(__DIR__);
$read=static fn(string $file):string=>(string)file_get_contents($root.'/'.$file);
$cases=[];
$cases['Kode booking valid dinormalisasi']=BookingLookup::code(' ngg-20261201-0002 ')==='NGG-20261201-0002';
$cases['Kode booking tidak valid ditolak']=BookingLookup::code('NGG-20261201-2')===null;
$cases['Email dinormalisasi']=BookingLookup::credential(' USER@EXAMPLE.TEST ')===['type'=>'email','value'=>'user@example.test'];
$cases['Telepon dinormalisasi']=BookingLookup::credential('+62 812-3456-7890')===['type'=>'phone','value'=>'6281234567890'];
$cases['Input tanpa kontak ditolak']=BookingLookup::credential('')===null;
$cases['Kontak dengan karakter acak ditolak']=BookingLookup::credential('<img src=x>')===null;
$cases['Email cocok setelah normalisasi']=BookingLookup::matches(BookingLookup::credential('USER@EXAMPLE.TEST'),'user@example.test',null);
$cases['Telepon cocok meski format tampilan berbeda']=BookingLookup::matches(BookingLookup::credential('+62 812-3456-7890'),null,'+62 (812) 3456-7890');
$cases['Email salah ditolak']=!BookingLookup::matches(BookingLookup::credential('wrong@example.test'),'correct@example.test',null);
$cases['Email tidak boleh cocok dengan telepon']=!BookingLookup::matches(BookingLookup::credential('user@example.test'),null,'081234567890');
$cases['Grant tepat dan masih aktif']=BookingLookup::verifiedSession(['id'=>2,'until'=>200],2,199);
$cases['Grant untuk booking lain ditolak']=!BookingLookup::verifiedSession(['id'=>2,'until'=>200],3,199);
$cases['Grant kedaluwarsa ditolak']=!BookingLookup::verifiedSession(['id'=>2,'until'=>200],2,201);
$cases['Throttle mulai dari lima kegagalan']=!BookingLookup::allowAttempt([101,102,103,104,105],105)['allowed'];
$cases['Throttle reset setelah sepuluh menit']=BookingLookup::allowAttempt([10,11,12,13,14],800)['allowed'];
$cases['Status confirmed diberi label']=BookingDisplay::status('confirmed')==='Terkonfirmasi';
$cases['Status pembatalan pending diberi label']=BookingDisplay::status('cancellation_pending')==='Pembatalan menunggu keputusan';
$cases['Kartu hanya confirmed/paid']=BookingDisplay::pickupAllowed(['status'=>'confirmed','payment_status'=>'paid']);
$cases['Kartu pending ditolak']=!BookingDisplay::pickupAllowed(['status'=>'pending','payment_status'=>'unpaid']);
$cases['Kartu cancelled ditolak']=!BookingDisplay::pickupAllowed(['status'=>'cancelled','payment_status'=>'unpaid']);
$cases['UTC ke WIB benar']=BookingDisplay::timeWib('2026-12-01 07:21:59')==='01/12/2026 14:21 WIB';
$cases['Pending lewat tenggat dikenali']=BookingDisplay::expiredPending(['status'=>'pending','payment_status'=>'unpaid','payment_expires_at'=>'2026-12-01 07:00:00'],new DateTimeImmutable('2026-12-01 07:01:00',new DateTimeZone('UTC')));
$routes=$read('public/index.php');
$cases['Riwayat hanya GET']=str_contains($routes,"->get('riwayat-sewa'")&&!str_contains($routes,"->post('riwayat-sewa'");
$cases['Cek booking memakai POST']=str_contains($routes,"->post('verifikasi-booking'")&&!str_contains($routes,"->get('verifikasi-booking'");
$controller=$read('app/Controllers/BookingHistoryController.php');
$cases['CSRF wajib untuk lookup']=str_contains($controller,'Csrf::requireValid()');
$cases['Riwayat hanya role User']=str_contains($controller,"\$user['role'] !== 'user'") && str_contains($controller,"next'=>'riwayat-sewa");
$cases['Grant publik memiliki masa berlaku']=str_contains($controller,"'until'=>\$now + 600");
$cases['Grant lama dihapus sebelum verifikasi']=str_contains($controller,"unset(\$_SESSION['booking_lookup_grant']);");
$cases['Kartu dicek ownership / grant']=str_contains($controller,'BookingLookup::verifiedSession')&&str_contains($controller,"(int)\$booking['user_id']");
$reader=$read('app/Models/BookingReader.php');
$cases['Riwayat dibatasi berdasarkan user_id']=str_contains($reader,'WHERE b.user_id = :owner');
$cases['Paginasi tidak berbenturan dengan page layout']=str_contains($controller,"'currentPage' => \$data['page']") && str_contains($read('resources/views/user/booking-history.php'),'$currentPage');
$cases['Kode booking tidak menampilkan kontak']=str_contains($reader,'public status pages')&&!str_contains($read('resources/views/public/booking-status.php'),'contact_email');
$cases['Form cek tidak memasukkan kontak ke URL']=str_contains($read('resources/views/public/booking-lookup.php'),'method="post"');
$cases['Kartu memuat peringatan demo']=str_contains($read('resources/views/public/pickup-card.php'),'Kartu demonstrasi, bukan bukti');
$cases['CSS dan JavaScript telah dilink']=str_contains($read('resources/views/layouts/public.php'),'phase4c-booking.css')&&str_contains($read('resources/views/layouts/public.php'),'phase4c-booking.js');
$cases['Autentikasi mendukung redirect riwayat']=str_contains($read('app/Services/Auth.php'),"'riwayat-sewa'")&&str_contains($read('app/Controllers/AuthController.php'),"'riwayat-sewa'");
$cases['Rute kartu tidak melakukan POST yang tidak diperlukan']=str_contains($routes,"->get('kartu-pengambilan'")&&!str_contains($routes,"->post('kartu-pengambilan'");
$bad=0;
foreach ($cases as $label=>$ok){ echo ($ok?'PASS: ':'FAIL: ').$label."\n"; if(!$ok)$bad++; }
echo (count($cases)-$bad).'/'.count($cases)." pemeriksaan Fase 4C lulus.\n";
exit($bad?1:0);
