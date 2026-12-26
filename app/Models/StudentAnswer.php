<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class StudentAnswer extends Model
{
    protected static string $table = 'student_answers';

    public static function mapForAttempt(int $attemptId): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM student_answers WHERE attempt_id = ?', [$attemptId]
        );
        $map = [];
        foreach ($rows as $r) $map[(int) $r['examination_question_id']] = $r;
        return $map;
    }
}
