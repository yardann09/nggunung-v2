<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use PDO;
use PDOException;

final class ArticleManager
{
    private static function length(string $s): int
    {
        if (preg_match('/\A[\s\S]*\z/u', $s) !== 1) throw new InvalidArgumentException('Teks harus memakai karakter UTF-8 yang valid.');
        if (function_exists('mb_strlen')) return mb_strlen($s, 'UTF-8');
        $count=preg_match_all('/./us',$s);
        if ($count === false) throw new InvalidArgumentException('Teks tidak valid.');
        return $count;
    }
    public static function validate(array $input): array
    {
        $title = trim((string)($input['title'] ?? ''));
        $slug = strtolower(trim((string)($input['slug'] ?? '')));
        $excerpt = trim((string)($input['excerpt'] ?? ''));
        $body = trim((string)($input['body'] ?? ''));
        $status = (string)($input['status'] ?? 'draft');
        if (self::length($title) < 5 || self::length($title) > 200) {
            throw new InvalidArgumentException('Judul harus memiliki 5–200 karakter.');
        }
        if (strlen($slug) > 180 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
            throw new InvalidArgumentException('Slug harus memakai huruf kecil, angka, dan tanda hubung (maksimal 180 karakter).');
        }
        if (self::length($excerpt) > 500) {
            throw new InvalidArgumentException('Ringkasan maksimal 500 karakter.');
        }
        if (self::length($body) < 50 || self::length($body) > 30000) {
            throw new InvalidArgumentException('Isi artikel harus memiliki 50–30.000 karakter.');
        }
        if (!in_array($status, ['draft','published'], true)) {
            throw new InvalidArgumentException('Pilih status Draf atau Terbit.');
        }
        return compact('title','slug','excerpt','body','status');
    }

    public static function listAll(): array
    {
        $q = Database::connection()->query('SELECT a.id,a.title,a.slug,a.status,a.published_at,a.updated_at,u.name AS author_name FROM articles a LEFT JOIN users u ON u.id=a.author_id ORDER BY a.updated_at DESC,a.id DESC LIMIT 150');
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array
    {
        $q=Database::connection()->prepare('SELECT id,title,slug,excerpt,body,status,published_at FROM articles WHERE id=? LIMIT 1');
        $q->execute([$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function save(?int $id, array $input, int $actor): int
    {
        $data=self::validate($input);
        $db=Database::connection();
        try {
            $db->beginTransaction();
            if ($id !== null) {
                $q=$db->prepare('SELECT id,status,published_at FROM articles WHERE id=? FOR UPDATE');
                $q->execute([$id]);
                $old=$q->fetch(PDO::FETCH_ASSOC);
                if (!$old) throw new InvalidArgumentException('Artikel tidak ditemukan.');
                $published=$data['status']==='published' ? ($old['published_at'] ?? null) : null;
                $q=$db->prepare("UPDATE articles SET title=?,slug=?,excerpt=?,body=?,status=?,published_at=CASE WHEN ?='published' THEN COALESCE(?, UTC_TIMESTAMP()) ELSE NULL END,author_id=? WHERE id=?");
                $q->execute([$data['title'],$data['slug'],$data['excerpt']?:null,$data['body'],$data['status'],$data['status'],$published,$actor,$id]);
                StaffAudit::record($db,$actor,'article_updated','article',$id,['judul'=>$data['title'],'status'=>$data['status']]);
            } else {
                $q=$db->prepare("INSERT INTO articles (author_id,slug,title,excerpt,body,status,published_at) VALUES (?,?,?,?,?,?,CASE WHEN ?='published' THEN UTC_TIMESTAMP() ELSE NULL END)");
                $q->execute([$actor,$data['slug'],$data['title'],$data['excerpt']?:null,$data['body'],$data['status'],$data['status']]);
                $id=(int)$db->lastInsertId();
                StaffAudit::record($db,$actor,'article_created','article',$id,['judul'=>$data['title'],'status'=>$data['status']]);
            }
            $db->commit();
            return $id;
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e->getCode()==='23000') throw new InvalidArgumentException('Slug sudah digunakan oleh artikel lain. Gunakan slug yang berbeda.',0,$e);
            throw $e;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function archive(int $id, ?int $actor = null): void
    {
        $db=Database::connection();
        $q=$db->prepare("UPDATE articles SET status='archived',published_at=NULL WHERE id=? AND status <> 'archived'");
        $q->execute([$id]);
        if ($q->rowCount() !== 1) throw new InvalidArgumentException('Artikel tidak ditemukan atau sudah diarsipkan.');
        if ($actor !== null) StaffAudit::record($db,$actor,'article_archived','article',$id);
    }

    /**
     * Hapus permanen hanya untuk artikel draf/arsip. Artikel terbit harus diarsipkan dulu
     * agar tidak ada halaman publik yang hilang tiba-tiba. Tabel articles tidak dirujuk
     * tabel lain, jadi penghapusan tidak merusak data booking; jejaknya disimpan di audit.
     */
    public static function delete(int $id, int $actor): string
    {
        $db=Database::connection();$db->beginTransaction();
        try {
            $q=$db->prepare('SELECT id,title,slug,status FROM articles WHERE id=? FOR UPDATE');$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new InvalidArgumentException('Artikel tidak ditemukan atau sudah dihapus.');
            if ($row['status']==='published') throw new InvalidArgumentException('Artikel yang sedang terbit tidak dapat dihapus. Arsipkan terlebih dahulu.');
            $q=$db->prepare("DELETE FROM articles WHERE id=? AND status<>'published'");$q->execute([$id]);
            if ($q->rowCount()!==1) throw new InvalidArgumentException('Artikel gagal dihapus karena datanya berubah. Muat ulang halaman.');
            StaffAudit::record($db,$actor,'article_deleted','article',$id,['judul'=>$row['title'],'slug'=>$row['slug'],'status_terakhir'=>$row['status']]);
            $db->commit();return (string)$row['title'];
        } catch (\Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    }
}
