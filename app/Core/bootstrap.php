<?php
declare(strict_types=1);

/**
 * NEC PREP application bootstrap.
 */

define('BASE_PATH', dirname(__DIR__, 2));

error_reporting(E_ALL);
ini_set('display_errors', '1'); // set to '0' in production
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

$config = require BASE_PATH . '/config/app.php';
date_default_timezone_set($config['timezone']);

require BASE_PATH . '/app/Core/Session.php';
require BASE_PATH . '/app/Core/Csrf.php';
require BASE_PATH . '/app/Core/Auth.php';
require BASE_PATH . '/app/Core/Database.php';
require BASE_PATH . '/app/Core/Model.php';
require BASE_PATH . '/app/Core/Router.php';
require BASE_PATH . '/app/Core/View.php';
require BASE_PATH . '/app/Helpers/functions.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) require $file;
});

// Explicitly load StudentMiddleware.
$studentMiddlewareFile = BASE_PATH . '/app/Middleware/StudentMiddleware.php';

if (!is_file($studentMiddlewareFile)) {
    error_log('[NEC PREP] StudentMiddleware file missing: ' . $studentMiddlewareFile);
    throw new RuntimeException('StudentMiddleware.php not found.');
}

require_once $studentMiddlewareFile;

if (!class_exists(\App\Middleware\StudentMiddleware::class, false)) {
    throw new RuntimeException('StudentMiddleware class was not declared correctly.');
}

\App\Core\Session::start();
