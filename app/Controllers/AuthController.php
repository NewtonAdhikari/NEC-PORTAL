<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Services\AuditService;

final class AuthController
{
    public function showStudentLogin(): void
    {
        if (Auth::check()) {
            if (Auth::isAdmin()) {
                redirect('/admin');
                return;
            }

            if (Auth::isStudent()) {
                redirect('/student');
                return;
            }
        }

        view('auth/login_student', [
            'title' => 'Student Login'
        ], 'layouts/auth.php');
    }

    public function showAdminLogin(): void
    {
        if (Auth::check()) {
            if (Auth::isAdmin()) {
                redirect('/admin');
                return;
            }

            if (Auth::isStudent()) {
                redirect('/student');
                return;
            }
        }

        view('auth/login_admin', [
            'title' => 'Administrator Login'
        ], 'layouts/auth.php');
    }

    /**
     * Authenticate only against the role selected by the login portal.
     */
    public function login(): void
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $role = (string) ($_POST['login_as'] ?? 'student');

        if (!in_array($role, ['admin', 'student'], true)) {
            $role = 'student';
        }

        $loginUrl = $role === 'admin'
            ? '/login/admin'
            : '/login/student';

        if ($username === '' || $password === '') {
            set_flash('error', 'Username and password are required.');
            set_old(['username' => $username]);
            redirect($loginUrl);
            return;
        }

        clear_old();

        // The requested role is checked BEFORE a session is created.
        [$ok, $error] = Auth::attemptLogin(
            $username,
            $password,
            $role
        );

        if (!$ok) {
            set_flash('error', $error);
            set_old(['username' => $username]);
            redirect($loginUrl);
            return;
        }

        // Destination is determined by the verified database role.
        if (Auth::isAdmin()) {
            redirect('/admin');
            return;
        }

        if (Auth::isStudent()) {
            redirect('/student');
            return;
        }

        Auth::logout();

        set_flash('error', 'Your account does not have a valid login role.');
        redirect($loginUrl);
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/');
    }

    /**
     * One-time secure initial administrator setup.
     */
    public function showSetup(): void
    {
        if (\App\Models\User::adminExists()) {
            view('auth/setup', [
                'title' => 'Setup',
                'done' => true,
                'errors' => []
            ], 'layouts/auth.php');

            return;
        }

        view('auth/setup', [
            'title' => 'Initial Setup',
            'done' => false,
            'errors' => []
        ], 'layouts/auth.php');
    }

    public function createSetup(): void
    {
        if (\App\Models\User::adminExists()) {
            set_flash(
                'error',
                'Setup is already complete. An administrator account already exists.'
            );

            redirect('/login/admin');
            return;
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];

        if (!preg_match('/^[A-Za-z0-9_.\-]{4,60}$/', $username)) {
            $errors['username'] = 'Username must be 4-60 characters (letters, numbers, dot, dash, underscore).';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'A valid email is required.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }

        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }

        if (\App\Models\User::findByUsernameOrEmail($username)) {
            $errors['username'] = 'Username already taken.';
        }

        if ($errors) {
            view('auth/setup', [
                'title' => 'Initial Setup',
                'done' => false,
                'errors' => $errors
            ], 'layouts/auth.php');

            return;
        }

        $id = Database::insert('users', [
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'admin',
            'status' => 'active',
        ]);

        AuditService::log(
            $id,
            'setup.admin_created',
            'user',
            $id,
            'Initial administrator created.'
        );

        set_flash(
            'success',
            'Administrator account created. Please log in.'
        );

        redirect('/login/admin');
    }
}
