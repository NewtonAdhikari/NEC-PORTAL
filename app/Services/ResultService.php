<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ExaminationAttempt;
use App\Models\ExaminationQuestion;
use App\Models\StudentAnswer;

/**
 * Server-authoritative result calculation.
 * The attempt deadline is enforced on the server; expired in-progress
 * attempts are lazily auto-finalized on the next request (no cron needed).
 */
final class ResultService
{
    /** Calculate and persist the result for an attempt exactly once. */
    public static function finalize(int $attemptId, string $trigger = 'submit'): ?array
    {
        $attempt = Database::fetch('SELECT * FROM examination_attempts WHERE id = ?', [$attemptId]);
        if (!$attempt) return null;
        if ($attempt['status'] === 'graded') {
            return Database::fetch('SELECT * FROM examination_results WHERE attempt_id = ?', [$attemptId]);
        }

        $exam = Database::fetch('SELECT * FROM examinations WHERE id = ?', [$attempt['examination_id']]);
        $questions = ExaminationQuestion::forAttempt($attemptId);
        $answers = StudentAnswer::mapForAttempt($attemptId);

        $totalQuestions = count($questions);
        $correct = 0; $incorrect = 0; $unattempted = 0;
        $positiveSum = 0.0; $negativeSum = 0.0; $maxMarks = 0.0;

        foreach ($questions as $q) {
            $qid = (int) $q['id'];
            $maxMarks += (float) $q['marks'];
            $given = $answers[$qid]['answer_key'] ?? null;
            if ($given === null || $given === '') {
                $unattempted++;
                continue;
            }
            if ($given === $q['correct_answer_key']) {
                $correct++;
                $positiveSum += (float) $q['marks'];
            } else {
                $incorrect++;
                $negativeSum += (float) $q['negative_marks'];
            }
        }

        $finalMarks = round($positiveSum - $negativeSum, 2);
        $percentage = $maxMarks > 0 ? round($finalMarks / $maxMarks * 100, 2) : 0.0;
        $passByMarks = (float) $exam['passing_marks'] > 0 && $finalMarks >= (float) $exam['passing_marks'];
        $passByPct = (float) $exam['passing_percentage'] > 0 && $percentage >= (float) $exam['passing_percentage'];
        $passed = ($passByMarks || $passByPct) && !($exam['passing_marks'] <= 0 && $exam['passing_percentage'] <= 0) ? 1 : 0;

        $submittedAt = $attempt['submitted_at'] ?? now();
        $timeTaken = max(0, strtotime($submittedAt) - strtotime($attempt['started_at']));
        $newStatus = $trigger === 'auto' ? 'auto_finalized' : 'graded';

        Database::beginTransaction();
        try {
            Database::update('examination_attempts', [
                'status' => $newStatus,
                'submitted_at' => $submittedAt,
                'time_taken_seconds' => $timeTaken,
            ], 'id = ?', [$attemptId]);

            $existing = Database::fetch('SELECT id FROM examination_results WHERE attempt_id = ?', [$attemptId]);
            if ($existing) {
                Database::update('examination_results', [
                    'total_questions' => $totalQuestions,
                    'correct_answers' => $correct,
                    'incorrect_answers' => $incorrect,
                    'unattempted' => $unattempted,
                    'max_marks' => $maxMarks,
                    'positive_marks_obtained' => $positiveSum,
                    'negative_marks_obtained' => $negativeSum,
                    'final_marks' => $finalMarks,
                    'percentage' => $percentage,
                    'passed' => $passed,
                ], 'attempt_id = ?', [$attemptId]);
            } else {
                Database::insert('examination_results', [
                    'attempt_id' => $attemptId,
                    'student_id' => (int) $attempt['student_id'],
                    'examination_id' => (int) $attempt['examination_id'],
                    'total_questions' => $totalQuestions,
                    'correct_answers' => $correct,
                    'incorrect_answers' => $incorrect,
                    'unattempted' => $unattempted,
                    'max_marks' => $maxMarks,
                    'positive_marks_obtained' => $positiveSum,
                    'negative_marks_obtained' => $negativeSum,
                    'final_marks' => $finalMarks,
                    'percentage' => $percentage,
                    'passed' => $passed,
                ]);
            }
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[result] ' . $e->getMessage());
            return null;
        }

        AuditService::log((int) $attempt['student_id'], 'result.finalize', 'examination_attempt', $attemptId,
            "Trigger: {$trigger}; score: {$finalMarks}/{$maxMarks} ({$percentage}%)");

        return Database::fetch('SELECT * FROM examination_results WHERE attempt_id = ?', [$attemptId]);
    }

    /** Auto-finalize every expired in-progress attempt (lazy, request-triggered). */
    public static function finalizeExpired(): int
    {
        $expired = Database::fetchAll(
            "SELECT id FROM examination_attempts WHERE status = 'in_progress' AND deadline_at <= ? LIMIT 100",
            [now()]
        );
        $count = 0;
        foreach ($expired as $row) {
            Database::update('examination_attempts', ['submitted_at' => now()], 'id = ?', [$row['id']]);
            if (self::finalize((int) $row['id'], 'auto') !== null) $count++;
        }
        return $count;
    }

    /** Chapter-wise performance for a student, computed from real snapshots. */
    public static function chapterPerformance(int $studentId): array
    {
        return Database::fetchAll(
            "SELECT eq.chapter_id, c.title AS chapter_title,
                    COUNT(*) AS total_q,
                    SUM(CASE WHEN sa.answer_key = eq.correct_answer_key THEN 1 ELSE 0 END) AS correct,
                    SUM(CASE WHEN sa.answer_key IS NOT NULL AND sa.answer_key <> eq.correct_answer_key THEN 1 ELSE 0 END) AS incorrect,
                    SUM(CASE WHEN sa.answer_key IS NULL OR sa.answer_key = '' THEN 1 ELSE 0 END) AS unattempted
             FROM examination_questions eq
             JOIN examination_attempts a ON a.id = eq.attempt_id
             LEFT JOIN student_answers sa ON sa.examination_question_id = eq.id
             LEFT JOIN chapters c ON c.id = eq.chapter_id
             WHERE a.student_id = ? AND a.status IN ('graded','auto_finalized','submitted')
             GROUP BY eq.chapter_id, c.title
             ORDER BY c.display_order",
            [$studentId]
        );
    }

    /** Weak chapters: lowest accuracy with a meaningful sample size. */
    public static function weakChapters(int $studentId, int $minQuestions = 5): array
    {
        $rows = self::chapterPerformance($studentId);
        $weak = [];
        foreach ($rows as $r) {
            if ((int) $r['total_q'] < $minQuestions) continue;
            $accuracy = (int) $r['total_q'] > 0 ? round(((int) $r['correct'] / (int) $r['total_q']) * 100, 1) : 0;
            $weak[] = [
                'chapter_title' => $r['chapter_title'] ?? 'General',
                'accuracy' => $accuracy,
                'total' => (int) $r['total_q'],
            ];
        }
        usort($weak, fn($a, $b) => $a['accuracy'] <=> $b['accuracy']);
        return array_slice($weak, 0, 5);
    }
}
