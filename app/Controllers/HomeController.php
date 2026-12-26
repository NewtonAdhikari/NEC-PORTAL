<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Router;
use App\Core\Session;
use App\Models\Chapter;
use App\Services\AuditService;
use App\Services\ResultService;

final class HomeController
{
    public function index(): void
    {
        ResultService::finalizeExpired(); // lazy maintenance, no cron
        $chapters = Chapter::ordered('published');
        view('public/home', ['title' => 'Home', 'chapters' => $chapters], 'layouts/public.php');
    }
}
