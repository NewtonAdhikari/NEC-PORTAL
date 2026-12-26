<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class ExaminationQuestion extends Model
{
    protected static string $table = 'examination_questions';

    public static function forAttempt(int $attemptId): array
    {
        return Database::fetchAll(
            'SELECT * FROM examination_questions WHERE attempt_id = ? ORDER BY display_order, id',
            [$attemptId]
        );
    }
}
