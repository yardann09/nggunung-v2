<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\RentalDates;
use App\Services\Availability;
function check(bool $condition,string $name): void { if (!$condition) { throw new RuntimeException('FAIL: '.$name); } echo "PASS: $name\n"; }
$today=new DateTimeImmutable('2026-11-15');
$d=RentalDates::validate('2026-11-15','2026-11-17',$today);
check($d['days']===3,'Durasi inklusif');
check(RentalDates::validate('2026-11-15','2026-11-15',$today)['days']===1,'Sewa sehari');
foreach ([['2026-11-14','2026-11-15'],['2026-11-17','2026-11-15'],['2026-11-15','2026-12-15'],['2026-02-30','2026-03-01'],['2027-11-16','2027-11-16']] as [$a,$b]) { try { RentalDates::validate($a,$b,$today); throw new RuntimeException('FAIL: tanggal invalid'); } catch (InvalidArgumentException) { check(true,'Tanggal invalid ditolak '.$a.' / '.$b); } }
$items=[['id'=>1,'product_type'=>'item','stock_mode'=>'direct','total_units'=>12,'maintenance_units'=>1],['id'=>2,'product_type'=>'package','stock_mode'=>'components','total_units'=>8,'maintenance_units'=>0]];
$parts=[['package_product_id'=>2,'component_product_id'=>1,'units_per_package'=>2,'product_type'=>'item']];
$rows=[['product_id'=>1,'start_date'=>'2026-11-15','end_date'=>'2026-11-15','allocated_units'=>4,'status'=>'confirmed'],['product_id'=>1,'start_date'=>'2026-11-17','end_date'=>'2026-11-17','allocated_units'=>3,'status'=>'confirmed']];
$r=Availability::calculate($items,$parts,$rows,$d);check($r[1]===7&&$r[2]===3,'Peak harian, bukan jumlah seluruh overlap; kapasitas paket');
$rows[]=['product_id'=>1,'start_date'=>'2026-11-12','end_date'=>'2026-11-14','allocated_units'=>2,'status'=>'ongoing'];
$r=Availability::calculate($items,$parts,$rows,$d);check($r[1]===5&&$r[2]===2,'Ongoing belum dikembalikan tetap menahan stok');
check(Availability::calculate($items,[],$rows,$d)[2]===0,'Paket tanpa komposisi tidak tersedia');
