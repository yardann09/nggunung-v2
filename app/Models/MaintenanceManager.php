<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use App\Services\MaintenanceRules as Rules;
use PDO;
use Throwable;
use InvalidArgumentException;
final class MaintenanceManager {
 public static function listing():array {$q=Database::connection()->query("SELECT m.id,m.inventory_id,m.quantity,m.missing_units,m.reason,m.status,m.opened_at,m.resolved_at,p.name AS product_name,r.id AS replacement_id,r.status AS replacement_status FROM maintenance_records m JOIN inventory i ON i.id=m.inventory_id JOIN products p ON p.id=i.product_id LEFT JOIN replacement_cases r ON r.maintenance_record_id=m.id ORDER BY (m.status='resolved') ASC,m.id DESC LIMIT 100");return $q->fetchAll(PDO::FETCH_ASSOC);}
 private static function transaction(PDO $db):void {$db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');$db->beginTransaction();}
 /** Untuk unit hilang, penerimaan pengganti wajib tercatat sebelum stok dapat dilepas. */
 public static function assertReplacementReady(int $missingUnits, ?string $replacementStatus):void {
  if ($missingUnits>0 && $replacementStatus!=='received') {
   throw new InvalidArgumentException('Unit hilang hanya boleh diselesaikan setelah pengganti diterima dan diperiksa.');
  }
 }
 public static function resolve(int $id,int $actor,string $note):string {
  $note=Rules::note($note);$db=Database::connection();self::transaction($db);
  try {$q=$db->prepare('SELECT id,inventory_id,quantity,missing_units,status FROM maintenance_records WHERE id=? FOR UPDATE');$q->execute([$id]);$m=$q->fetch(PDO::FETCH_ASSOC);if(!$m)throw new InvalidArgumentException('Catatan perawatan tidak ditemukan.');if($m['status']==='resolved'){$db->commit();return 'already_resolved';}
   $q=$db->prepare('SELECT status FROM replacement_cases WHERE maintenance_record_id=? FOR UPDATE');
   $q->execute([$id]);$replacement=$q->fetch(PDO::FETCH_ASSOC);
   self::assertReplacementReady((int)$m['missing_units'], is_array($replacement)?(string)$replacement['status']:null);
   if ((int)$m['missing_units']===0 && is_array($replacement) && $replacement['status']==='requested') {
    throw new InvalidArgumentException('Kewajiban penggantian masih terbuka; selesaikan atau batalkan dahulu.');
   }
   $q=$db->prepare('SELECT maintenance_units FROM inventory WHERE id=? FOR UPDATE');$q->execute([$m['inventory_id']]);$stock=$q->fetch(PDO::FETCH_ASSOC);if(!$stock||(int)$stock['maintenance_units']<(int)$m['quantity'])throw new InvalidArgumentException('Stok perawatan tidak konsisten.');
   $q=$db->prepare("UPDATE maintenance_records SET status='resolved',resolved_by_user_id=?,resolved_at=UTC_TIMESTAMP(),resolution_note=? WHERE id=? AND status IN ('open','in_progress')");$q->execute([$actor,$note,$id]);if($q->rowCount()!==1)throw new InvalidArgumentException('Catatan berubah.');
   $q=$db->prepare('UPDATE inventory SET maintenance_units=maintenance_units-? WHERE id=? AND maintenance_units>=?');$q->execute([$m['quantity'],$m['inventory_id'],$m['quantity']]);if($q->rowCount()!==1)throw new InvalidArgumentException('Gagal mengurangi unit perawatan.');
   $q=$db->prepare("INSERT INTO inventory_movements(inventory_id,movement_type,delta_total,delta_maintenance,reference_type,reference_id,actor_user_id,note) VALUES(?,'maintenance_resolved',0,?,'maintenance_record',?,?,?)");$q->execute([$m['inventory_id'],-(int)$m['quantity'],$id,$actor,$note]);
   StaffAudit::record($db,$actor,'maintenance_resolved','maintenance_record',$id,['quantity'=>(int)$m['quantity']]);$db->commit();return 'resolved';
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 public static function requestReplacement(int $id,int $actor,string $note):string {
  $note=Rules::note($note);$db=Database::connection();self::transaction($db);
  try {$q=$db->prepare('SELECT id,quantity,status FROM maintenance_records WHERE id=? FOR UPDATE');$q->execute([$id]);$m=$q->fetch(PDO::FETCH_ASSOC);if(!$m||$m['status']==='resolved')throw new InvalidArgumentException('Hanya perawatan terbuka yang dapat diajukan penggantian.');
   $q=$db->prepare('SELECT id FROM replacement_cases WHERE maintenance_record_id=?');$q->execute([$id]);if($q->fetch())throw new InvalidArgumentException('Penggantian untuk catatan ini sudah pernah dibuat.');
   $q=$db->prepare("INSERT INTO replacement_cases(maintenance_record_id,quantity,reason,status,created_by_user_id) VALUES(?,?,?,'requested',?)");$q->execute([$id,(int)$m['quantity'],$note,$actor]);$caseId=(int)$db->lastInsertId();
   StaffAudit::record($db,$actor,'replacement_requested','replacement_case',$caseId,['maintenance_id'=>$id,'quantity'=>(int)$m['quantity']]);$db->commit();return 'requested';
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 public static function closeReplacement(int $id,int $actor,string $status,string $note):string {
  if(!in_array($status,['received','cancelled'],true))throw new InvalidArgumentException('Keputusan tidak valid.');$note=Rules::note($note);$db=Database::connection();self::transaction($db);
  try {$q=$db->prepare('SELECT id,status FROM replacement_cases WHERE id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!$r)throw new InvalidArgumentException('Penggantian tidak ditemukan.');if($r['status']!=='requested'){$db->commit();return 'already_closed';}
   $q=$db->prepare("UPDATE replacement_cases SET status=?,closed_by_user_id=?,closed_at=UTC_TIMESTAMP(),resolution_note=? WHERE id=? AND status='requested'");$q->execute([$status,$actor,$note,$id]);if($q->rowCount()!==1)throw new InvalidArgumentException('Status telah berubah.');
   StaffAudit::record($db,$actor,$status==='received'?'replacement_received':'replacement_cancelled','replacement_case',$id,['status'=>$status]);$db->commit();return $status;
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
}
