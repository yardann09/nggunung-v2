<?php
declare(strict_types=1);
/** Kontrak fitur hapus permanen artikel & kategori (tanpa MySQL). Jalankan: php tests/hapus-permanen-unit.php */
$root=dirname(__DIR__);$pass=0;$fail=0;
function cek(bool $ok,string $label):void{global $pass,$fail;echo ($ok?'PASS: ':'FAIL: ').$label.PHP_EOL;$ok?$pass++:$fail++;}
$routes=(string)file_get_contents($root.'/public/index.php');
$artCtl=(string)file_get_contents($root.'/app/Controllers/ArticleManagementController.php');
$invCtl=(string)file_get_contents($root.'/app/Controllers/InventoryAdminController.php');
$artModel=(string)file_get_contents($root.'/app/Models/ArticleManager.php');
$invModel=(string)file_get_contents($root.'/app/Models/InventoryManager.php');
$audit=(string)file_get_contents($root.'/app/Models/StaffAudit.php');
$artView=(string)file_get_contents($root.'/resources/views/staff/article-manager.php');
$catView=(string)file_get_contents($root.'/resources/views/staff/categories.php');
cek(str_contains($routes,"\$router->post('artikel-hapus'")&&!str_contains($routes,"\$router->get('artikel-hapus'"),'Rute artikel-hapus hanya POST');
cek(str_contains($routes,"\$router->post('kategori-hapus'")&&!str_contains($routes,"\$router->get('kategori-hapus'"),'Rute kategori-hapus hanya POST');
$artDel=substr($artCtl,(int)strpos($artCtl,'public function delete'));
$catDel=substr($invCtl,(int)strpos($invCtl,'public function categoryDelete'),700);
cek(str_contains($artDel,"Guards::requireRole('admin')")&&str_contains($artDel,'Csrf::requireValid()'),'Hapus artikel: khusus Admin + CSRF');
cek(str_contains($catDel,"Guards::requireRole('admin')")&&str_contains($catDel,'Csrf::requireValid()'),'Hapus kategori: khusus Admin + CSRF');
cek(str_contains($artDel,"confirm_delete")&&str_contains($catDel,"confirm_delete"),'Kedua penghapusan wajib centang konfirmasi');
cek(str_contains($artModel,'FOR UPDATE')&&str_contains($artModel,"\$row['status']==='published'")&&str_contains($artModel,"DELETE FROM articles WHERE id=? AND status<>'published'"),'Artikel terbit tidak dapat dihapus (cek di PHP dan di SQL)');
cek(str_contains($invModel,"SELECT COUNT(*) FROM products WHERE category_id=?")&&str_contains($invModel,"getCode()==='23000'"),'Kategori yang dipakai produk ditolak (cek PHP + FK RESTRICT)');
cek(substr_count($artModel.$invModel,'beginTransaction')>=2&&str_contains($artModel,'rollBack')&&str_contains($invModel,'rollBack'),'Penghapusan memakai transaksi + rollback');
cek(str_contains($audit,"'article_deleted'")&&str_contains($audit,"'category_deleted'")&&str_contains($artModel,"'article_deleted'")&&str_contains($invModel,"'category_deleted'"),'Penghapusan tercatat di audit aktivitas');
cek(str_contains($artView,"\$user['role']==='admin' && \$row['status']!=='published'")&&str_contains($artView,'artikel-hapus'),'Tombol hapus artikel hanya untuk Admin & artikel non-terbit');
cek(str_contains($catView,"(int)\$c['products_count']===0")&&str_contains($catView,'kategori-hapus'),'Tombol hapus kategori hanya untuk kategori tanpa produk');
cek(substr_count($artView,'name="_csrf"')>=2&&substr_count($catView,'name="_csrf"')>=1,'Form hapus membawa token CSRF');
echo "Ringkasan: {$pass} PASS, {$fail} FAIL".PHP_EOL;exit($fail===0?0:1);
