<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Examination;
use App\Models\ExaminationAttempt;
use App\Models\ExaminationQuestion;
use App\Models\StudentAnswer;
use App\Services\AuditService;
use App\Services\ExaminationGenerationService;
use App\Services\ResultService;

/**
 * Examination execution controller.
 * The timer is server-authoritative; the browser countdown is display-only.
 * Late submissions are rejected; expired attempts are auto-finalized with
 * the latest saved answers on the next server request.
 */
final class ExamController
{
    public function index(): void
    {
        ResultService::finalizeExpired();
        $exams = Examination::publishedForStudent();
        view('student/exams/index', ['title' => 'Examinations', 'exams' => $exams], 'layouts/student.php');
    }

    /** Start (or resume) an attempt: generates the question snapshot. */
    public function start(array $params): void
    {
        $examId = (int) $params['id'];
        $result = ExaminationGenerationService::generateForAttempt($examId, Auth::id());
        if (!$result['ok']) {
            set_flash('error', $result['error']);
            redirect('/student/exams');
        }
        redirect('/student/attempt/' . $result['attempt_id']);
    }

    /** The distraction-free examination interface. */
    public function take(array $params): void
    {
        $attemptId = (int) $params['id'];
        $attempt = ExaminationAttempt::forStudent($attemptId, Auth::id());
        if (!$attempt) { set_flash('error', 'Attempt not found.'); redirect('/student/exams'); }

        // Deadline enforcement: expired in-progress attempts are finalized now
        if ($attempt['status'] === 'in_progress' && now() >= $attempt['deadline_at']) {
            Database::update('examination_attempts', ['submitted_at' => now()], 'id = ?', [$attemptId]);
            ResultService::finalize($attemptId, 'auto');
            set_flash('warning', 'Time is over. Your attempt was automatically finalized with the latest saved answers.');
            redirect('/student/results/' . $attemptId);
        }
        if ($attempt['status'] !== 'in_progress') {
            redirect('/student/results/' . $attemptId);
        }

        $questions = Database::fetchAll(
            'SELECT eq.id, eq.display_order, eq.question_text_snapshot AS question_text, eq.question_image_path,
                    eq.options_snapshot, eq.marks
             FROM examination_questions eq WHERE eq.attempt_id = ? ORDER BY eq.display_order', [$attemptId]);
        foreach ($questions as &$q) {
            $q['options'] = json_decode($q['options_snapshot'], true) ?: [];
            unset($q['options_snapshot']);
        }
        unset($q);

        $answers = StudentAnswer::mapForAttempt($attemptId);
        $serverNow = time();
        $deadlineTs = strtotime($attempt['deadline_at']);
        $serverStart = strtotime($attempt['started_at']);

        view('exam/take', [
            'attempt' => $attempt, 'questions' => $questions, 'answers' => $answers,
            'remainingSeconds' => max(0, $deadlineTs - $serverNow),
            'serverNow' => $serverNow, 'deadlineTs' => $deadlineTs, 'serverStart' => $serverStart,
        ], null); // exam interface intentionally has no portal layout
    }

    /** AJAX autosave of a single answer (also toggles mark-for-review). */
    public function saveAnswer(array $params): void
    {
        $attemptId = (int) $params['id'];
        $attempt = ExaminationAttempt::forStudent($attemptId, Auth::id());
        if (!$attempt) json_response(['ok' => false, 'error' => 'Attempt not found.'], 404);

        // Server-side deadline check: reject answers after the deadline
        if ($attempt['status'] !== 'in_progress') {
            json_response(['ok' => false, 'error' => 'This attempt is no longer active.', 'finalized' => true], 409);
        }
        if (now() >= $attempt['deadline_at']) {
            Database::update('examination_attempts', ['submitted_at' => now()], 'id = ?', [$attemptId]);
            ResultService::finalize($attemptId, 'auto');
            json_response(['ok' => false, 'error' => 'Time is over. Your answers up to this point were submitted.', 'finalized' => true], 409);
        }

        $eqId = (int) ($_POST['question_id'] ?? 0);
        $answer = strtoupper(trim((string) ($_POST['answer'] ?? '')));
        $marked = isset($_POST['marked']) ? (int) (bool) $_POST['marked'] : null;

        $eq = Database::fetch('SELECT id FROM examination_questions WHERE id = ? AND attempt_id = ?', [$eqId, $attemptId]);
        if (!$eq) json_response(['ok' => false, 'error' => 'Invalid question for this attempt.'], 400);
        if ($answer !== '' && !preg_match('/^[A-D]$/', $answer)) {
            json_response(['ok' => false, 'error' => 'Invalid answer key.'], 400);
        }

        $existing = Database::fetch('SELECT id, is_marked_for_review FROM student_answers WHERE attempt_id = ? AND examination_question_id = ?', [$attemptId, $eqId]);
        $newMarked = $marked !== null ? $marked : (int) ($existing['is_marked_for_review'] ?? 0);
        $newAnswer = $marked !== null && $existing ? ($existing['answer_key'] ?? null) : ($answer !== '' ? $answer : null);

        if ($existing) {
            Database::update('student_answers', [
                'answer_key' => $newAnswer,
                'is_marked_for_review' => $newMarked,
                'answered_at' => now(),
            ], 'id = ?', [$existing['id']]);
        } else {
            Database::insert('student_answers', [
                'attempt_id' => $attemptId,
                'examination_question_id' => $eqId,
                'answer_key' => $newAnswer,
                'is_marked_for_review' => $newMarked,
            ]);
        }
        json_response(['ok' => true, 'answer' => $newAnswer, 'marked' => $newMarked]);
    }

    /** Explicit submission (student-confirmed). */
    public function submit(array $params): void
    {
        $attemptId = (int) $params['id'];
        $attempt = ExaminationAttempt::forStudent($attemptId, Auth::id());
        if (!$attempt) { set_flash('error', 'Attempt not found.'); redirect('/student/exams'); }

        if ($attempt['status'] === 'in_progress') {
            Database::update('examination_attempts', ['submitted_at' => now()], 'id = ?', [$attemptId]);
            ResultService::finalize($attemptId, 'submit');
        }
        set_flash('success', 'Examination submitted. Your result has been calculated.');
        redirect('/student/results/' . $attemptId);
    }

    /** Record a monitoring violation (fullscreen exit, tab hidden, blur). */
    public function violation(array $params): void
    {
        $attemptId = (int) $params['id'];
        $attempt = ExaminationAttempt::forStudent($attemptId, Auth::id());
        if ($attempt && $attempt['status'] === 'in_progress') {
            $type = (string) ($_POST['type'] ?? 'other');
            if (!in_array($type, ['fullscreen_exit', 'tab_hidden', 'window_blur', 'other'], true)) $type = 'other';
            Database::insert('exam_violations', [
                'attempt_id' => $attemptId,
                'student_id' => Auth::id(),
                'violation_type' => $type,
                'details' => mb_substr((string) ($_POST['details'] ?? ''), 0, 255),
            ]);
            json_response(['ok' => true]);
        }
        json_response(['ok' => false], 404);
    }

    /** Post-exam answer review (per administrator publication setting). */
    public function review(array $params): void
    {
        $attemptId = (int) $params['id'];
        $attempt = ExaminationAttempt::forStudent($attemptId, Auth::id());
        if (!$attempt) redirect('/student/exams');
        if (!(int) $attempt['answer_review_enabled'] || $attempt['status'] === 'in_progress') {
            set_flash('error', 'Answer review is not available for this attempt.');
            redirect('/student/results/' . $attemptId);
        }

        $questions = Database::fetchAll(
            'SELECT eq.id, eq.question_id, eq.display_order, eq.question_text_snapshot AS question_text, eq.question_image_path,
                    eq.options_snapshot, eq.marks, eq.difficulty,
                    sa.answer_key, eq.correct_answer_key, eq.marks, eq.negative_marks, eq.topic_id, eq.chapter_id
             FROM examination_questions eq
             LEFT JOIN student_answers sa ON sa.examination_question_id = eq.id
             WHERE eq.attempt_id = ? ORDER BY eq.display_order', [$attemptId]);
        foreach ($questions as &$q) {
            $q['options'] = json_decode($q['options_snapshot'], true) ?: [];
            unset($q['options_snapshot']);
        }
        unset($q);

        $explanations = [];
        $qids = array_map(fn($q) => (int) $q['id'], $questions);
        if ($qids) {
            $in = implode(',', $qids);
            foreach (Database::fetchAll("SELECT id, question_id, explanation FROM questions WHERE id IN ($in)") as $row) {
                $explanations[(int) $row['id']] = $row['explanation'];
            }
        }

        $result = Database::fetch('SELECT * FROM examination_results WHERE attempt_id = ?', [$attemptId]);
        view('student/results/review', [
            'title' => 'Answer Review', 'attempt' => $attempt, 'questions' => $questions,
            'explanations' => $explanations, 'result' => $result,
        ], 'layouts/student.php');
    }
}
