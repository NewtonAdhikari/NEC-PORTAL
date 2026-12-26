<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, string $handler, ?string $middleware = null): void
    {
        $this->map('GET', $path, $handler, $middleware);
    }

    public function post(string $path, string $handler, ?string $middleware = null): void
    {
        $this->map('POST', $path, $handler, $middleware);
    }

  	private function map(
 	   string $method,
 	   string $path,
 	   string $handler,
  	  ?string $middleware
	): void {
  	  // Preserve "/" as the homepage route.
  	  $normalizedPath = '/' . trim($path, '/');

  	  if ($normalizedPath !== '/') {
  	      $normalizedPath = rtrim($normalizedPath, '/');
  	  }

  	  $this->routes[] = [
   	     'method'     => strtoupper($method),
   	     'path'       => $normalizedPath,
    	    'handler'    => $handler,
    	    'middleware' => $middleware,
    	];
	}

    public static function currentPath(): string
    {
        if (isset($_GET['r'])) {
            $path = '/' . ltrim((string) $_GET['r'], '/');
        } else {
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $script = str_replace('\\', '', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            if ($script !== '' && $script !== '/' && str_starts_with($path, $script)) {
                $path = substr($path, strlen($script));
            }
        }
        $path = '/' . trim($path, '/');
        if ($path !== '/') $path = rtrim($path, '/');
        return $path === '' ? '/' : $path;
    }

    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'HEAD') $method = 'GET';
        $path = self::currentPath();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            $pattern = preg_replace('~\{([a-zA-Z_]+)\}~', '(?P<$1>[A-Za-z0-9_\-\.]+)', $route['path']);
            $pattern = '~^' . str_replace('/', '\/', $pattern) . '$~';
            if (preg_match($pattern, $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) $params[$key] = $value;
                }
                if ($route['middleware'] !== null) {
                    $middlewareClass = 'App\\Middleware\\' . $route['middleware'];
                    $middleware = new $middlewareClass();
                    $blocked = $middleware->handle();
                    if ($blocked !== null) return;
                }
                $this->invoke($route['handler'], $params);
                return;
            }
        }

        http_response_code(404);
        \view('errors/404', ['title' => 'Page Not Found'], 'layouts/public.php');
    }

    private function invoke(string $handler, array $params): void
    {
        [$controller, $action] = explode('@', $handler);
        $class = 'App\\Controllers\\' . $controller;
        if (!class_exists($class)) {
            http_response_code(500);
            exit('Controller not found: ' . $class);
        }
        $instance = new $class();
        call_user_func([$instance, $action], $params);
    }
}
