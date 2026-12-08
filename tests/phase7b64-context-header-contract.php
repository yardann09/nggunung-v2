<?php
declare(strict_types=1);
/** Fase 7B-6.4: non-database header contract. CLI-only. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require dirname(__DIR__) . '/app/bootstrap.php';
$root=dirname(__DIR__);
$fixture=tempnam(sys_get_temp_dir(),'f7b64-');
if (!$fixture) { exit(1); }
file_put_contents($fixture,'<h1>Fixture konten</h1>');
$total=0;
function check64(bool $condition,string $message):void {global $total; if(!$condition) throw new RuntimeException($message); $total++;echo "PASS: $message\n";}
function render64(?string $role,string $group,string $page,string $route,string $template):string {
  $_GET['r']=$route;
  $user=$role===null?null:['id'=>42,'role'=>$role,'name'=>'QA '.ucfirst($role),'email'=>'qa@example.test'];
  $title='QA Navigation';
  ob_start();require dirname(__DIR__).'/resources/views/layouts/public.php';return (string)ob_get_clean();
}
try {
 foreach(['staff','admin'] as $role) {
   $workspace=render64($role,$role,$role,$role.'-dashboard',$fixture);
   $public=render64($role,'public','catalog','katalog',$fixture);
   preg_match('~<header.*?</header>~s',$workspace,$w);
   preg_match('~<header.*?</header>~s',$public,$p);
   $wh=$w[0]??''; $ph=$p[0]??'';
   check64(substr_count($wh,'class="f7w-public-cta"')===1,"Workspace $role punya satu tombol katalog");
   check64(!str_contains($wh,'id="main-nav"'),"Workspace $role tanpa nav publik duplikat");
   check64(!str_contains($ph,'class="f7w-public-cta"'),"Halaman katalog publik $role tanpa tombol katalog berulang");
   check64(str_contains($ph,'id="main-nav"')&&str_contains($ph,'Sewa Perlengkapan'),"Halaman publik $role menampilkan menu publik");
   check64(str_contains($ph,'Dashboard '.ucfirst($role)),"Dropdown akun $role tetap menuju dashboard");
   // Fase 7B-6.13: di halaman publik selain Beranda, kontrol tema ada di drawer (satu kontrol total).
   check64(substr_count($ph,'id="theme-toggle"')+substr_count($ph,'id="drawer-theme-toggle"')===1,"Halaman publik $role punya satu kontrol tema");
   check64(str_contains($workspace,'f7w-nav-section--public'),"Sidebar workspace $role mempertahankan katalog mobile");
 }
 foreach ([null,'user'] as $role) {
   $html=render64($role,'public','home','beranda',$fixture);
   check64(!str_contains($html,'class="f7w-public-cta"'),'Tidak ada tombol katalog ekstra pada '.($role??'guest'));
   check64(str_contains($html,'id="main-nav"'),'Menu publik '.($role??'guest').' tetap ada');
 }
 $css=file_get_contents($root.'/public/assets/css/phase7b64-context-header.css');
 check64(str_contains($css,'grid-template-columns')&&str_contains($css,"a[aria-current='page']"),'Style tab desktop dan penanda aktif ditemukan');
 check64(str_contains($css,'focus-visible')&&str_contains($css,'prefers-reduced-motion'),'Focus keyboard dan reduced-motion ditemukan');
 echo "$total/$total PASS Fase 7B-6.4\n";
} catch (Throwable $e) {fwrite(STDERR,"FAIL: {$e->getMessage()}\n");exit(1);} finally {@unlink($fixture);}
