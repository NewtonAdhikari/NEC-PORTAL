<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Csrf;

class AdminMiddleware
{
    public function handle(): ?bool
    {
        if (
            ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            && !\App\Core\Csrf::verify()
        ) {
            if (self::wantsJson()) {
                json_response([
                    'ok' => false,
                    'error' => 'Invalid or missing CSRF token.'
                ], 419);
            }

            set_flash(
                'error',
                'Your session expired. Please try again.'
            );

            redirect('/login/admin');
            return false;
        }

        if (!Auth::check()) {
            if (self::wantsJson()) {
                json_response([
                    'ok' => false,
                    'error' => 'Authentication required.'
                ], 401);
            }

            set_flash('error', 'Please log in to continue.');
            redirect('/login/admin');
            return false;
        }

        if (!Auth::isAdmin()) {
            if (self::wantsJson()) {
                json_response([
                    'ok' => false,
                    'error' => 'Forbidden.'
                ], 403);
            }

            if (Auth::isStudent()) {
                set_flash(
                    'error',
                    'Student accounts cannot access the administration area.'
                );

                redirect('/student');
                return false;
            }

            Auth::logout();

            set_flash(
                'error',
                'You are not authorized to access the administration area.'
            );

            redirect('/login/admin');
            return false;
        }

        return null;
    }

    public static function wantsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = strtolower(
            $_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''
        );

        return str_contains($accept, 'application/json')
            || $xhr === 'xmlhttprequest';
    }
}
