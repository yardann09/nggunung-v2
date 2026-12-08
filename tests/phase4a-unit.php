<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\BookingRules;
use App\Services\CalendarCapacity;
use App\Services\Auth;
$cases=[];
date_default_timezone_set('Asia/Jakarta');
$startDate=(new DateTimeImmutable('today'))->modify('+4 days')->format('Y-m-d');
$endDate=(new DateTimeImmutable('today'))->modify('+6 days')->format('Y-m-d');
// RentalDates menerima clock injeksi untuk uji tanggal; tes ini tidak memodifikasi DB.
$intent=BookingRules::intent(['product_id'=>'2','qty'=>'1','start'=>$startDate,'end'=>$endDate]);
$cases['Durasi inklusif 3 hari']=$intent['days']===3;
$cases['Qty dan produk tervalidasi']=$intent['product_id']===2 && $intent['qty']===1;
$reject=function(callable $cb):bool{try{$cb();return false;}catch(InvalidArgumentException){return true;}};
$cases['Jumlah >10 ditolak']=$reject(fn()=>BookingRules::intent(['product_id'=>'2','qty'=>'11','start'=>$startDate,'end'=>$endDate]));
$cases['Kontak tanpa email/telepon ditolak']=$reject(fn()=>BookingRules::contact(['contact_name'=>'Akun Uji','email'=>'','phone'=>'']));
$cases['Kontak dengan email saja diterima']=BookingRules::contact(['contact_name'=>'Akun Uji','email'=>'uji@example.test','phone'=>''])['email']==='uji@example.test';
$cases['Estimasi harga inklusif']=BookingRules::amount(10000,2,3)===60000;
$cases['Overflow biaya ditolak']=$reject(fn()=>BookingRules::amount(PHP_INT_MAX,10,30));
[$due,$grace]=BookingRules::dueUtc('2026-12-07');
$cases['Pengembalian WIB ke UTC benar']=$due==='2026-12-07 10:00:00'&&$grace==='2026-12-07 11:00:00';
$rows=[['start_date'=>'2026-12-05','end_date'=>'2026-12-06','allocated_units'=>5,'status'=>'confirmed'],['start_date'=>'2026-12-07','end_date'=>'2026-12-08','allocated_units'=>4,'status'=>'pending']];
$cases['Stok puncak overlap bukan jumlah total']=CalendarCapacity::available(10,0,'2026-12-05','2026-12-07',$rows)===5;
$cases['Stok perawatan mengurangi tersedia']=CalendarCapacity::available(10,2,'2026-12-05','2026-12-07',$rows)===3;
$cases['Ongoing tetap menahan setelah tanggal selesai']=CalendarCapacity::available(10,0,'2026-12-07','2026-12-07',[['start_date'=>'2026-12-05','end_date'=>'2026-12-06','allocated_units'=>8,'status'=>'ongoing']])===2;
$cases['Redirect login checkout untuk User']=Auth::routeAfterLogin('checkout','user')==='checkout';
$cases['Admin tidak diarahkan checkout']=Auth::routeAfterLogin('checkout','admin')==='admin-dashboard';
$router=(string)file_get_contents(dirname(__DIR__).'/public/index.php');
$cases['Route checkout dan POST tercatat']=str_contains($router,"'checkout-simpan'")&&str_contains($router,"'pesanan'");
$model=(string)file_get_contents(dirname(__DIR__).'/app/Models/BookingWriter.php');
$cases['FOR UPDATE pada inventaris']=str_contains($model,'ORDER BY id FOR UPDATE');
$cases['READ COMMITTED pada checkout']=str_contains($model,'READ COMMITTED');
$cases['CSRF diterapkan di controller']=str_contains((string)file_get_contents(dirname(__DIR__).'/app/Controllers/CheckoutController.php'),'Csrf::requireValid()');
$bad=0;foreach($cases as $name=>$ok){echo ($ok?'PASS: ':'FAIL: ').$name."\n";if(!$ok)$bad++;}
echo (count($cases)-$bad).'/'.count($cases)." pengujian Fase 4A lulus.\n";exit($bad?1:0);
