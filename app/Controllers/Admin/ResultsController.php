<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Models\ExaminationAttempt;
use App\Models\ExaminationQuestion;
use App\Models\StudentAnswer;
use App\Services\ResultService;

final class ResultsController
{
    public function index(): void
    {
        ResultService::finalizeExpired();
        [$page, $perPage, $offset] = paginate_params(25);
        $examId = (int) ($_GET['exam_id'] ?? 0);
        $studentId = (int) ($_GET['student_id'] ?? 0);
        $where = '1=1';
        $params = [];
        if ($examId) { $where .= ' AND r.examination_id = ?'; $params[] = $examId; }
        if ($studentId) { $where .= ' AND r.student_id = ?'; $params[] = $studentId; }

        $total = (int) Database::value("SELECT COUNT(*) FROM examination_results r WHERE $where", $params);
        $results = Database::fetchAll(
            "SELECT r.*, a.attempt_number, a.status AS attempt_status, u.username, p.full_name, e.title AS exam_title
             FROM examination_results r
             JOIN examination_attempts a ON a.id = r.attempt_id
             JOIN users u ON u.id = r.student_id
             LEFT JOIN student_profiles p ON p.user_id = r.student_id
             JOIN examinations e ON e.id = r.examination_id
             WHERE $where ORDER BY r.calculated_at DESC LIMIT $perPage OFFSET $offset", $params);
        $exams = Database::fetchAll('SELECT id, title FROM examinations ORDER BY id DESC LIMIT 100');

        view('admin/results/index', [
            'title' => 'Examination Results', 'results' => $results, 'total' => $total,
            'page' => $page, 'perPage' => $perPage, 'exams' => $exams,
            'examId' => $examId, 'studentId' => $studentId,
        ], 'layouts/admin.php');
    }

    /** Attempt-level detail: questions, student answers, scoring, violations. */
    public function show(array $params): void
    {
        $id = (int) $params['id'];
        $attempt = ExaminationAttempt::adminDetail($id);
        if (!$attempt) { set_flash('error', 'Attempt not found.'); redirect('/admin/results'); }
        ResultService::finalize($id, 'view'); // idempotent; guarantees a result exists
        $attempt = ExaminationAttempt::adminDetail($id);

        $questions = Database::fetchAll(
            'SELECT eq.*, sa.answer_key, sa.is_marked_for_review
             FROM examination_questions eq
             LEFT JOIN student_answers sa ON sa.examination_question_id = eq.id
             WHERE eq.attempt_id = ? ORDER BY eq.display_order', [$id]);
        $violations = Database::fetchAll('SELECT * FROM exam_violations WHERE attempt_id = ? ORDER BY occurred_at', [$id]);
        $result = Database::fetch('SELECT * FROM examination_results WHERE attempt_id = ?', [$id]);

        view('admin/results/show', [
            'title' => 'Attempt #' . $id, 'attempt' => $attempt, 'questions' => $questions,
            'violations' => $violations, 'result' => $result,
        ], 'layouts/admin.php');
    }
}
