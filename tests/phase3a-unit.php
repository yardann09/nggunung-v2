<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\RentalDates;
$root=dirname(__DIR__);
$checks=[
 'Produk memakai validasi tanggal inklusif'=> RentalDates::validate('2026-11-23','2026-11-25',new DateTimeImmutable('2026-11-22'))['days']===3,
 'View detail produk tersedia'=>is_file($root.'/resources/views/public/product-detail.php'),
 'View artikel tersedia'=>is_file($root.'/resources/views/public/articles.php')&&is_file($root.'/resources/views/public/article-detail.php'),
 'Controller artikel tersedia'=>class_exists(App\Controllers\ArticleController::class),
 'Model artikel tersedia'=>class_exists(App\Models\Articles::class),
 'Route produk ditambahkan'=>str_contains((string)file_get_contents($root.'/public/index.php'),"\$router->get('produk'"),
 'Route artikel ditambahkan'=>str_contains((string)file_get_contents($root.'/public/index.php'),"\$router->get('artikel'"),
 'CSS halaman publik ditautkan'=>str_contains((string)file_get_contents($root.'/resources/views/layouts/public.php'),'phase3a-public.css'),
];
$fail=0;
foreach($checks as $name=>$ok){echo ($ok?'PASS: ':'FAIL: ').$name."\n";$fail+=(int)!$ok;}
echo (count($checks)-$fail).'/'.count($checks)." pemeriksaan berhasil.\n";
exit($fail?1:0);
