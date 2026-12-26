<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class ExaminationResult extends Model
{
    protected static string $table = 'examination_results';

    public static function byStudent(int $studentId, int $limit = 50, int $offset = 0): array
    {
        return Database::fetchAll(
            'SELECT r.*, a.attempt_number, a.status AS attempt_status, a.started_at, a.submitted_at,
                    e.title AS exam_title, e.exam_type
             FROM examination_results r
             JOIN examination_attempts a ON a.id = r.attempt_id
             JOIN examinations e ON e.id = r.examination_id
             WHERE r.student_id = ?
             ORDER BY r.calculated_at DESC
             LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            [$studentId]
        );
    }
}
