<?php
declare(strict_types=1);
/** Fase 7B-6.3 · Kontrak header/sidebar workspace, non-DB, CLI only. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
require dirname(__DIR__).'/app/bootstrap.php';
$root=dirname(__DIR__);
$fixture=tempnam(sys_get_temp_dir(),'f7b63-');
if ($fixture === false) { fwrite(STDERR, "FAIL fixture\n"); exit(1); }
file_put_contents($fixture, '<h1>Halaman QA</h1>');
$count=0;
$assert=static function(bool $ok,string $msg)use(&$count):void {
  if (!$ok) throw new RuntimeException('FAIL: '.$msg);
  $count++; echo 'PASS: '.$msg."\n";
};
$render=static function(string $role)use($root,$fixture):string {
  $group=in_array($role,['staff','admin'],true)?$role:'public';
  $page=match($role){'staff'=>'staff','admin'=>'admin','user'=>'account',default=>'home'};
  $template=$fixture; $title='QA Header';
  $user=$role==='guest'?null:['id'=>999,'role'=>$role,'name'=>'QA '.ucfirst($role),'email'=>'test@example.test','is_active'=>1];
  $_GET['r']=$group==='public'?'beranda':$role.'-dashboard';
  ob_start();require $root.'/resources/views/layouts/public.php';return (string)ob_get_clean();
};
try {
  foreach(['staff','admin'] as $role){
    $html=$render($role);
    preg_match('~<header.*?</header>~s',$html,$headerParts);
    preg_match('~<aside class="f7w-sidebar".*?</aside>~s',$html,$sidebarParts);
    $header=$headerParts[0]??'';
    $sidebar=$sidebarParts[0]??'';
    $assert(str_contains($header,'class="f7w-public-cta"'),'CTA desktop pada header: '.$role);
    $assert(str_contains($header,'Lihat katalog publik'),'Teks CTA desktop: '.$role);
    $assert(!str_contains($header,'id="main-nav"'),'Tidak ada navbar tengah duplikat: '.$role);
    $assert(str_contains($sidebar,'f7w-nav-section--public')&&str_contains($sidebar,'Lihat katalog publik'),'Akses katalog sidebar mobile: '.$role);
    $assert(substr_count($header,'id="theme-toggle"')===1,'Kontrol tema tunggal: '.$role);
    $assert(str_contains($header,'id="workspace-account"')&&str_contains($header,'Dashboard '.ucfirst($role)),'Dropdown akun dan dashboard: '.$role);
    $assert(str_contains($sidebar,'Booking &amp; serah-terima')||str_contains($sidebar,'Booking & serah-terima'),'Navigasi pekerjaan tidak hilang: '.$role);
    $assert(str_contains($html,'phase7b6-workspace.css?v=7b6-4'),'Cache buster CSS baru: '.$role);
  }
  $guest=$render('guest');$usr=$render('user');
  $assert(str_contains($guest,'id="main-nav"')&&str_contains($guest,'Sewa Perlengkapan'),'Navigasi Guest tetap ada');
  $assert(str_contains($usr,'id="main-nav"')&&str_contains($usr,'Riwayat sewa'),'Navigasi User tetap ada');
  $css=file_get_contents($root.'/public/assets/css/phase7b6-workspace.css');
  $assert(str_contains($css,'@media (max-width:1080px)')&&str_contains($css,'.f7w-nav-section--public{display:block}'),'Aturan akses katalog mobile terdapat di CSS');
  $assert(str_contains($css,'.is-f7w .site-header a.f7w-public-cta:focus-visible'),'Tombol katalog memiliki focus-visible');
  echo "$count/$count PASS kontrak Fase 7B-6.3\n";
} catch (Throwable $e) {
  fwrite(STDERR,$e->getMessage()."\n");exit(1);
} finally { @unlink($fixture); }
