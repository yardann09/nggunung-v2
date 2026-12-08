<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
use App\Services\AccountRules;
use PDO;
use InvalidArgumentException;
use Throwable;
final class AccountAdmin
{
    public static function list(string $query=''): array
    {
        $db=Database::connection();$query=trim($query);
        $sql='SELECT id,name,email,phone,role,is_active,created_at,last_login_at FROM users';
        $params=[];
        if($query!==''){$sql.=' WHERE name LIKE ? OR email LIKE ?';$params=['%'.$query.'%','%'.$query.'%'];}
        $sql.=' ORDER BY id DESC LIMIT 100';
        $q=$db->prepare($sql);$q->execute($params);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    private static function begin(PDO $db):void {$db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');$db->beginTransaction();}
    private static function actor(PDO $db,int $actorId,string $confirmPassword): void
    {
        $q=$db->prepare('SELECT role,is_active,password_hash FROM users WHERE id=? FOR UPDATE');$q->execute([$actorId]);$u=$q->fetch(PDO::FETCH_ASSOC);
        if(!$u||$u['role']!=='admin'||(int)$u['is_active']!==1)throw new InvalidArgumentException('Hanya Admin aktif yang boleh memproses tindakan ini.');
        if($confirmPassword===''||!password_verify($confirmPassword,(string)$u['password_hash']))throw new InvalidArgumentException('Kata sandi Admin tidak cocok.');
    }
    /** Akun internal baru: Staff atau Admin. Akun User dibuat sendiri lewat halaman Daftar. */
    public static function createStaff(int $actorId,string $adminPassword,array $input,string $role='staff'): int
    {
        if(!in_array($role,['staff','admin'],true))throw new InvalidArgumentException('Akun internal hanya boleh berperan Staff atau Admin.');
        $data=AccountRules::newStaff($input);$db=Database::connection();self::begin($db);
        try {
            self::actor($db,$actorId,$adminPassword);
            $q=$db->prepare('INSERT INTO users(name,email,phone,password_hash,role,is_active) VALUES(?,?,?,?,?,1)');
            $q->execute([$data['name'],$data['email'],$data['phone'],password_hash($data['password'],PASSWORD_DEFAULT),$role]);
            $id=(int)$db->lastInsertId();
            StaffAudit::record($db,$actorId,$role==='admin'?'admin_created':'staff_created','user',$id,['role'=>$role,'email'=>$data['email']]);
            $db->commit();return $id;
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    /** Cegah sistem kehilangan Admin aktif terakhir. Dipanggil saat baris target sudah dikunci. */
    private static function assertAnotherActiveAdmin(PDO $db,int $targetId): void
    {
        $q=$db->prepare("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1 AND id<>? FOR UPDATE");$q->execute([$targetId]);
        if((int)$q->fetchColumn()<1)throw new InvalidArgumentException('Minimal harus ada satu Admin aktif lain.');
    }
    public static function updateRole(int $actorId,int $targetId,string $adminPassword,string $role):string
    {
        $role=AccountRules::newRole($role);$db=Database::connection();self::begin($db);
        try{
            self::actor($db,$actorId,$adminPassword);
            if($targetId===$actorId)throw new InvalidArgumentException('Tidak dapat mengubah role akun sendiri.');
            $q=$db->prepare('SELECT id,role,is_active FROM users WHERE id=? FOR UPDATE');$q->execute([$targetId]);$user=$q->fetch(PDO::FETCH_ASSOC);
            if(!$user)throw new InvalidArgumentException('Akun tidak ditemukan.');
            if($user['role']===$role){$db->commit();return 'unchanged';}
            if($user['role']==='admin' && (int)$user['is_active']===1)self::assertAnotherActiveAdmin($db,$targetId);
            $q=$db->prepare('UPDATE users SET role=? WHERE id=? AND role=?');$q->execute([$role,$targetId,$user['role']]);
            if($q->rowCount()!==1)throw new InvalidArgumentException('Role akun telah berubah. Muat ulang halaman.');
            StaffAudit::record($db,$actorId,'account_role_changed','user',$targetId,['from'=>$user['role'],'to'=>$role]);
            $db->commit();return 'updated';
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public static function updateActive(int $actorId,int $targetId,string $adminPassword,bool $enabled):string
    {
        $db=Database::connection();self::begin($db);
        try{
            self::actor($db,$actorId,$adminPassword);
            if($targetId===$actorId)throw new InvalidArgumentException('Tidak dapat menonaktifkan atau mengaktifkan akun sendiri.');
            $q=$db->prepare('SELECT id,role,is_active FROM users WHERE id=? FOR UPDATE');$q->execute([$targetId]);$user=$q->fetch(PDO::FETCH_ASSOC);
            if(!$user)throw new InvalidArgumentException('Akun tidak ditemukan.');
            if((int)$user['is_active']===($enabled?1:0)){$db->commit();return 'unchanged';}
            if(!$enabled && $user['role']==='admin')self::assertAnotherActiveAdmin($db,$targetId);
            $q=$db->prepare('UPDATE users SET is_active=? WHERE id=? AND is_active=?');$q->execute([$enabled?1:0,$targetId,$enabled?0:1]);
            if($q->rowCount()!==1)throw new InvalidArgumentException('Status akun telah berubah. Muat ulang.');
            StaffAudit::record($db,$actorId,$enabled?'account_enabled':'account_disabled','user',$targetId,['role'=>$user['role']]);
            $db->commit();return 'updated';
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
