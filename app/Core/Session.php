<?php
declare(strict_types=1);

namespace App\Core;

class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $config = require BASE_PATH . '/config/app.php';
        session_name($config['session_name']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Idle timeout
        $timeout = (int) ($config['session_timeout_minutes'] ?? 120);
        if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $timeout * 60) {
            self::destroy();
            return;
        }
        $_SESSION['last_activity'] = time();

        // Absolute lifetime (12h)
        if (!isset($_SESSION['created_at'])) $_SESSION['created_at'] = time();
        if (time() - (int) $_SESSION['created_at'] > 43200) self::destroy();
    }

    public static function regenerate(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) self::start();
        session_regenerate_id(true);
    }

    
	public static function destroy(): void
	{
    	if (session_status() === PHP_SESSION_ACTIVE) {
	
    	    // Capture existing session cookie configuration.
        	$params = session_get_cookie_params();
        	$sessionName = session_name();

        	// Clear session data.
        	$_SESSION = [];

       		 // Expire the browser's session cookie.
       		 setcookie($sessionName, '', [
            	'expires' => time() - 42000,
            	'path' => $params['path'],
          	    'domain' => $params['domain'],
            	'secure' => $params['secure'],
            	'httponly' => $params['httponly'],
            	'samesite' => $params['samesite'] ?? 'Lax'
        	]);

	        // Destroy the server-side session.
    	    session_destroy();
    	}
	}


    public static function set(string $key, mixed $value): void { $_SESSION[$key] = $value; }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function remove(string $key): void { unset($_SESSION[$key]); }
}
