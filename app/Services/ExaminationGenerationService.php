<?php
declare(strict_types=1);

namespace App\Services;
use App\Models\QuestionOption;

use App\Core\Database;
use App\Models\Examination;
use App\Models\ExaminationAttempt;

/**
 * Generates an examination instance for a student attempt:
 * creates the attempt, selects questions, stores immutable snapshots.
 */
final class ExaminationGenerationService
{
    /**
     * @return array{ok: bool, error: ?string, attempt_id: ?int}
     */
    public static function generateForAttempt(int $examId, int $studentId): array
    {
        $exam = Examination::find($examId);
        if (!$exam || $exam['status'] !== 'published') {
            return ['ok' => false, 'error' => 'This examination is not available.', 'attempt_id' => null];
        }

        // Availability window
        if ($exam['available_from'] !== null && now() < $exam['available_from']) {
            return ['ok' => false, 'error' => 'This examination is not open yet.', 'attempt_id' => null];
        }
        if ($exam['available_until'] !== null && now() > $exam['available_until']) {
            return ['ok' => false, 'error' => 'This examination window has closed.', 'attempt_id' => null];
        }

        // Max attempts
        if ((int) $exam['max_attempts'] > 0) {
            $used = Examination::attemptCount($examId, $studentId);
            if ($used >= (int) $exam['max_attempts']) {
                return ['ok' => false, 'error' => 'You have used all allowed attempts (' . $exam['max_attempts'] . ').', 'attempt_id' => null];
            }
        }

        // Resume an in-progress attempt instead of generating new questions
        $existing = Database::fetch(
            "SELECT * FROM examination_attempts WHERE examination_id = ? AND student_id = ? AND status = 'in_progress' LIMIT 1",
            [$examId, $studentId]
        );
        if ($existing) {
            return ['ok' => true, 'error' => null, 'attempt_id' => (int) $existing['id']];
        }

        $version = Database::fetch('SELECT * FROM blueprint_versions WHERE id = ?', [$exam['blueprint_version_id']]);
        if (!$version) return ['ok' => false, 'error' => 'Blueprint version missing.', 'attempt_id' => null];
        $config = json_decode($version['config_json'], true);
        if (!is_array($config)) return ['ok' => false, 'error' => 'Blueprint version corrupted.', 'attempt_id' => null];

        Database::beginTransaction();
        try {
            $attemptNumber = Examination::attemptCount($examId, $studentId) + 1;
            $start = now();
            $deadline = date('Y-m-d H:i:s', strtotime($start) + (int) $exam['duration_minutes'] * 60);

            $attemptId = Database::insert('examination_attempts', [
                'examination_id'        => $examId,
                'blueprint_id'          => (int) $exam['blueprint_id'],
                'blueprint_version_id'  => (int) $exam['blueprint_version_id'],
                'student_id'            => $studentId,
                'attempt_number'        => $attemptNumber,
                'status'                => 'in_progress',
                'started_at'            => $start,
                'deadline_at'           => $deadline,
                'ip_address'            => client_ip(),
            ]);

            $selection = QuestionSelectionService::select($config, $studentId);
            if (empty($selection['questions'])) {
                throw new \RuntimeException('No questions could be selected for this examination.');
            }

            $rng = new \Random\Randomizer(
   			 new \Random\Engine\Mt19937((int) $selection['seed'])
			);
            $order = 0;
            foreach ($selection['questions'] as $q) {
                $order++;
                $options = QuestionOption::forQuestion((int) $q['id']);
                $snapshot = QuestionSelectionService::snapshotOptions($options, (bool) $exam['randomize_options'], $rng);
                $correctKey = \App\Models\QuestionOption::correctKey((int) $q['id']);
                if ($correctKey === null) {
                    throw new \RuntimeException('Question #' . $q['id'] . ' has no correct answer key.');
                }
                Database::insert('examination_questions', [
                    'attempt_id'               => $attemptId,
                    'question_id'              => (int) $q['id'],
                    'display_order'            => $order,
                    'question_text_snapshot'   => $q['question_text'],
                    'question_image_path'      => $q['question_image_path'],
                    'options_snapshot'         => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                    'correct_answer_key'       => $correctKey,
                    'marks'                    => (float) $q['marks'],
                    'negative_marks'           => (float) $q['negative_marks'],
                    'chapter_id'               => $q['chapter_id'],
                    'unit_id'                  => $q['unit_id'],
                    'topic_id'                 => $q['topic_id'],
                    'difficulty'               => $q['difficulty'],
                ]);
            }

            Database::update('examination_attempts', ['selection_seed' => $selection['seed']], 'id = ?', [$attemptId]);
            Database::commit();

            if ($selection['warnings']) {
                set_flash('warning', 'Examination generated with warnings: ' . implode(' ', $selection['warnings']));
            }
            return ['ok' => true, 'error' => null, 'attempt_id' => $attemptId];
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[exam-gen] ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Could not generate the examination: ' . $e->getMessage(), 'attempt_id' => null];
        }
    }
}
