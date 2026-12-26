<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Auth;
use App\Models\User;
use App\Models\StudentProfile;
use App\Services\AuditService;
use App\Validators\Validator;

final class StudentController
{
    public function index(): void
    {
        [$page, $perPage, $offset] = paginate_params(20);
        $search = trim((string) ($_GET['search'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $where = "u.role = 'student'";
        $params = [];
        if ($search !== '') {
            $where .= ' AND (u.username LIKE ? OR p.full_name LIKE ? OR u.email LIKE ?)';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }
        if ($status !== '') { $where .= ' AND u.status = ?'; $params[] = $status; }

        $total = (int) Database::value(
            "SELECT COUNT(*) FROM users u LEFT JOIN student_profiles p ON p.user_id = u.id WHERE $where", $params);
        $students = Database::fetchAll(
            "SELECT u.*, p.full_name, p.phone,
                    (SELECT COUNT(*) FROM examination_attempts a WHERE a.student_id = u.id AND a.status <> 'in_progress') AS attempts
             FROM users u LEFT JOIN student_profiles p ON p.user_id = u.id
             WHERE $where ORDER BY u.id DESC LIMIT $perPage OFFSET $offset", $params);

        view('admin/students/index', [
            'title' => 'Student Management', 'students' => $students, 'total' => $total,
            'page' => $page, 'perPage' => $perPage, 'search' => $search, 'status' => $status,
        ], 'layouts/admin.php');
    }

    public function showCreate(): void
    {
        view('admin/students/form', ['title' => 'Create Student', 'student' => null, 'errors' => []], 'layouts/admin.php');
    }

    public function create(): void
    {
        $data = [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'username' => trim((string) ($_POST['username'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'institution' => trim((string) ($_POST['institution'] ?? '')),
            'status' => ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
            'password' => (string) ($_POST['password'] ?? ''),
        ];

        $v = (new Validator($data))
            ->required('full_name', 'Full name')->required('username', 'Username')
            ->required('email', 'Email')->email('email', 'Email')
            ->required('password', 'Password')->min('password', 8, 'Password');
        $errors = $v->errors();
        if (!preg_match('/^[A-Za-z0-9_.\-]{4,60}$/', $data['username'])) {
            $errors['username'] = 'Username must be 4-60 characters (letters, numbers, dot, dash, underscore).';
        }
        if (User::findByUsernameOrEmail($data['username'])) $errors['username'] = 'Username already exists.';
        if (Database::value('SELECT id FROM users WHERE email = ?', [$data['email']])) $errors['email'] = 'Email already exists.';

        if ($errors) {
            view('admin/students/form', ['title' => 'Create Student', 'student' => $data, 'errors' => $errors], 'layouts/admin.php');
            return;
        }

        Database::beginTransaction();
        try {
            $userId = Database::insert('users', [
                'username' => $data['username'],
                'email' => $data['email'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'role' => 'student',
                'status' => $data['status'],
                'must_change_password' => 1,
            ]);
            Database::insert('student_profiles', [
                'user_id' => $userId, 'full_name' => $data['full_name'],
                'phone' => $data['phone'] ?: null, 'institution' => $data['institution'] ?: null,
            ]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[student-create] ' . $e->getMessage());
            set_flash('error', 'Could not create the student account.');
            redirect('/admin/students/create');
        }

        AuditService::log(Auth::id(), 'student.create', 'user', $userId, 'Username: ' . $data['username']);
        set_flash('success', 'Student "' . $data['username'] . '" created. Initial password: ' . $data['password'] . ' (student must change it at first login).');
        redirect('/admin/students');
    }

    public function showEdit(array $params): void
    {
        $userId = (int) ($params['id'] ?? 0);
        $student = Database::fetch(
            'SELECT u.*, p.full_name, p.phone, p.institution FROM users u
             LEFT JOIN student_profiles p ON p.user_id = u.id
             WHERE u.id = ? AND u.role = ?', [$userId, 'student']);
        if (!$student) { set_flash('error', 'Student not found.'); redirect('/admin/students'); }
        view('admin/students/form', ['title' => 'Edit Student', 'student' => $student, 'errors' => []], 'layouts/admin.php');
    }

    public function update(array $params): void
    {
        $userId = (int) ($params['id'] ?? 0);
        $user = Database::fetch("SELECT * FROM users WHERE id = ? AND role = 'student'", [$userId]);
        if (!$user) { set_flash('error', 'Student not found.'); redirect('/admin/students'); }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $institution = trim((string) ($_POST['institution'] ?? ''));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $errors = [];
        if ($fullName === '') $errors['full_name'] = 'Full name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email required.';
        if (Database::value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $userId])) $errors['email'] = 'Email belongs to another account.';

        if ($errors) {
            $student = array_merge((array) $user, [
                'full_name' => $fullName, 'email' => $email, 'phone' => $phone, 'institution' => $institution, 'status' => $status,
            ]);
            view('admin/students/form', ['title' => 'Edit Student', 'student' => $student, 'errors' => $errors], 'layouts/admin.php');
            return;
        }

        Database::beginTransaction();
        try {
            Database::update('users', ['email' => $email, 'status' => $status], 'id = ?', [$userId]);
            Database::query(
                'INSERT INTO student_profiles (user_id, full_name, phone, institution) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), phone = VALUES(phone), institution = VALUES(institution)',
                [$userId, $fullName, $phone ?: null, $institution ?: null]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[student-update] ' . $e->getMessage());
        }
        AuditService::log(Auth::id(), 'student.update', 'user', $userId, null);
        set_flash('success', 'Student updated.');
        redirect('/admin/students');
    }

    public function toggleStatus(array $params): void
    {
        $userId = (int) ($params['id'] ?? 0);
        $user = Database::fetch("SELECT * FROM users WHERE id = ? AND role = 'student'", [$userId]);
        if ($user) {
            $new = $user['status'] === 'active' ? 'inactive' : 'active';
            Database::update('users', ['status' => $new], 'id = ?', [$userId]);
            AuditService::log(Auth::id(), 'student.status', 'user', $userId, 'New status: ' . $new);
            set_flash('success', 'Student account ' . ($new === 'active' ? 'activated' : 'deactivated') . '.');
        }
        redirect('/admin/students');
    }

    public function resetPassword(array $params): void
    {
        $userId = (int) ($params['id'] ?? 0);
        $new = (string) ($_POST['new_password'] ?? '');
        if (strlen($new) < 8) {
            set_flash('error', 'New password must be at least 8 characters.');
        } elseif (Database::value("SELECT id FROM users WHERE id = ? AND role = 'student'", [$userId])) {
            Database::update('users', [
                'password_hash' => password_hash($new, PASSWORD_DEFAULT),
                'must_change_password' => 1,
            ], 'id = ?', [$userId]);
            AuditService::log(Auth::id(), 'student.password_reset', 'user', $userId, null);
            set_flash('success', 'Password reset. New password: ' . $new);
        }
        redirect('/admin/students');
    }

    /**
     * Permanently delete a student and their student-owned records.
     * Shared questions, exams, syllabus, notes and other users are preserved.
     */
    public function destroy(array $params): void
    {
        $userId = (int) ($params['id'] ?? 0);
        $confirmation = (string) ($_POST['confirmation'] ?? '');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            set_flash('error', 'Invalid request method.');
            redirect('/admin/students');
            return;
        }

        if ($confirmation !== 'DELETE') {
            set_flash('error', 'Type DELETE exactly to confirm permanent deletion.');
            redirect('/admin/students');
            return;
        }

        if ($userId <= 0 || $userId === Auth::id()) {
            set_flash('error', 'This student account cannot be deleted.');
            redirect('/admin/students');
            return;
        }

        $student = null;

        try {
            Database::beginTransaction();

            // Lock and verify the target account; never allow deleting an admin.
            $student = Database::fetch(
                "SELECT id, username
                 FROM users
                 WHERE id = ? AND role = 'student'
                 LIMIT 1 FOR UPDATE",
                [$userId]
            );

            if (!$student) {
                Database::rollBack();
                set_flash('error', 'Student not found.');
                redirect('/admin/students');
                return;
            }

            // These tables do not have ON DELETE CASCADE to users.
            Database::query(
                'DELETE FROM examination_results WHERE student_id = ?',
                [$userId]
            );

            Database::query(
                'DELETE FROM exam_violations WHERE student_id = ?',
                [$userId]
            );

            Database::query(
                'DELETE FROM notifications WHERE user_id = ?',
                [$userId]
            );

            // Remove the student's audit trail. The administrator's deletion
            // event is recorded separately after the transaction commits.
            Database::query(
                'DELETE FROM audit_logs WHERE user_id = ? OR (entity_type = ? AND entity_id = ?)',
                [$userId, 'user', $userId]
            );

            // Login attempts are keyed by username rather than user_id.
            Database::query(
                'DELETE FROM login_attempts WHERE username = ?',
                [$student['username']]
            );

            // Cascades remove profile, sessions, reset tokens, attempts,
            // examination questions and answers associated with those attempts.
            $deleted = Database::query(
                "DELETE FROM users WHERE id = ? AND role = 'student'",
                [$userId]
            )->rowCount();

            if ($deleted !== 1) {
                throw new \RuntimeException('The student account was not deleted.');
            }

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[student-delete] ' . $e->getMessage());

            set_flash(
                'error',
                'Student deletion failed. The database changes were rolled back.'
            );
            redirect('/admin/students');
            return;
        }

        // Keep an administrator audit event, not the student's personal history.
        AuditService::log(
            Auth::id(),
            'student.permanently_deleted',
            'user',
            $userId,
            'Permanently deleted student username: ' . (string) $student['username']
        );

        set_flash('success', 'Student account and associated history permanently deleted.');
        redirect('/admin/students');
    }

    /** Student profile + examination history + performance. */
    public function show(array $params): void
    {
        $userId = (int) ($params['id'] ?? 0);
        $student = Database::fetch(
            'SELECT u.*, p.full_name, p.phone, p.institution FROM users u
             LEFT JOIN student_profiles p ON p.user_id = u.id WHERE u.id = ? AND u.role = ?', [$userId, 'student']);
        if (!$student) { set_flash('error', 'Student not found.'); redirect('/admin/students'); }

        $history = \App\Models\ExaminationResult::byStudent($userId);
        $chapterPerf = \App\Services\ResultService::chapterPerformance($userId);
        view('admin/students/show', [
            'title' => 'Student Profile', 'student' => $student,
            'history' => $history, 'chapterPerf' => $chapterPerf,
        ], 'layouts/admin.php');
    }
}
