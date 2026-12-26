<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Services\ResultService;

final class MonitoringController
{
    /** Live view of in-progress attempts + violations. */
    public function index(): void
    {
        ResultService::finalizeExpired();
        $active = Database::fetchAll(
            'SELECT a.*, u.username, p.full_name, e.title AS exam_title, e.duration_minutes,
                    (SELECT COUNT(*) FROM examination_questions eq WHERE eq.attempt_id = a.id) AS total_questions,
                    TIMESTAMPDIFF(SECOND, NOW(), a.deadline_at) AS seconds_remaining,
                    (SELECT COUNT(*) FROM student_answers sa WHERE sa.attempt_id = a.id AND sa.answer_key IS NOT NULL AND sa.answer_key <> "") AS answered
             FROM examination_attempts a
             JOIN users u ON u.id = a.student_id
             LEFT JOIN student_profiles p ON p.user_id = a.student_id
             JOIN examinations e ON e.id = a.examination_id
             WHERE a.status = "in_progress"
             ORDER BY a.deadline_at ASC');
        $violations = Database::fetchAll(
            'SELECT v.*, u.username, a.id AS attempt_no, e.title AS exam_title
             FROM exam_violations v
             JOIN examination_attempts a ON a.id = v.attempt_id
             JOIN users u ON u.id = v.student_id
             JOIN examinations e ON e.id = a.examination_id
             ORDER BY v.occurred_at DESC LIMIT 100');
        view('admin/monitoring/index', ['title' => 'Examination Monitoring', 'active' => $active, 'violations' => $violations], 'layouts/admin.php');
    }

    /** Force-finalize a stalled in-progress attempt (admin-triggered). */
    public function finalize(array $params): void
    {
        $id = (int) $params['id'];
        $attempt = Database::fetch("SELECT * FROM examination_attempts WHERE id = ? AND status = 'in_progress'", [$id]);
        if ($attempt) {
            Database::update('examination_attempts', ['submitted_at' => now()], 'id = ?', [$id]);
            ResultService::finalize($id, 'auto');
            \App\Services\AuditService::log(\App\Core\Auth::id(), 'monitoring.finalize', 'examination_attempts', $id, null);
            set_flash('success', 'Attempt finalized with the latest saved answers.');
        }
        redirect('/admin/monitoring');
    }
}
