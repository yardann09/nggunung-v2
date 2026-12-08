<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Services\InventoryInput as In;
$ok=0;$failed=0;
function test3b(string $label,callable $fn): void {global $ok,$failed;try{$fn();echo "PASS: {$label}\n";$ok++;}catch(Throwable $e){echo "FAIL: {$label} ({$e->getMessage()})\n";$failed++;}}
function must3b(bool $condition): void {if(!$condition)throw new RuntimeException('Pemeriksaan tidak sesuai');}
function reject3b(callable $fn): void {try{$fn();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Input tidak ditolak');}
test3b('ID valid',fn()=>must3b(In::id('1')===1 && In::id('157')===157));
test3b('ID invalid ditolak',fn()=>must3b(In::id('0')===null && In::id('-4')===null && In::id('1 OR 1')===null && In::id([])===null));
test3b('Nominal utuh',fn()=>must3b(In::unsigned('150000',1000000000000,'tarif')===150000));
test3b('Stok nol sah',fn()=>must3b(In::unsigned('0',65535,'stok')===0));
test3b('Stok negatif ditolak',fn()=>reject3b(fn()=>In::unsigned('-1',65535,'stok')));
test3b('Stok desimal ditolak',fn()=>reject3b(fn()=>In::unsigned('1.5',65535,'stok')));
test3b('Stok terlalu besar ditolak',fn()=>reject3b(fn()=>In::unsigned('65536',65535,'stok')));
test3b('Nama wajib diisi',fn()=>reject3b(fn()=>In::text('   ',100)));
test3b('Nama panjang ditolak',fn()=>reject3b(fn()=>In::text(str_repeat('a',101),100)));
test3b('Slug stabil',fn()=>must3b(In::slug('Tenda Gunung - 2P')==='tenda-gunung-2p'));
test3b('Komponen valid',fn()=>must3b(In::components(['1','2',''],['2','1','1'])===[1=>2,2=>1]));
test3b('Komponen duplikat ditolak',fn()=>reject3b(fn()=>In::components(['1','1'],['1','1'])));
test3b('Komponen qty nol ditolak',fn()=>reject3b(fn()=>In::components(['2'],['0'])));
test3b('Komponen lebih dari 12 ditolak',fn()=>reject3b(fn()=>In::components(array_fill(0,13,'1'),array_fill(0,13,'1'))));
test3b('Komponen bukan array ditolak',fn()=>reject3b(fn()=>In::components('1','2')));
test3b('Tidak ada import data contoh',function(){must3b(!is_file(dirname(__DIR__).'/database/migrations/002_phase3b_seed.sql'));});
echo "{$ok} PASS, {$failed} FAIL.\n";exit($failed?1:0);
