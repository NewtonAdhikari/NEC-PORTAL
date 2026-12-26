<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class SyllabusTopic extends Model
{
    protected static string $table = 'syllabus_topics';

    public static function byUnit(int $unitId, string $status = ''): array
    {
        $sql = 'SELECT * FROM syllabus_topics WHERE unit_id = ?';
        $params = [$unitId];
        if ($status !== '') { $sql .= ' AND status = ?'; $params[] = $status; }
        $sql .= ' ORDER BY display_order, id';
        return \App\Core\Database::fetchAll($sql, $params);
    }
}
