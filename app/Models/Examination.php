<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Examination extends Model
{
    protected static string $table = 'examinations';

    public static function publishedForStudent(): array
    {
        return Database::fetchAll(
            "SELECT e.*, b.name AS blueprint_name,
                    (SELECT COUNT(*) FROM examination_attempts a
                      WHERE a.examination_id = e.id AND a.student_id = ? AND a.status <> 'in_progress') AS attempts_used
             FROM examinations e
             JOIN examination_blueprints b ON b.id = e.blueprint_id
             WHERE e.status = 'published'
               AND (e.available_from IS NULL OR e.available_from <= NOW())
               AND (e.available_until IS NULL OR e.available_until >= NOW())
             ORDER BY e.created_at DESC",
            [\App\Core\Auth::id() ?? 0]
        );
    }

    public static function attemptCount(int $examId, int $studentId): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM examination_attempts WHERE examination_id = ? AND student_id = ?',
            [$examId, $studentId]
        );
    }
}
