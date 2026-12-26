<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Database-driven analytics for the admin dashboard. */
final class StatisticsService
{
    public static function dashboardCounts(): array
    {
        $c = [];
        $c['students_total'] = (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'student'");
        $c['students_active'] = (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'");
        $c['questions_total'] = (int) Database::value("SELECT COUNT(*) FROM questions WHERE status <> 'archived'");
        $c['chapters_total'] = (int) Database::value("SELECT COUNT(*) FROM chapters WHERE status <> 'archived'");
        $c['units_total'] = (int) Database::value("SELECT COUNT(*) FROM units WHERE status <> 'archived'");
        $c['notes_total'] = (int) Database::value("SELECT COUNT(*) FROM notes WHERE status <> 'archived'");
        $c['examinations_total'] = (int) Database::value("SELECT COUNT(*) FROM examinations WHERE status <> 'closed'");
        $c['attempts_total'] = (int) Database::value("SELECT COUNT(*) FROM examination_attempts WHERE status <> 'in_progress'");
        return $c;
    }

    public static function registrationsByMonth(int $months = 6): array
    {
        return Database::fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt
             FROM users WHERE role = 'student' AND created_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
             GROUP BY ym ORDER BY ym", [$months]);
    }

    public static function participationByExam(int $limit = 8): array
    {
        return Database::fetchAll(
            "SELECT e.title, COUNT(a.id) AS attempts, ROUND(AVG(r.percentage), 1) AS avg_pct,
                    ROUND(100.0 * SUM(r.passed) / NULLIF(COUNT(r.id), 0), 1) AS pass_pct,
                    MAX(r.percentage) AS highest, MIN(r.percentage) AS lowest
             FROM examinations e
             JOIN examination_attempts a ON a.examination_id = e.id AND a.status <> 'in_progress'
             LEFT JOIN examination_results r ON r.attempt_id = a.id
             GROUP BY e.id, e.title
             ORDER BY attempts DESC
             LIMIT " . (int) $limit);
    }

    public static function chapterPerformance(int $limit = 12): array
    {
        return Database::fetchAll(
            "SELECT c.title AS chapter, COUNT(*) AS answered,
                    ROUND(100.0 * SUM(sa.answer_key = eq.correct_answer_key) / NULLIF(COUNT(*), 0), 1) AS accuracy
             FROM examination_questions eq
             JOIN student_answers sa ON sa.examination_question_id = eq.id AND sa.answer_key IS NOT NULL
             JOIN examination_attempts a ON a.id = eq.attempt_id AND a.status <> 'in_progress'
             JOIN chapters c ON c.id = eq.chapter_id
             GROUP BY c.id, c.title
             ORDER BY accuracy ASC
             LIMIT " . (int) $limit);
    }

    public static function questionUsage(int $limit = 15): array
    {
        return Database::fetchAll(
            "SELECT q.id, LEFT(q.question_text, 80) AS question_text, COUNT(*) AS times_selected
             FROM examination_questions eq JOIN questions q ON q.id = eq.question_id
             GROUP BY q.id, q.question_text
             ORDER BY times_selected DESC
             LIMIT " . (int) $limit);
    }

    public static function unusedQuestions(int $limit = 15): array
    {
        return Database::fetchAll(
            "SELECT q.id, LEFT(q.question_text, 80) AS question_text, q.difficulty
             FROM questions q
             LEFT JOIN examination_questions eq ON eq.question_id = q.id
             WHERE q.status = 'published' AND eq.id IS NULL
             ORDER BY q.id
             LIMIT " . (int) $limit);
    }

    public static function difficultyDistribution(): array
    {
        return Database::fetchAll(
            "SELECT difficulty, COUNT(*) AS cnt FROM questions WHERE status = 'published' GROUP BY difficulty"
        );
    }

    public static function overallPerformance(): array
    {
        return Database::fetch(
            "SELECT COUNT(*) AS graded, ROUND(AVG(percentage), 1) AS avg_pct,
                    MAX(percentage) AS highest, MIN(percentage) AS lowest,
                    ROUND(100.0 * SUM(passed) / NULLIF(COUNT(*), 0), 1) AS pass_pct
             FROM examination_results");
    }

    /** Exportable analytics rows for CSV. */
    public static function examResultsExport(?string $from, ?string $to): array
    {
        $sql = "SELECT a.id AS attempt_id, u.username, p.full_name, e.title AS exam_title, e.exam_type,
                       a.attempt_number, a.status, a.started_at, a.submitted_at, a.time_taken_seconds,
                       r.total_questions, r.correct_answers, r.incorrect_answers, r.unattempted,
                       r.max_marks, r.final_marks, r.percentage, r.passed
                FROM examination_attempts a
                JOIN users u ON u.id = a.student_id
                LEFT JOIN student_profiles p ON p.user_id = a.student_id
                JOIN examinations e ON e.id = a.examination_id
                LEFT JOIN examination_results r ON r.attempt_id = a.id
                WHERE 1=1";
        $params = [];
        if ($from) { $sql .= ' AND a.started_at >= ?'; $params[] = $from; }
        if ($to) { $sql .= ' AND a.started_at <= ?'; $params[] = $to . ' 23:59:59'; }
        $sql .= ' ORDER BY a.id DESC LIMIT 5000';
        return Database::fetchAll($sql, $params);
    }
}
