<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Unit extends Model
{
    protected static string $table = 'units';

    public static function byChapter(int $chapterId, string $status = ''): array
    {
        $sql = 'SELECT * FROM units WHERE chapter_id = ?';
        $params = [$chapterId];
        if ($status !== '') { $sql .= ' AND status = ?'; $params[] = $status; }
        $sql .= ' ORDER BY display_order, id';
        return \App\Core\Database::fetchAll($sql, $params);
    }
}
