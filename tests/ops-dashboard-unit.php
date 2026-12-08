<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Models\OperationsDashboard;

$tests = 0;
$assert = static function (bool $ok, string $name) use (&$tests): void {
    if (!$ok) { fwrite(STDERR, "FAIL: $name\n"); exit(1); }
    echo "PASS: $name\n"; $tests++;
};
$first = new DateTimeImmutable('2026-11-16', new DateTimeZone('Asia/Jakarta'));
$series = OperationsDashboard::dailySeries([
    ['local_day'=>'2026-11-16','total'=>'2'],
    ['local_day'=>'2026-11-20','total'=>'3'],
    ['local_day'=>'2026-11-22','total'=>'1'],
], $first);
$assert(count($series) === 7, 'Seri berisi 7 hari');
$assert($series[0]['date']==='2026-11-16' && $series[0]['total']===2, 'Awal periode benar');
$assert($series[1]['total']===0, 'Hari tanpa aktivitas diisi nol (bukan booking rekaan)');
$assert($series[4]['total']===3 && $series[6]['total']===1, 'Hitungan data nyata ditampilkan');
$assert(array_sum(array_column($series,'total'))===6, 'Jumlah tidak berubah');
$root = dirname(__DIR__);
$routes = file_get_contents($root.'/public/index.php');
$controller = file_get_contents($root.'/app/Controllers/OperationsDashboardController.php');
$assert(str_contains($routes,"OperationsDashboardController(),'staff'") && str_contains($routes,"OperationsDashboardController(),'admin'"), 'Route Staff/Admin memakai controller operasional');
$assert(str_contains($controller,"requireRole('staff', 'admin')") && str_contains($controller,"requireRole('admin')"), 'Role guard tetap di server');
$staffView = file_get_contents($root.'/resources/views/staff/staff.php');
$adminView = file_get_contents($root.'/resources/views/admin/admin.php');
$assert(str_contains($staffView,'data-operations-dashboard="staff"') && str_contains($adminView,'data-operations-dashboard="admin"'), 'View berbeda menurut role');
$assert(str_contains($adminView,'ops-chart.php') && !str_contains($staffView,'ops-chart.php'), 'Grafik tambahan khusus Admin');
$assert(str_contains(file_get_contents($root.'/app/Models/OperationsDashboard.php'),"b.status IN ('confirmed','cancellation_pending','ongoing')"), 'Alokasi mengecualikan pembatalan selesai');
echo "$tests/$tests pengujian Fase 3C lulus. Ini bukan uji MySQL lokal.\n";
