<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'NEC PREP') ?> - NEC PREP</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<div class="topbar">
    <div class="container">
        <span><?= e(nec_setting('site_fullname')) ?></span>
        <span>
            <a href="<?= e(url('/login/student')) ?>">Student Login</a> &nbsp;|&nbsp;
            <a href="<?= e(url('/login/admin')) ?>">Administrator</a>
        </span>
    </div>
</div>

<header class="site-header">
    <div class="container">
        <a class="brand" href="<?= e(url('/')) ?>">
            <?= nec_emblem(46) ?>
            <span>
                <p class="brand-name">NEC PREP</p>
                <p class="brand-sub"><?= e(nec_setting('site_tagline')) ?></p>
            </span>
        </a>
        <nav class="main-nav" id="mainNav">
            <a href="<?= e(url('/')) ?>" class="<?= ($title ?? '') === 'Home' ? 'active' : '' ?>">Home</a>
            <a href="<?= e(url('/login/student')) ?>">Student Login</a>
            <a href="<?= e(url('/login/admin')) ?>">Administrator</a>
        </nav>
    </div>
</header>
<div class="deco-band"></div>

<?php if ($flash = get_flash()): ?>
<div class="flash-stack">
    <?php foreach ($flash as $f): ?>
        <div class="flash-toast flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<main>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="brand" style="margin-bottom:12px;">
                    <?= nec_emblem(40) ?>
                    <p class="brand-name" style="font-size:19px;">NEC PREP</p>
                </div>
                <p style="font-size:13.5px;"><?= e(nec_setting('site_tagline')) ?></p>
                <p style="font-size:13px;">Contact: <?= e(nec_setting('contact_email')) ?><?= nec_setting('contact_phone') ? ' | ' . e(nec_setting('contact_phone')) : '' ?></p>
            </div>
            <div>
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="<?= e(url('/login/student')) ?>">Student Login</a></li>
                    <li><a href="<?= e(url('/login/admin')) ?>">Administrator Login</a></li>
                    <li><a href="<?= e(url('/student/practice')) ?>">Practice Questions</a></li>
                </ul>
            </div>
            <div>
                <h4>Examinations</h4>
                <ul>
                    <li><a href="<?= e(url('/student/exams')) ?>">Available Examinations</a></li>
                    <li><a href="<?= e(url('/student/notes')) ?>">Notes Library</a></li>
                    <li><a href="<?= e(url('/student/syllabus')) ?>">Syllabus</a></li>
                </ul>
            </div>
            <div>
                <h4>Information</h4>
                <ul>
                    <li><a href="<?= e(url('/')) ?>">Platform Overview</a></li>
                    <li><a href="<?= e(url('/login/student')) ?>">Privacy Policy</a></li>
                    <li><a href="<?= e(url('/login/student')) ?>">Terms and Conditions</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">&copy; <?= date('Y') ?> NEC PREP - Nepal Engineering Council Licence Examination Preparation Platform which is Designed and Developed by Newton 	      			Adhikari . Independent preparation platform; not affiliated with the Nepal Engineering Council.</div>
    </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
