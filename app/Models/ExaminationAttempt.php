<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class ExaminationAttempt extends Model
{
    protected static string $table = 'examination_attempts';

    public static function forStudent(int $attemptId, int $studentId): ?array
    {
        return Database::fetch(
            'SELECT a.*, e.title, e.exam_type, e.duration_minutes, e.answer_review_enabled, e.passing_marks, e.passing_percentage
             FROM examination_attempts a
             JOIN examinations e ON e.id = a.examination_id
             WHERE a.id = ? AND a.student_id = ?', [$attemptId, $studentId]);
    }

    public static function adminDetail(int $attemptId): ?array
    {
        return Database::fetch(
            'SELECT a.*, e.title, e.exam_type, u.username AS student_username, p.full_name AS student_name,
                    r.final_marks, r.percentage, r.passed, r.correct_answers, r.incorrect_answers, r.unattempted, r.max_marks
             FROM examination_attempts a
             JOIN examinations e ON e.id = a.examination_id
             JOIN users u ON u.id = a.student_id
             LEFT JOIN student_profiles p ON p.user_id = a.student_id
             LEFT JOIN examination_results r ON r.attempt_id = a.id
             WHERE a.id = ?', [$attemptId]);
    }
}
