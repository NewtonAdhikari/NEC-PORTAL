<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;

/** Verify CSRF token on every POST request. */
final class CsrfMiddleware
{
    public function handle(): ?bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !Csrf::verify()) {
            set_flash('error', 'Your session expired. Please try again.');
            redirect(App\Core\Router::currentPath());
        }
        return null;
    }
}
