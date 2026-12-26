<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Chapter extends Model
{
    protected static string $table = 'chapters';

    public static function ordered(string $status = ''): array
    {
        $sql = 'SELECT * FROM chapters';
        $params = [];
        if ($status !== '') { $sql .= ' WHERE status = ?'; $params[] = $status; }
        $sql .= ' ORDER BY display_order, id';
        return \App\Core\Database::fetchAll($sql, $params);
    }

    public static function nextOrder(): int
    {
        return (int) \App\Core\Database::value('SELECT COALESCE(MAX(display_order), 0) + 1 FROM chapters');
    }
}
