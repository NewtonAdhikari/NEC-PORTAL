<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Database;
use App\Services\ResultService;

final class ResultsController
{
    public function index(): void
    {
        ResultService::finalizeExpired();
        [$page, $perPage, $offset] = paginate_params(15);
        $total = (int) Database::value(
            'SELECT COUNT(*) FROM examination_results WHERE student_id = ?', [Auth::id()]);
        $results = \App\Models\ExaminationResult::byStudent(Auth::id(), $perPage, $offset);
        view('student/results/index', [
            'title' => 'My Results', 'results' => $results, 'total' => $total,
            'page' => $page, 'perPage' => $perPage,
        ], 'layouts/student.php');
    }

    public function show(array $params): void
    {
        $attemptId = (int) $params['id'];
        $attempt = \App\Models\ExaminationAttempt::forStudent($attemptId, Auth::id());
        if (!$attempt) { set_flash('error', 'Attempt not found.'); redirect('/student/results'); }
        ResultService::finalize($attemptId, 'view'); // idempotent; auto-finalizes expired attempts
        $attempt = \App\Models\ExaminationAttempt::forStudent($attemptId, Auth::id());
        $result = Database::fetch('SELECT * FROM examination_results WHERE attempt_id = ?', [$attemptId]);
        $breakdown = Database::fetchAll(
            'SELECT eq.chapter_id, c.title AS chapter_title,
                    COUNT(*) AS total_q,
                    SUM(CASE WHEN sa.answer_key = eq.correct_answer_key THEN 1 ELSE 0 END) AS correct,
                    SUM(CASE WHEN sa.answer_key IS NOT NULL AND sa.answer_key <> eq.correct_answer_key THEN 1 ELSE 0 END) AS incorrect,
                    SUM(CASE WHEN sa.answer_key IS NULL OR sa.answer_key = "" THEN 1 ELSE 0 END) AS unattempted
             FROM examination_questions eq
             LEFT JOIN student_answers sa ON sa.examination_question_id = eq.id
             LEFT JOIN chapters c ON c.id = eq.chapter_id
             WHERE eq.attempt_id = ?
             GROUP BY eq.chapter_id, c.title', [$attemptId]);
        view('student/results/show', [
            'title' => 'Result', 'attempt' => $attempt, 'result' => $result, 'breakdown' => $breakdown,
        ], 'layouts/student.php');
    }

    /** Performance dashboard: charts from real results. */
    public function performance(): void
    {
        $id = Auth::id();
        $chapterPerf = ResultService::chapterPerformance($id);
        $history = \App\Models\ExaminationResult::byStudent($id, 30);
        $summary = Database::fetch(
            "SELECT COUNT(*) AS attempts, ROUND(AVG(percentage),1) AS avg_score, MAX(percentage) AS highest,
                    SUM(passed) AS passed_count
             FROM examination_results WHERE student_id = ?", [$id]);
        view('student/results/performance', [
            'title' => 'My Performance', 'chapterPerf' => $chapterPerf, 'history' => $history, 'summary' => $summary,
        ], 'layouts/student.php');
    }
}
