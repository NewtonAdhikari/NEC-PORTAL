<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Services\StatisticsService;

final class AnalyticsController
{
    public function index(): void
    {
        $from = trim((string) ($_GET['from'] ?? ''));
        $to = trim((string) ($_GET['to'] ?? ''));
        $examId = (int) ($_GET['exam_id'] ?? 0);

        $overall = StatisticsService::overallPerformance();
        $registrations = StatisticsService::registrationsByMonth();
        $participation = StatisticsService::participationByExam();
        $chapterPerf = StatisticsService::chapterPerformance();
        $questionUsage = StatisticsService::questionUsage();
        $unused = StatisticsService::unusedQuestions();
        $difficulty = StatisticsService::difficultyDistribution();

        $filtered = StatisticsService::examResultsExport($from ?: null, $to ?: null);
        if ($examId) {
            $filtered = array_values(array_filter($filtered, fn($r) => (int) $r['examination_id'] === $examId));
        }

        $attemptsPerExam = Database::fetchAll(
            'SELECT e.title, DATE(a.started_at) AS day, COUNT(*) AS cnt
             FROM examination_attempts a JOIN examinations e ON e.id = a.examination_id
             WHERE a.status <> "in_progress"
             GROUP BY e.id, day ORDER BY day DESC LIMIT 30');

        view('admin/analytics/index', [
            'title' => 'Analytics', 'overall' => $overall, 'registrations' => $registrations,
            'participation' => $participation, 'chapterPerf' => $chapterPerf,
            'questionUsage' => $questionUsage, 'unused' => $unused, 'difficulty' => $difficulty,
            'filtered' => array_slice($filtered, 0, 100),
            'from' => $from, 'to' => $to, 'examId' => $examId,
            'exams' => Database::fetchAll('SELECT id, title FROM examinations ORDER BY id DESC LIMIT 100'),
        ], 'layouts/admin.php');
    }

    /** CSV export of attempt results. */
    public function export(): void
    {
        $from = trim((string) ($_GET['from'] ?? ''));
        $to = trim((string) ($_GET['to'] ?? ''));
        $rows = StatisticsService::examResultsExport($from ?: null, $to ?: null);
        $examId = (int) ($_GET['exam_id'] ?? 0);
        if ($examId) $rows = array_values(array_filter($rows, fn($r) => (int) $r['examination_id'] === $examId));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="nec-prep-analytics-' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        if ($rows) {
            fputcsv($out, array_keys($rows[0]));
            foreach ($rows as $r) fputcsv($out, $r);
        } else {
            fputcsv($out, ['no_data']);
        }
        fclose($out);
        exit;
    }
}
