
<?php

/**
 * Examination instance management.
 */
if (!class_exists('App\\Controllers\\Admin\\ExaminationController', false)) {

    class ExaminationController
    {
        public function index(): void
        {
            $exams = \App\Core\Database::fetchAll(
                'SELECT e.*, b.name AS blueprint_name, v.version_number,
                    (
                        SELECT COUNT(*)
                        FROM examination_attempts a
                        WHERE a.examination_id = e.id
                        AND a.status <> "in_progress"
                    ) AS attempt_count
                 FROM examinations e
                 JOIN examination_blueprints b ON b.id = e.blueprint_id
                 JOIN blueprint_versions v ON v.id = e.blueprint_version_id
                 ORDER BY e.id DESC'
            );

            \view(
                'admin/examinations/index',
                [
                    'title' => 'Examination Management',
                    'exams' => $exams
                ],
                'layouts/admin.php'
            );
        }

        public function show(array $params): void
        {
            $examId = (int) ($params['id'] ?? 0);

            $exam = \App\Core\Database::fetch(
                'SELECT e.*, b.name AS blueprint_name
                 FROM examinations e
                 JOIN examination_blueprints b ON b.id = e.blueprint_id
                 WHERE e.id = ?',
                [$examId]
            );

            if (!$exam) {
                \set_flash('error', 'Examination not found.');
                \redirect('/admin/examinations');
                return;
            }

            $attempts = \App\Core\Database::fetchAll(
                'SELECT a.*, u.username, p.full_name,
                        r.percentage, r.passed
                 FROM examination_attempts a
                 JOIN users u ON u.id = a.student_id
                 LEFT JOIN student_profiles p ON p.user_id = a.student_id
                 LEFT JOIN examination_results r ON r.attempt_id = a.id
                 WHERE a.examination_id = ?
                 ORDER BY a.id DESC
                 LIMIT 200',
                [$examId]
            );

            \view(
                'admin/examinations/show',
                [
                    'title' => $exam['title'],
                    'exam' => $exam,
                    'attempts' => $attempts
                ],
                'layouts/admin.php'
            );
        }

        public function update(array $params): void
        {
            $id = (int) ($params['id'] ?? 0);

            $exam = \App\Models\Examination::find($id);

            if (!$exam) {
                \set_flash('error', 'Examination not found.');
                \redirect('/admin/examinations');
                return;
            }

            $status = in_array(
                $_POST['status'] ?? '',
                ['scheduled', 'published', 'closed'],
                true
            ) ? $_POST['status'] : $exam['status'];

            \App\Core\Database::update(
                'examinations',
                [
                    'status' => $status,
                    'available_from' => trim(
                        (string) ($_POST['available_from'] ?? '')
                    ) ?: null,
                    'available_until' => trim(
                        (string) ($_POST['available_until'] ?? '')
                    ) ?: null,
                    'max_attempts' => max(
                        0,
                        (int) ($_POST['max_attempts'] ?? 0)
                    ),
                    'answer_review_enabled' =>
                        isset($_POST['answer_review_enabled']) ? 1 : 0,
                ],
                'id = ?',
                [$id]
            );

            \App\Services\AuditService::log(
                \App\Core\Auth::id(),
                'examination.update',
                'examinations',
                $id,
                'Status: ' . $status
            );

            \set_flash('success', 'Examination updated.');
            \redirect('/admin/examinations/' . $id);
        }

        public function close(array $params): void
        {
            $id = (int) ($params['id'] ?? 0);

            $exam = \App\Core\Database::fetch(
                'SELECT id FROM examinations WHERE id = ?',
                [$id]
            );

            if (!$exam) {
                \set_flash('error', 'Examination not found.');
                \redirect('/admin/examinations');
                return;
            }

            \App\Core\Database::update(
                'examinations',
                ['status' => 'closed'],
                'id = ?',
                [$id]
            );

            $activeAttempts = \App\Core\Database::fetchAll(
                "SELECT id
                 FROM examination_attempts
                 WHERE examination_id = ?
                 AND status = 'in_progress'",
                [$id]
            );

            foreach ($activeAttempts as $attempt) {
                \App\Core\Database::update(
                    'examination_attempts',
                    ['submitted_at' => \now()],
                    'id = ?',
                    [$attempt['id']]
                );

                \App\Services\ResultService::finalize(
                    (int) $attempt['id'],
                    'auto'
                );
            }

            \App\Services\AuditService::log(
                \App\Core\Auth::id(),
                'examination.close',
                'examinations',
                $id,
                null
            );

            \set_flash(
                'success',
                'Examination closed and in-progress attempts finalized.'
            );

            \redirect('/admin/examinations');
        }

        public function destroy(array $params): void
        {
            $examId = (int) ($params['id'] ?? 0);

            if (
                ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' ||
                ($_POST['confirmation'] ?? '') !== 'DELETE'
            ) {
                \set_flash(
                    'error',
                    'Type DELETE to confirm permanent examination deletion.'
                );
                \redirect('/admin/examinations');
                return;
            }

            if ($examId <= 0) {
                \set_flash('error', 'Invalid examination ID.');
                \redirect('/admin/examinations');
                return;
            }

            $exam = null;
            $transactionStarted = false;

            try {
                \App\Core\Database::beginTransaction();
                $transactionStarted = true;

                $exam = \App\Core\Database::fetch(
                    'SELECT id, title
                     FROM examinations
                     WHERE id = ?
                     LIMIT 1
                     FOR UPDATE',
                    [$examId]
                );

                if (!$exam) {
                    \App\Core\Database::rollBack();
                    $transactionStarted = false;

                    \set_flash('error', 'Examination not found.');
                    \redirect('/admin/examinations');
                    return;
                }

                $activeAttempts = (int) \App\Core\Database::value(
                    "SELECT COUNT(*)
                     FROM examination_attempts
                     WHERE examination_id = ?
                     AND status = 'in_progress'",
                    [$examId]
                );

                if ($activeAttempts > 0) {
                    \App\Core\Database::rollBack();
                    $transactionStarted = false;

                    \set_flash(
                        'error',
                        'This examination has active attempts. Close and finalize it before deleting.'
                    );

                    \redirect('/admin/examinations/' . $examId);
                    return;
                }

                \App\Core\Database::query(
                    'DELETE FROM examinations WHERE id = ?',
                    [$examId]
                );

                \App\Core\Database::commit();
                $transactionStarted = false;

            } catch (\Throwable $e) {

                if ($transactionStarted) {
                    try {
                        \App\Core\Database::rollBack();
                    } catch (\Throwable $rollbackError) {
                        error_log($rollbackError->getMessage());
                    }
                }

                error_log('[examination-delete] ' . $e->getMessage());

                \set_flash(
                    'error',
                    'Examination deletion failed. Check the server error log.'
                );

                \redirect('/admin/examinations');
                return;
            }

            try {
                \App\Services\AuditService::log(
                    \App\Core\Auth::id(),
                    'examination.permanently_deleted',
                    'examinations',
                    $examId,
                    'Deleted examination: ' . $exam['title']
                );
            } catch (\Throwable $e) {
                error_log('[examination-delete-audit] ' . $e->getMessage());
            }

            \set_flash(
                'success',
                'Examination "' . $exam['title'] .
                '" and its associated history were permanently deleted.'
            );

            \redirect('/admin/examinations');
        }
    }

    // Register the controller under the namespace expected by the router.
    class_alias(
        'ExaminationController',
        'App\\Controllers\\Admin\\ExaminationController'
    );
}
