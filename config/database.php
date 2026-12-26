<?php
declare(strict_types=1);

/**
 * Database configuration.
 * Reads credentials from the .env file located at project root.
 * On InfinityFree the host is NOT "localhost" - use the assigned SQL host.
 */
function nec_env_load(): void
{
    static $loaded = false;
    if ($loaded) return;
    $loaded = true;
    $file = BASE_PATH . '/.env';
    if (!is_readable($file)) return;
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $pos = strpos($line, '=');
        if ($pos === false) continue;
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        $val = trim($val, "\"'");
        $_ENV[$key] = $val;
    }
}

function nec_env(string $key, string $default = ''): string
{
    nec_env_load();
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

return [
    'host'     => nec_env('DB_HOST', '127.0.0.1'),
    'port'     => nec_env('DB_PORT', '3306'),
    'database' => nec_env('DB_NAME', 'nec_prep'),
    'username' => nec_env('DB_USER', 'root'),
    'password' => nec_env('DB_PASS', ''),
    'charset'  => 'utf8mb4',
    'options'  => [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ],
];
