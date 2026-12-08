<?php
// Sekali pakai. Letakkan file ini di folder public/, dan update-hapus.zip di folder htdocs (satu tingkat di atas public).
// Zip diekstrak ke htdocs, lalu zip dan file ini dihapus otomatis.
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');
$dir=dirname(__DIR__);$zipPath=$dir.'/update-hapus.zip';
if(!is_file($zipPath)&&is_file(__DIR__.'/update-hapus.zip'))$zipPath=__DIR__.'/update-hapus.zip';
if(!is_dir($dir.'/app')||!is_dir($dir.'/public')){echo "Letakkan file ini di dalam folder public.\n";exit;}
if(!is_file($zipPath)){echo "update-hapus.zip tidak ditemukan di htdocs maupun public.\n";@unlink(__FILE__);exit;}
$zip=new ZipArchive();
if($zip->open($zipPath)!==true){echo "Zip gagal dibuka.\n";exit;}
$ok=0;
for($i=0;$i<$zip->numFiles;$i++){
  $name=$zip->getNameIndex($i);
  if($name===false||str_contains($name,'..')||str_starts_with($name,'/')){echo "Dilewati: $name\n";continue;}
  if(str_ends_with($name,'/'))continue;
  $target=$dir.'/'.$name;if(!is_dir(dirname($target)))mkdir(dirname($target),0755,true);
  if(file_put_contents($target,$zip->getFromIndex($i))!==false){$ok++;echo "OK  $name\n";}else{echo "GAGAL  $name\n";}
}
$zip->close();@unlink($zipPath);@unlink(__FILE__);
echo "\nSelesai: $ok file diperbarui. Zip dan pasang-update.php sudah dihapus otomatis.\n";
