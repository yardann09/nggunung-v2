<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/Services/OperationalRules.php';
use App\Services\OperationalRules as R;
$pass=0;$fail=0;
function test5a(bool $condition,string $label): void {global $pass,$fail;echo ($condition?'PASS':'FAIL').': '.$label."\n"; $condition?$pass++:$fail++;}
function rejects5a(callable $fn): bool {try{$fn();return false;}catch(InvalidArgumentException $e){return true;}}
test5a(R::jakarta('2026-12-01 07:00:00')->format('H:i')==='14:00','Zona WIB dari UTC');
test5a(R::withinHours('2026-12-01 01:00:00'),'Buka 08.00 WIB');
test5a(R::withinHours('2026-12-01 10:00:00'),'Batas normal 17.00 WIB');
test5a(!R::withinHours('2026-12-01 10:00:01'),'Lewat 17 tanpa janji ditolak');
test5a(R::withinHours('2026-12-01 10:30:00',true),'17.30 dengan janji diterima');
test5a(R::withinHours('2026-12-01 11:00:00',true),'18.00 dengan janji diterima');
test5a(!R::withinHours('2026-12-01 11:00:01',true),'18.00 lebih satu detik ditolak');
test5a(!R::canPickup('2026-12-01 07:00:00','2026-12-05','2026-12-07'),'Pengambilan sebelum tanggal sewa ditolak');
test5a(R::canPickup('2026-12-05 02:00:00','2026-12-05','2026-12-07'),'Pengambilan pada rentang dan jam sah');
test5a(R::appointmentUTC('2026-12-07','17:30')==='2026-12-07 10:30:00','Janji 17.30 WIB dikonversi UTC');
test5a(rejects5a(fn()=>R::appointmentUTC('2026-12-07','18:01')),'Janji lewat pukul 18 ditolak');
test5a(rejects5a(fn()=>R::appointmentUTC('2026-12-07','17:00')),'Janji 17.00 bukan janji khusus');
$rows=[['id'=>1,'allocated_units'=>2,'allocation_role'=>'primary','product_type'=>'item','stock_mode'=>'direct'],['id'=>2,'allocated_units'=>3,'allocation_role'=>'component','product_type'=>'item','stock_mode'=>'direct']];
$v=R::validateDamage($rows,['1'=>'1','2'=>'0'],['1'=>'Resleting patah','2'=>'']);
test5a(count($v)===2 && $v[1]['damaged']===1,'Semua alokasi dinilai sekaligus');
test5a(rejects5a(fn()=>R::validateDamage($rows,['1'=>'3'],['1'=>'Kotor berat'])),'Rusak tidak boleh melebihi alokasi');
test5a(rejects5a(fn()=>R::validateDamage($rows,['1'=>'1'],[])),'Kerusakan wajib ada catatan');
$package=[['id'=>3,'allocated_units'=>1,'allocation_role'=>'primary','product_type'=>'package','stock_mode'=>'components']];
test5a(rejects5a(fn()=>R::validateDamage($package,['3'=>'1'],['3'=>'Salah satu komponen rusak'])),'Kapasitas paket bukan barang fisik');
// Kontrak source: check penting tanpa menyentuh DB.
$root=dirname(__DIR__);
$model=file_get_contents($root.'/app/Models/RentalOperations.php');
$ctrl=file_get_contents($root.'/app/Controllers/RentalOperationsController.php');
$routes=file_get_contents($root.'/public/index.php');
test5a(str_contains($model,'FOR UPDATE')&&str_contains($model,'READ COMMITTED'),'Transaksi dan penguncian tersedia');
test5a(str_contains($model,"status='completed'")&&str_contains($model,'booking_return_items'),'Pengembalian lengkap dicatat');
test5a(str_contains($model,'maintenance_records')&&str_contains($model,'inventory_movements'),'Kerusakan dan perawatan diaudit');
test5a(str_contains($ctrl,'Csrf::requireValid()')&&str_contains($ctrl,"requireRole('staff','admin')"),'Role dan CSRF dicek pada controller');
test5a(str_contains($routes,"->post('operasional-kembali'")&&str_contains($routes,"->get('operasional'"),'Route operasional terpasang');
echo "$pass PASS / $fail FAIL\n";exit($fail?1:0);
