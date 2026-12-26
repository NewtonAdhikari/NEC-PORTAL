<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Database;
use App\Models\User;
use App\Models\StudentProfile;
use App\Services\AuditService;

final class ProfileController
{
    public function show(): void
    {
        $id = Auth::id();
        $user = Database::fetch('SELECT u.*, p.full_name, p.phone, p.institution, p.bio FROM users u
                                 LEFT JOIN student_profiles p ON p.user_id = u.id WHERE u.id = ?', [$id]);
        view('student/profile/show', ['title' => 'My Profile', 'user' => $user, 'errors' => []], 'layouts/student.php');
    }

    public function update(): void
    {
        $id = Auth::id();
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $institution = trim((string) ($_POST['institution'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));

        $errors = [];
        if ($fullName === '') $errors['full_name'] = 'Full name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email required.';
        if (Database::value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $id])) {
            $errors['email'] = 'Email belongs to another account.';
        }

        if ($errors) {
            $user = array_merge((array) (Database::fetch('SELECT u.*, p.full_name, p.phone, p.institution, p.bio FROM users u
                LEFT JOIN student_profiles p ON p.user_id = u.id WHERE u.id = ?', [$id]) ?? []), [
                'full_name' => $fullName, 'email' => $email, 'phone' => $phone, 'institution' => $institution, 'bio' => $bio,
            ]);
            view('student/profile/show', ['title' => 'My Profile', 'user' => $user, 'errors' => $errors], 'layouts/student.php');
            return;
        }

        Database::beginTransaction();
        try {
            Database::update('users', ['email' => $email], 'id = ?', [$id]);
            Database::query(
                'INSERT INTO student_profiles (user_id, full_name, phone, institution, bio) VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), phone = VALUES(phone),
                     institution = VALUES(institution), bio = VALUES(bio)',
                [$id, $fullName, $phone ?: null, $institution ?: null, $bio ?: null]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[profile] ' . $e->getMessage());
        }
        AuditService::log($id, 'profile.update', 'user', $id, null);
        set_flash('success', 'Profile updated.');
        redirect('/student/profile');
    }

    public function changePassword(): void
    {
        $id = Auth::id();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $user = User::find($id);

        if (!$user || !password_verify($current, $user['password_hash'])) {
            set_flash('error', 'Your current password is incorrect.');
            redirect('/student/profile');
        }
        if (strlen($new) < 8) { set_flash('error', 'New password must be at least 8 characters.'); redirect('/student/profile'); }
        if ($new !== $confirm) { set_flash('error', 'New passwords do not match.'); redirect('/student/profile'); }

        Database::update('users', [
            'password_hash' => password_hash($new, PASSWORD_DEFAULT),
            'must_change_password' => 0,
        ], 'id = ?', [$id]);
        AuditService::log($id, 'password.change', 'user', $id, null);
        set_flash('success', 'Password changed successfully.');
        redirect('/student/profile');
    }
}
