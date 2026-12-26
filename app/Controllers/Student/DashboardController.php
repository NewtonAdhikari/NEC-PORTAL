<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Database;
use App\Services\ResultService;
use App\Services\StatisticsService;

final class DashboardController
{
    public function index(): void
    {
        ResultService::finalizeExpired();
        $id = Auth::id();
        $profile = Database::fetch('SELECT * FROM student_profiles WHERE user_id = ?', [$id]);
        $stats = Database::fetch(
            "SELECT COUNT(*) AS attempts, ROUND(AVG(percentage), 1) AS avg_score,
                    MAX(percentage) AS highest, SUM(correct_answers) AS correct,
                    SUM(incorrect_answers) AS incorrect, SUM(unattempted) AS unattempted
             FROM examination_results WHERE student_id = ?", [$id]);

        $recent = \App\Models\ExaminationResult::byStudent($id, 5);
        $weak = ResultService::weakChapters($id);
        $chapterPerf = ResultService::chapterPerformance($id);

        // Continue learning: recently accessed notes
        $recentNotes = Database::fetchAll(
            "SELECT DISTINCT n.id, n.title, n.note_type, n.updated_at
             FROM notes n JOIN notifications nt ON nt.user_id = ? AND nt.message LIKE CONCAT('%', n.id, '%')
             WHERE n.status = 'published' ORDER BY nt.created_at DESC LIMIT 5", [$id]);
        $recentNotes = array_slice($recentNotes, 0, 5);
        if (!$recentNotes) {
            $recentNotes = Database::fetchAll(
                "SELECT id, title, note_type, updated_at FROM notes
                 WHERE status = 'published' ORDER BY updated_at DESC LIMIT 5");
        }

        $upcoming = Database::fetchAll(
            "SELECT id, title, available_from FROM examinations
             WHERE status = 'published' AND available_from > NOW()
             ORDER BY available_from ASC LIMIT 5");

        view('student/dashboard', [
            'title' => 'Student Dashboard', 'profile' => $profile, 'stats' => $stats,
            'recent' => $recent, 'weak' => $weak, 'chapterPerf' => $chapterPerf,
            'recentNotes' => $recentNotes, 'upcoming' => $upcoming,
        ], 'layouts/student.php');
    }
}
