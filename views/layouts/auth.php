<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'NEC PREP') ?> - NEC PREP</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<?php if ($flash = get_flash()): ?>
<div class="flash-stack">
    <?php foreach ($flash as $f): ?>
        <div class="flash-toast flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="auth-wrap">
    <div class="auth-side deco-corner">
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:24px;">
            <?= nec_emblem(56) ?>
            <div>
                <p class="brand-name" style="color:#fff;font:700 26px var(--font-heading);margin:0;">NEC PREP</p>
                <p class="tagline" style="margin:0;font-size:12px;"><?= e(nec_setting('site_fullname')) ?></p>
            </div>
        </div>
        <h2>Welcome to NEC PREP</h2>
        <p class="tagline"><?= e(nec_setting('site_tagline')) ?></p>
        <p style="font-size:14px;color:#f0e3c8;">
            A centralized preparation platform for the Nepal Engineering Council Licence Examination:
            structured syllabus, chapter-wise notes, an intelligent question bank, and full-length
            timed mock examinations with automatic scoring.
        </p>
        <p style="font-size:13px;color:var(--gold-light);">Prepare with Knowledge. Practice with Confidence. Achieve with Excellence.</p>
    </div>
    <div class="auth-form">
        <?= $content ?>
    </div>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
