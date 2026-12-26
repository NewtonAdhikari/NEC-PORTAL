<?php $current = \App\Core\Router::currentPath(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'Student') ?> - NEC PREP</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <?= nec_emblem(36) ?>
            <span>
                <p class="brand-name" style="color:#fff;">NEC PREP</p>
                <p class="brand-sub">Student Portal</p>
            </span>
        </div>
        <ul class="sidebar-nav">
            <li class="nav-group-label">Learn</li>
            <li><a href="<?= e(url('/student')) ?>" class="<?= $current === '/student' ? 'active' : '' ?>">Dashboard</a></li>
            <li><a href="<?= e(url('/student/syllabus')) ?>" class="<?= str_starts_with($current, '/student/syllabus') ? 'active' : '' ?>">Browse Syllabus</a></li>
            <li><a href="<?= e(url('/student/notes')) ?>" class="<?= str_starts_with($current, '/student/notes') ? 'active' : '' ?>">Notes Library</a></li>
            <li><a href="<?= e(url('/student/practice')) ?>" class="<?= str_starts_with($current, '/student/practice') ? 'active' : '' ?>">Practice Questions</a></li>
            <li class="nav-group-label">Examinations</li>
            <li><a href="<?= e(url('/student/exams')) ?>" class="<?= $current === '/student/exams' ? 'active' : '' ?>">Available Examinations</a></li>
            <li><a href="<?= e(url('/student/results')) ?>" class="<?= str_starts_with($current, '/student/results') ? 'active' : '' ?>">My Results</a></li>
            <li><a href="<?= e(url('/student/performance')) ?>" class="<?= $current === '/student/performance' ? 'active' : '' ?>">My Performance</a></li>
            <li class="nav-group-label">Account</li>
            <li><a href="<?= e(url('/student/profile')) ?>" class="<?= $current === '/student/profile' ? 'active' : '' ?>">My Profile</a></li>
            <li>
                <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?>
                    <a href="#" onclick="this.closest('form').submit();return false;">Logout</a>
                </form>
            </li>
        </ul>
    </aside>

    <div class="main-area">
        <header class="topbar-main">
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle navigation">&#9776;</button>
            <div>
                <h1 style="font-size:18px;margin:0;color:var(--primary-dark);"><?= e($title ?? '') ?></h1>
                <div class="breadcrumb"><a href="<?= e(url('/')) ?>">Home</a> / <?= e($title ?? '') ?></div>
            </div>
            <span class="spacer"></span>
            <span class="text-secondary"><strong><?= e($_SESSION['user_name'] ?? '') ?></strong></span>
            <form method="post" action="<?= e(url('/logout')) ?>" style="margin:0;"><?= csrf_field() ?>
                <button class="btn btn-outline btn-sm" type="submit">Logout</button>
            </form>
        </header>

        <?php if ($flash = get_flash()): ?>
        <div class="flash-stack">
            <?php foreach ($flash as $f): ?>
                <div class="flash-toast flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="content">
            <?= $content ?>
        </div>
    </div>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
