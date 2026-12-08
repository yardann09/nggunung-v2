<?php
declare(strict_types=1);
// CLI, tidak terhubung ke database dan tidak memodifikasi data.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/Models/MaintenanceManager.php';
use App\Models\MaintenanceManager;
$cases = [
 ['hilang tanpa kasus penggantian',1,null,false],
 ['hilang masih diajukan',1,'requested',false],
 ['hilang penggantian dibatalkan',1,'cancelled',false],
 ['hilang pengganti diterima',1,'received',true],
 ['perawatan biasa tanpa kehilangan',0,null,true],
];
$fail=0;
foreach ($cases as [$label,$missing,$state,$allowed]) {
  $actual=true;
  try { MaintenanceManager::assertReplacementReady($missing,$state); }
  catch (InvalidArgumentException $e) {$actual=false;}
  $ok=$actual===$allowed;
  echo ($ok?'PASS':'FAIL').': '.$label.PHP_EOL;
  if (!$ok) $fail++;
}
exit($fail?1:0);
