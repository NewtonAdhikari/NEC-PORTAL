
<?php

if (!class_exists('App\\Middleware\\StudentMiddleware', false)) {

    class NECStudentMiddleware
    {
        public function handle(): ?bool
        {
            if (!\App\Core\Auth::check()) {
                \set_flash(
                    'error',
                    'Please log in to continue.'
                );

                \redirect('/login/student');
                return false;
            }

            // Administrators must never enter the student portal.
            if (!\App\Core\Auth::isStudent()) {

                if (\App\Core\Auth::isAdmin()) {
                    \set_flash(
                        'error',
                        'Administrator accounts cannot access the student portal.'
                    );

                    \redirect('/admin');
                    return false;
                }

                \App\Core\Auth::logout();

                \set_flash(
                    'error',
                    'You are not authorized to access the student portal.'
                );

                \redirect('/login/student');
                return false;
            }

            // Verify CSRF on student POST requests.
            if (
                ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
                && !\App\Core\Csrf::verify()
            ) {
                \set_flash(
                    'error',
                    'Your security token expired. Please try again.'
                );

                \redirect('/login/student');
                return false;
            }

            return null;
        }
    }

    class_alias(
        NECStudentMiddleware::class,
        'App\\Middleware\\StudentMiddleware'
    );
}
