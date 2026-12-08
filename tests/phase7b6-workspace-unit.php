<?php
declare(strict_types=1);
/** Fase 7B-6: pengujian shell dan struktur UI, tanpa database. CLI only. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
$root = dirname(__DIR__);
$_SESSION = [];
$dashboard = [
  'today'=>'2026-12-06','generatedAt'=>'06/12/2026 10:00 WIB',
  'startToday'=>1,'waitingCancel'=>2,'booked30'=>5,'paid30'=>150000,
  'recent'=>[],'pending'=>[],'inventoryToday'=>[],
  'bookings7'=>[],'cancellations7'=>[],
];
foreach (range(0,6) as $i) {
  $dashboard['bookings7'][]=['date'=>'2026-12-'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT),'label'=>(string)($i+1).'/12','total'=>0];
  $dashboard['cancellations7'][]=['date'=>'2026-12-'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT),'label'=>(string)($i+1).'/12','total'=>0];
}
$render = static function (string $role, bool $error=false) use ($dashboard, $root):string {
  $group = $role;
  $page = $role;
  $title = 'Ringkasan '.ucfirst($role);
  $user = ['id'=>123,'role'=>$role,'name'=>ucfirst($role).' Contoh QA','email'=>$role.'@example.test'];
  $template = $root.'/resources/views/'.$role.'/'.$role.'.php';
  $dashboard = $error ? null : $dashboard;
  $dashboardError = $error;
  $_GET['r'] = $role.'-dashboard';
  ob_start(); require $root.'/resources/views/layouts/public.php';
  return (string)ob_get_clean();
};
$ok=0;
$check = static function(bool $condition,string $description) use (&$ok):void {
  if (!$condition) {fwrite(STDERR, "FAIL $description\n");exit(1);} $ok++;echo "PASS $description\n";
};
$staff=$render('staff'); $admin=$render('admin');
$check(str_contains($staff,'data-f7w-shell') && str_contains($admin,'data-f7w-shell'),'Shell internal kedua role');
$check(str_contains($staff,'id="f7w-sidebar"') && str_contains($admin,'id="f7w-sidebar"'),'Sidebar bersama kedua role');
$check(str_contains($staff,'data-workspace-open') && str_contains($staff,'aria-expanded="false"'),'Tombol menu mobile dan ARIA');
$check(str_contains($staff,'phase7b6-workspace.css') && str_contains($admin,'phase7b6-workspace.js'),'CSS dan JS workspace terhubung');
$check(str_contains($staff,'Operasional hari ini') && str_contains($admin,'Dashboard usaha'),'Dashboard berbeda sesuai peran');
$check(str_contains($admin,'Tren penyewaan') && !str_contains($staff,'Tren penyewaan'),'Grafik hanya dashboard Admin');
$check(!str_contains($staff,'akun-kelola') && !str_contains($staff,'audit-aktivitas'),'Staff tidak mendapat menu akun internal');
$check(str_contains($admin,'akun-kelola') && str_contains($admin,'audit-aktivitas'),'Admin mendapat menu pengelolaan');
$check(str_contains($staff,'pembatalan-antrean') && str_contains($admin,'perawatan-kelola'),'Menu operasional memiliki tujuan');
$check(str_contains($staff,'id="main"') && str_contains($admin,'href="#main"'),'Landmark dan skip-link');
$check(!str_contains($staff,'href="#"') && !str_contains($admin,'href="#"'),'Tidak ada tautan placeholder');
$check(substr_count($staff,'id="theme-toggle"')===1,'Satu kontrol tema');
$check(str_contains($staff,'role="alert"')===false && str_contains($render('staff',true),'role="alert"'),'Error state jujur Staff');
$check(str_contains($render('admin',true),'Laporan belum dapat dimuat'),'Error state Admin');
$check(str_contains($staff,'Belum ada booking') && str_contains($admin,'Belum ada inventaris alat'),'Empty states');
$check(str_contains($staff,'08.00–17.00 WIB'),'Jam operasional konsisten');
$routes = (string)file_get_contents($root.'/public/index.php');
$sidebar = (string)file_get_contents($root.'/resources/views/components/workspace-sidebar.php');
preg_match_all('/\x27href\x27\s*=>\s*\x27([a-z-]+)\x27/', $sidebar, $found);
foreach ($found[1] as $dest) $check(str_contains($routes,"->get('".$dest."'") , 'Route sidebar: '.$dest);
$css=(string)file_get_contents($root.'/public/assets/css/phase7b6-workspace.css');
$js=(string)file_get_contents($root.'/public/assets/js/phase7b6-workspace.js');
$check(str_contains($css,'@media(max-width:1080px)') && str_contains($css,':focus-visible'),'Breakpoint dan fokus keyboard');
$check(str_contains($js,'Escape') && str_contains($js,'inert') && str_contains($js,"event.key !== 'Tab'"),'Menu mobile Escape, focus-trap, inert');
echo "$ok/$ok PASS Fase 7B-6 (unit/contract, tanpa MySQL)\n";
