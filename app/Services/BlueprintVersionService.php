<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ExaminationBlueprint;

/**
 * Blueprint version lifecycle + blueprint analytics.
 * Publish logic lives in BlueprintService (transactional); this service
 * handles version listing and coverage analytics.
 */
final class BlueprintVersionService
{
    public static function versions(int $blueprintId): array
    {
        return Database::fetchAll(
            'SELECT v.*, (SELECT COUNT(*) FROM examination_attempts a WHERE a.blueprint_version_id = v.id) AS attempts
             FROM blueprint_versions v WHERE v.blueprint_id = ? ORDER BY v.version_number DESC',
            [$blueprintId]
        );
    }

    public static function configOf(int $versionId): ?array
    {
        $row = Database::fetch('SELECT config_json FROM blueprint_versions WHERE id = ?', [$versionId]);
        if (!$row) return null;
        return json_decode($row['config_json'], true);
    }

    /** Real usage analytics for a blueprint. */
    public static function analytics(int $blueprintId): array
    {
        $mostUsed = Database::fetchAll(
            'SELECT q.id, LEFT(q.question_text, 90) AS question_text, COUNT(*) AS times_selected
             FROM examination_questions eq
             JOIN examination_attempts a ON a.id = eq.attempt_id
             JOIN questions q ON q.id = eq.question_id
             WHERE a.blueprint_id = ?
             GROUP BY q.id, q.question_text
             ORDER BY times_selected DESC
             LIMIT 15', [$blueprintId]);

        $unused = Database::fetchAll(
            "SELECT q.id, LEFT(q.question_text, 90) AS question_text, q.difficulty
             FROM questions q
             LEFT JOIN examination_questions eq ON eq.question_id = q.id
             WHERE eq.id IS NULL AND q.status = 'published'
             LIMIT 15");

        $coverage = Database::fetchAll(
            'SELECT c.title AS chapter, COUNT(eq.id) AS selected_questions
             FROM blueprint_chapter_distribution d
             JOIN chapters c ON c.id = d.chapter_id
             LEFT JOIN examination_questions eq ON eq.chapter_id = c.id
             LEFT JOIN examination_attempts a ON a.id = eq.attempt_id AND a.blueprint_id = d.blueprint_id
             WHERE d.blueprint_id = ?
             GROUP BY c.id, c.title', [$blueprintId]);

        $difficultyCoverage = Database::fetchAll(
            'SELECT eq.difficulty, COUNT(*) AS cnt
             FROM examination_questions eq
             JOIN examination_attempts a ON a.id = eq.attempt_id
             WHERE a.blueprint_id = ?
             GROUP BY eq.difficulty', [$blueprintId]);

        return [
            'most_used' => $mostUsed,
            'unused' => $unused,
            'chapter_coverage' => $coverage,
            'difficulty_coverage' => $difficultyCoverage,
        ];
    }

    /** Full blueprint analytics across all published attempts. */
    public static function blueprintCoverageOverview(): array
    {
        return Database::fetchAll(
            "SELECT b.id, b.name, b.status, b.exam_type, b.total_questions,
                    (SELECT COUNT(*) FROM blueprint_versions v WHERE v.blueprint_id = b.id) AS versions,
                    (SELECT COUNT(*) FROM examination_attempts a WHERE a.blueprint_id = b.id) AS attempts
             FROM examination_blueprints b
             ORDER BY b.updated_at DESC");
    }
}
