<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Services\StatisticsService;
use App\Services\ResultService;

final class DashboardController
{
    public function index(): void
    {
        ResultService::finalizeExpired();
        $stats = StatisticsService::dashboardCounts();
        $registrations = StatisticsService::registrationsByMonth();
        $participation = StatisticsService::participationByExam();
        $chapterPerf = StatisticsService::chapterPerformance();
        $overall = StatisticsService::overallPerformance();

        $recentAttempts = Database::fetchAll(
            'SELECT a.id, u.username, p.full_name, e.title, a.status, a.started_at, r.percentage
             FROM examination_attempts a
             JOIN users u ON u.id = a.student_id
             LEFT JOIN student_profiles p ON p.user_id = a.student_id
             JOIN examinations e ON e.id = a.examination_id
             LEFT JOIN examination_results r ON r.attempt_id = a.id
             ORDER BY a.id DESC LIMIT 10');

        view('admin/dashboard', [
            'title' => 'Dashboard', 'stats' => $stats, 'registrations' => $registrations,
            'participation' => $participation, 'chapterPerf' => $chapterPerf,
            'overall' => $overall, 'recentAttempts' => $recentAttempts,
        ], 'layouts/admin.php');
    }
}
