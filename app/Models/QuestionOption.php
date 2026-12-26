<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class QuestionOption extends Model
{
    protected static string $table = 'question_options';

    public static function forQuestion(int $questionId): array
    {
        return Database::fetchAll(
            'SELECT * FROM question_options WHERE question_id = ? ORDER BY display_order, id',
            [$questionId]
        );
    }

    public static function correctKey(int $questionId): ?string
    {
        $row = Database::fetch(
            'SELECT option_key FROM question_options WHERE question_id = ? AND is_correct = 1 LIMIT 1',
            [$questionId]
        );
        return $row['option_key'] ?? null;
    }
}
