<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__);
require_once $root.'/app/Models/CancellationWorkflow.php';
use App\Models\CancellationWorkflow as C;
$ok=0;$fail=0;
function t5b(bool $result,string $label):void{global $ok,$fail;echo ($result?'PASS':'FAIL').': '.$label."\n";$result?$ok++:$fail++;}
function throws5b(callable $call):bool{try{$call();return false;}catch(InvalidArgumentException){return true;}}
t5b(C::reason('Perjalanan dibatalkan sementara')==='Perjalanan dibatalkan sementara','Alasan valid diterima');
t5b(throws5b(fn()=>C::reason('pendek')),'Alasan terlalu pendek ditolak');
t5b(throws5b(fn()=>C::reason(str_repeat('x',1001))),'Alasan terlalu panjang ditolak');
t5b(throws5b(fn()=>C::reason([])),'Alasan array ditolak');
t5b(C::reviewNote('Disetujui dengan catatan')==='Disetujui dengan catatan','Catatan keputusan valid');
t5b(throws5b(fn()=>C::reviewNote('x')),'Catatan keputusan pendek ditolak');
t5b(C::amount('0',60000)===0,'Refund simulasi nol diperbolehkan');
t5b(C::amount('60000',60000)===60000,'Refund maksimal sesuai nilai booking');
t5b(throws5b(fn()=>C::amount('60001',60000)),'Refund melebihi total ditolak');
t5b(throws5b(fn()=>C::amount('-10',60000)),'Refund negatif ditolak');
t5b(throws5b(fn()=>C::amount('10.5',60000)),'Refund pecahan ditolak');
t5b(throws5b(fn()=>C::amount('010',60000)),'Refund dengan nol di depan ditolak');
t5b(throws5b(fn()=>C::amount('1000000000000000',60000)),'Refund terlampau besar ditolak');
$model=(string)file_get_contents($root.'/app/Models/CancellationWorkflow.php');
$ctl=(string)file_get_contents($root.'/app/Controllers/CancellationController.php');
$routes=(string)file_get_contents($root.'/public/index.php');
$layout=(string)file_get_contents($root.'/resources/views/layouts/public.php');
$history=(string)file_get_contents($root.'/resources/views/user/booking-history.php');
$ops=(string)file_get_contents($root.'/resources/views/staff/operations-list.php');
$schema=(string)file_get_contents($root.'/database/migrations/001_existing_schema.sql');
t5b(str_contains($model,"WHERE id=? AND user_id=? FOR UPDATE"),'Pengajuan mengunci booking milik User');
t5b(str_contains($model,"SELECT id,status,payment_status,total_price,picked_up_at FROM bookings WHERE id=? FOR UPDATE"),'Keputusan mengunci booking');
t5b(str_contains($model,"WHERE id=? FOR UPDATE")&&str_contains($model,"SELECT id,booking_id,status FROM cancellation_requests"),'Keputusan mengunci permohonan');
t5b(str_contains($model,"status='cancellation_pending'")&&str_contains($model,"status='confirmed'"),'Transisi pengajuan dan penolakan tersedia');
t5b(str_contains($model,"status='cancelled'")&&str_contains($model,"released_at=UTC_TIMESTAMP()"),'Persetujuan membatalkan booking dan melepas alokasi');
t5b(str_contains($model,"cancellation_requested")&&str_contains($model,"cancellation_approved")&&str_contains($model,"cancellation_rejected"),'Audit keputusan tersedia');
t5b(str_contains($model,"refund_administrative_recorded")&&str_contains($model,"real_money_transferred'=>false"),'Refund hanya administrasi simulasi');
t5b(str_contains($model,"$".'db->rollBack()')&&str_contains($model,"$".'db->commit()'),'Transaksi memiliki commit/rollback');
t5b(str_contains($ctl,"Guards::requireRole('user')")&&str_contains($ctl,"Guards::requireRole('staff','admin')"),'Otorisasi User dan Staff/Admin');
t5b(substr_count($ctl,'Csrf::requireValid()')===2,'POST pengajuan dan keputusan memakai CSRF');
t5b(str_contains($ctl,"'confirm_review'")&&str_contains($ctl,"'ack'"),'Konfirmasi tindakan juga dicek server');
t5b(str_contains($ctl, 'Workflow::request($id,(int)$user') && str_contains($ctl, 'Workflow::decide($id,(int)$user'), 'Identitas user dipakai saat mutasi');
foreach(['pembatalan','pembatalan-kirim','pembatalan-saya','pembatalan-antrean','pembatalan-detail','pembatalan-keputusan'] as $route){t5b(substr_count($routes,"'".$route."'")===1,'Route '.$route.' terpasang tepat sekali');}
t5b(str_contains($layout,'assets/css/phase5b-cancellation.css'),'CSS Fase 5B ditautkan');
t5b(str_contains($layout,'assets/js/phase5b-cancellation.js'),'JS pencegah klik ganda ditautkan');
t5b(str_contains($history,"url('pembatalan-saya')")&&str_contains($history,"url('pembatalan',['id'"),'Riwayat memuat tautan pembatalan');
t5b(str_contains($ops,"url('pembatalan-antrean')"),'Antrean operasional memuat tautan pembatalan');
t5b(str_contains($schema,'CREATE TABLE `cancellation_requests`')&&str_contains($schema,'CREATE TABLE `booking_events`'),'Tidak membutuhkan tabel baru');
echo "\nRingkasan: PASS=$ok FAIL=$fail\n";exit($fail?1:0);
