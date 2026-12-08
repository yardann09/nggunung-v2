<?php
declare(strict_types=1);
/** HTML screenshot offline internal pages; no database writes. CLI only. */
if(PHP_SAPI !== 'cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
$target=$argv[1]??'operasional';
$pages=[
'operasional'=>['staff','operations-list','ops-list'],
'pembatalan-antrean'=>['staff','cancellation-queue','p5b-queue'],
'inventaris'=>['staff','inventory-list','inventory'],
'kategori'=>['staff','categories','categories'],
'artikel-kelola'=>['staff','article-manager','article-manager'],
'perawatan-kelola'=>['staff','maintenance','p5c3-maintenance'],
'akun-kelola'=>['admin','accounts','p5c2-accounts'],
'audit-aktivitas'=>['admin','audit','p5c2-audit'],
];
if(!isset($pages[$target]))exit(1);
[$group,$view,$page]=$pages[$target];
$user=['id'=>200,'role'=>$group,'name'=>$group==='staff'?'Staff QA':'Admin QA','email'=>'qa@example.test'];
$rows=[];$products=[];$categories=[];$flash=null;$notice=null;$filterQ='';$filterStatus='all';$search='';$errors=[];$title='QA '.$target;
$_SESSION=[];$_GET['r']=$target;
$template=dirname(__DIR__).'/resources/views/'.$group.'/'.$view.'.php';
require dirname(__DIR__).'/resources/views/layouts/public.php';
