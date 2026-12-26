<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ExaminationBlueprint;
use App\Models\BlueprintVersion;
use App\Models\Examination;

/**
 * Blueprint validation, publication and immutable versioning.
 */
final class BlueprintService
{
    /** @return array{ok: bool, errors: array<string,string>} */
    public static function validate(array $data, array $dists): array
    {
        $errors = [];
        $total = (int) ($data['total_questions'] ?? 0);
        if ($total <= 0) $errors['total_questions'] = 'Total questions must be greater than zero.';
        if ((int) ($data['duration_minutes'] ?? 0) <= 0) $errors['duration_minutes'] = 'Duration must be greater than zero.';
        if (!in_array($data['exam_type'] ?? '', ['unit', 'chapter', 'mock', 'custom'], true)) {
            $errors['exam_type'] = 'Invalid examination type.';
        }

        // Difficulty percentages
        $pct = [];
        foreach ($dists['difficulties'] as $d) $pct[$d['difficulty']] = (float) $d['percentage'];
        if (!empty($pct)) {
            if (!DifficultyDistributionService::validatePercentages($pct)) {
                $errors['difficulty'] = 'Difficulty percentages must total 100%.';
            }
        }

        // Scope allocation sum must equal total questions
        if (!empty($dists['chapters'])) {
            $sum = array_sum(array_map(fn($r) => (int) $r['question_count'], $dists['chapters']));
            if ($sum !== $total) {
                $errors['chapters'] = "Chapter allocations sum to {$sum} but the blueprint requires {$total} questions.";
            }
        } elseif (!empty($dists['units'])) {
            $sum = array_sum(array_map(fn($r) => (int) $r['question_count'], $dists['units']));
            if ($sum !== $total) {
                $errors['units'] = "Unit allocations sum to {$sum} but the blueprint requires {$total} questions.";
            }
        } elseif (empty($dists['topics'])) {
            // global selection only - allowed, availability check covers it
        }

        // Chapter + unit combined: unit sums per chapter must equal chapter allocations
        if (!empty($dists['chapters']) && !empty($dists['units'])) {
            $chapterAlloc = [];
            foreach ($dists['chapters'] as $c) $chapterAlloc[(int) $c['chapter_id']] = (int) $c['question_count'];
            $unitSum = [];
            foreach ($dists['units'] as $u) {
                $cid = (int) $u['chapter_id'];
                $unitSum[$cid] = ($unitSum[$cid] ?? 0) + (int) $u['question_count'];
            }
            foreach ($chapterAlloc as $cid => $alloc) {
                if (($unitSum[$cid] ?? 0) !== $alloc) {
                    $errors['units'] = 'Unit allocations within each chapter must equal the chapter allocation (chapter #' . $cid . ').';
                    break;
                }
            }
        }

        return ['ok' => $errors === [], 'errors' => $errors];
    }

    /**
     * Publish a blueprint: validate, analyze availability, freeze an immutable
     * version, and create the exam instance students see.
     *
     * @return array{ok: bool, error: ?string, version_id: ?int, exam_id: ?int, availability: ?array}
     */
    public static function publish(int $blueprintId, int $adminId): array
    {
        $bp = ExaminationBlueprint::find($blueprintId);
        if (!$bp) return ['ok' => false, 'error' => 'Blueprint not found.', 'version_id' => null, 'exam_id' => null, 'availability' => null];

        $dists = ExaminationBlueprint::distributions($blueprintId);
        $validation = self::validate($bp, $dists);
        if (!$validation['ok']) {
            return ['ok' => false, 'error' => 'Blueprint configuration is invalid: ' . implode(' ', $validation['errors']),
                    'version_id' => null, 'exam_id' => null, 'availability' => null];
        }

        $availability = QuestionAvailabilityService::analyze(ExaminationBlueprint::configArray($bp, $dists));
        if (!$availability['ok']) {
            return ['ok' => false, 'error' => 'Publication blocked: the question bank cannot satisfy the required distribution (' . $availability['missing'] . ' questions missing).',
                    'version_id' => null, 'exam_id' => null, 'availability' => $availability];
        }

        Database::beginTransaction();
        try {
            $existingVersions = (int) Database::value(
                'SELECT COUNT(*) FROM blueprint_versions WHERE blueprint_id = ?', [$blueprintId]);
            $versionNumber = $existingVersions + 1;

            $configJson = json_encode(ExaminationBlueprint::configArray($bp, $dists), JSON_UNESCAPED_UNICODE);
            $versionId = Database::insert('blueprint_versions', [
                'blueprint_id'   => $blueprintId,
                'version_number' => $versionNumber,
                'config_json'    => $configJson,
                'published_by'   => $adminId,
            ]);

            Database::update('examination_blueprints', [
                'status'             => 'published',
                'current_version_id' => $versionId,
            ], 'id = ?', [$blueprintId]);

            $examId = Database::insert('examinations', [
                'blueprint_id'             => $blueprintId,
                'blueprint_version_id'     => $versionId,
                'title'                    => $bp['name'] . ' (v' . $versionNumber . ')',
                'exam_type'                => $bp['exam_type'],
                'duration_minutes'         => (int) $bp['duration_minutes'],
                'total_questions'          => (int) $bp['total_questions'],
                'total_marks'              => (float) $bp['total_marks'],
                'passing_marks'            => (float) $bp['passing_marks'],
                'passing_percentage'       => (float) $bp['passing_percentage'],
                'positive_marks'           => (float) $bp['positive_marks'],
                'negative_marks'           => (float) $bp['negative_marks'],
                'randomize_questions'      => (int) $bp['randomize_questions'],
                'randomize_options'        => (int) $bp['randomize_options'],
                'exclude_previous_attempts' => (int) $bp['exclude_previous_attempts'],
                'avoid_recent_questions'   => (int) $bp['avoid_recent_questions'],
                'distinct_per_student'     => (int) $bp['distinct_per_student'],
                'max_attempts'             => (int) $bp['max_attempts'],
                'answer_review_enabled'    => (int) $bp['answer_review_enabled'],
                'selection_fallback'       => $bp['selection_fallback'],
                'status'                   => 'published',
                'available_from'           => $bp['available_from'] ?? null,
                'available_until'          => $bp['available_until'] ?? null,
                'created_by'               => $adminId,
            ]);

            Database::commit();
            AuditService::log($adminId, 'blueprint.publish', 'examination_blueprint', $blueprintId,
                'Version ' . $versionNumber . ' published, exam #' . $examId);
            return ['ok' => true, 'error' => null, 'version_id' => $versionId, 'exam_id' => $examId, 'availability' => $availability];
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[publish] ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Publication failed due to a server error.', 'version_id' => null, 'exam_id' => null, 'availability' => null];
        }
    }

    /** Archive a blueprint and close its published examinations (existing attempts untouched). */
    public static function archive(int $blueprintId, int $adminId): void
    {
        Database::update('examination_blueprints', ['status' => 'archived'], 'id = ?', [$blueprintId]);
        Database::query("UPDATE examinations SET status = 'closed' WHERE blueprint_id = ? AND status <> 'closed'", [$blueprintId]);
        AuditService::log($adminId, 'blueprint.archive', 'examination_blueprint', $blueprintId, null);
    }
}
