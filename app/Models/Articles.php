<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use PDO;

final class Articles
{
    public static function published(): array
    {
        $stmt = Database::connection()->query("SELECT slug, title, excerpt, published_at
          FROM articles WHERE status = 'published' AND published_at IS NOT NULL
          AND published_at <= UTC_TIMESTAMP() ORDER BY published_at DESC, id DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findPublished(string $slug): ?array
    {
        $stmt = Database::connection()->prepare("SELECT slug, title, excerpt, body, published_at
          FROM articles WHERE slug = ? AND status = 'published'
          AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP() LIMIT 1");
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
