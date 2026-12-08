<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\AccountRules;
use App\Services\MaintenanceRules;
$pass=0;$fail=0;
function assertCheck(bool $val,string $label):void{global $pass,$fail;if($val){$pass++;echo "PASS: $label\n";}else{$fail++;echo "FAIL: $label\n";}}
function invalid(callable $fn):bool{try{$fn();return false;}catch(InvalidArgumentException $e){return true;}}
assertCheck(AccountRules::newRole('staff')==='staff','role staff valid');
assertCheck(AccountRules::newRole('admin')==='admin' && invalid(fn()=>AccountRules::newRole('superuser')),'role admin valid (kriteria UAS: kelola akun admin), role lain ditolak');
assertCheck(AccountRules::id('1')===1,'ID valid');
assertCheck(AccountRules::id('0')===null,'ID nol ditolak');
assertCheck(invalid(fn()=>AccountRules::newStaff(['name'=>'A','email'=>'broken','password'=>'short'])),'akun invalid ditolak');
assertCheck(MaintenanceRules::id('5')===5,'ID maintenance valid');
assertCheck(invalid(fn()=>MaintenanceRules::id('abc')),'ID maintenance invalid ditolak');
assertCheck(MaintenanceRules::note('Unit sudah diperiksa dan layak sewa.')!=='','catatan layak');
assertCheck(invalid(fn()=>MaintenanceRules::note('x')),'catatan sangat pendek ditolak');
assertCheck(invalid(fn()=>MaintenanceRules::note(str_repeat('a',1001))),'catatan sangat panjang ditolak');
foreach(['app/Controllers/AccountAdminController.php','app/Controllers/MaintenanceController.php','app/Models/AccountAdmin.php','app/Models/MaintenanceManager.php','resources/views/admin/accounts.php','resources/views/staff/maintenance.php'] as $file)assertCheck(is_file(dirname(__DIR__).'/'.$file),'file tersedia '.$file);
echo "Ringkasan: $pass PASS | $fail FAIL\n";exit($fail?1:0);
