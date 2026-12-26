<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Setting;

class Auth
{
    /**
     * Attempt login with rate limiting and role validation.
     *
     * Returns [success, error].
     */
    public static function attemptLogin(
        string $username,
        string $password,
        ?string $expectedRole = null
    ): array {
        $settings = Setting::all();

        $maxAttempts = max(
            3,
            (int) ($settings['max_login_attempts'] ?? 5)
        );

        $lockoutMin = max(
            5,
            (int) ($settings['login_lockout_minutes'] ?? 15)
        );

        $ip = client_ip();

        $since = date(
            'Y-m-d H:i:s',
            time() - $lockoutMin * 60
        );

        $failed = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts
             WHERE success = 0
               AND attempted_at > ?
               AND (username = ? OR ip_address = ?)',
            [$since, $username, $ip]
        );

        if ($failed >= $maxAttempts) {
            return [
                false,
                "Too many failed attempts. Please try again after {$lockoutMin} minutes."
            ];
        }

        $user = Database::fetch(
            'SELECT * FROM users
             WHERE username = ? OR email = ?
             LIMIT 1',
            [$username, $username]
        );

        $validRole = $expectedRole === null
            || in_array($expectedRole, ['admin', 'student'], true)
                && $user !== null
                && $user['role'] === $expectedRole;

        $ok = $user !== null
            && $user['status'] === 'active'
            && password_verify($password, $user['password_hash'])
            && $validRole;

        // Record unsuccessful attempts, including role mismatches.
        Database::insert('login_attempts', [
            'username' => mb_substr($username, 0, 60),
            'ip_address' => $ip,
            'success' => $ok ? 1 : 0,
        ]);

        if (!$ok) {
            $remaining = $maxAttempts - $failed - 1;

            return [
                false,
                'Invalid username or password. (' .
                max(0, $remaining) .
                ' attempts remaining)'
            ];
        }

        // Only now, after password AND role validation, create a session.
        Session::regenerate();

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['username'];
        $_SESSION['must_change_password'] =
            (bool) ($user['must_change_password'] ?? false);

        Database::update(
            'users',
            ['last_login_at' => now()],
            'id = ?',
            [$user['id']]
        );

        \App\Services\AuditService::log(
            (int) $user['id'],
            'login',
            'user',
            (int) $user['id'],
            'Role: ' . $user['role']
        );

        return [true, null];
    }

    /**
     * Validate the authenticated account against the database.
     */
    public static function check(): bool
    {
        if (empty($_SESSION['user_id'])) {
            return false;
        }

        $userId = (int) $_SESSION['user_id'];

        $user = Database::fetch(
            'SELECT id, role, status
             FROM users
             WHERE id = ?
             LIMIT 1',
            [$userId]
        );

        if (!$user || $user['status'] !== 'active') {
            Session::destroy();
            Session::start();

            set_flash(
                'error',
                'Your account has been deactivated by the administrator. Please contact the administrator for assistance.'
            );

            return false;
        }

        // Always use the database role, not an old session value.
        $_SESSION['user_role'] = $user['role'];

        return true;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user_id'])
            ? (int) $_SESSION['user_id']
            : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isStudent(): bool
    {
        return self::role() === 'student';
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        return Database::fetch(
            'SELECT * FROM users WHERE id = ?',
            [self::id()]
        );
    }

    public static function logout(): void
    {
        $id = self::id();

        if ($id) {
            \App\Services\AuditService::log(
                $id,
                'logout',
                'user',
                $id,
                null
            );
        }

        Session::destroy();
    }
}
