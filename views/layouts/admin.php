<?php
/** Admin sidebar navigation - all modules from the spec. */
$adminNav = [
    ['Dashboard', '/admin', 'M3 12l9-9 9 9v9h-6v-6h-6v6H3z'],
    ['Student Management', '/admin/students', 'M12 12a4 4 0 100-8 4 4 0 000 8zm-8 9a8 8 0 0116 0'],
    ['Syllabus Management', '/admin/syllabus', 'M4 5h16v3H4zm0 5h16v3H4zm0 5h10v3H4z'],
    ['Notes Management', '/admin/notes', 'M6 2h9l5 5v15H6zm8 1v5h5'],
    ['Question Bank', '/admin/questions', 'M5 3h14v18l-7-4-7 4z'],
    ['Question Import', '/admin/questions/import', 'M12 3v12m0 0l-4-4m4 4l4-4M4 21h16'],
    ['Blueprint Management', '/admin/blueprints', 'M12 2l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z'],
    ['Examination Management', '/admin/examinations', 'M5 4h14v17H5zm3 4h8m-8 4h8m-8 4h5'],
    ['Examination Monitoring', '/admin/monitoring', 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zm10 3a3 3 0 100-6 3 3 0 000 6z'],
    ['Examination Results', '/admin/results', 'M4 20V10m6 10V4m6 16v-7'],
    ['Student Performance', '/admin/analytics', 'M3 3v18h18M7 14l4-5 4 3 5-7'],
    ['Platform Settings', '/admin/settings', 'M12 15a3 3 0 100-6 3 3 0 000 6zm7-3a7 7 0 01-.1 1.2l2 1.6-2 3.4-2.4-1a7 7 0 01-2 1.2L14 21h-4l-.5-2.6a7 7 0 01-2-1.2l-2.4 1-2-3.4 2-1.6A7 7 0 015 12a7 7 0 01.1-1.2l-2-1.6 2-3.4 2.4 1a7 7 0 012-1.2L10 3h4l.5 2.6a7 7 0 012 1.2l2.4-1 2 3.4-2 1.6c.07.4.1.8.1 1.2z'],
    ['Audit Logs', '/admin/audit', 'M4 4h16v16H4zm4 4h8m-8 4h8m-8 4h5'],
];
$current = \App\Core\Router::currentPath();
$isActive = function (string $path) use ($current): bool {
    return $path === $current || ($path !== '/admin' && str_starts_with($current, $path));
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'Admin') ?> - NEC PREP Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <?= nec_emblem(36) ?>
            <span>
                <p class="brand-name" style="color:#fff;">NEC PREP</p>
                <p class="brand-sub">Administrator Panel</p>
            </span>
        </div>
        <ul class="sidebar-nav">
            <li class="nav-group-label">Overview</li>
            <?php foreach (array_slice($adminNav, 0, 2) as $item): ?>
                <li><a href="<?= e(url($item[1])) ?>" class="<?= $isActive($item[1]) ? 'active' : '' ?>"><?= e($item[0]) ?></a></li>
            <?php endforeach; ?>
            <li class="nav-group-label">Content</li>
            <?php foreach (array_slice($adminNav, 2, 5) as $item): ?>
                <li><a href="<?= e(url($item[1])) ?>" class="<?= $isActive($item[1]) ? 'active' : '' ?>"><?= e($item[0]) ?></a></li>
            <?php endforeach; ?>
            <li class="nav-group-label">Examinations</li>
            <?php foreach (array_slice($adminNav, 7, 5) as $item): ?>
                <li><a href="<?= e(url($item[1])) ?>" class="<?= $isActive($item[1]) ? 'active' : '' ?>"><?= e($item[0]) ?></a></li>
            <?php endforeach; ?>
            <li class="nav-group-label">System</li>
            <?php foreach (array_slice($adminNav, 12) as $item): ?>
                <li><a href="<?= e(url($item[1])) ?>" class="<?= $isActive($item[1]) ? 'active' : '' ?>"><?= e($item[0]) ?></a></li>
            <?php endforeach; ?>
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
                <div class="breadcrumb"><a href="<?= e(url('/')) ?>">Home</a> / <a href="<?= e(url('/admin')) ?>">Admin</a> / <?= e($title ?? '') ?></div>
            </div>
            <span class="spacer"></span>
            <span class="text-secondary">Admin: <strong><?= e($_SESSION['user_name'] ?? '') ?></strong></span>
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
