<?php
declare(strict_types=1);

/**
 * NEC PREP front controller (WEB ROOT).
 *
 * This file MUST sit in the hosting document root (e.g. InfinityFree htdocs/)
 * together with assets/, as required by InfinityFree. All application code,
 * config, views and storage live next to it and are blocked from direct web
 * access through the root .htaccess.
 *
 * All requests are routed here (via .htaccess rewrite or the ?r= fallback).
 */

require __DIR__ . '/app/Core/bootstrap.php';

$router = new App\Core\Router();
require __DIR__ . '/routes/web.php';
$router->dispatch();
