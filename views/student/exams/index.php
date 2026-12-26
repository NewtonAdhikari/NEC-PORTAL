<div class="card mb-3">
    <div class="card-title"><h3>Available Examinations</h3></div>
    <p class="text-secondary">Unit-wise, chapter-wise and full-length mock examinations published by your administrators. Each attempt generates questions according to the examination blueprint.</p>
    <?php if (!$exams): ?>
    <div class="table-empty">No examinations are open right now. Check back soon.</div>
    <?php endif; ?>
</div>

<div class="grid-3">
<?php foreach ($exams as $e): ?>
    <div class="card feature-card">
        <div class="flex-between">
            <h4 style="margin:0;"><?= e($e['title']) ?></h4>
            <span class="chip"><?= strtoupper(e($e['exam_type'])) ?></span>
        </div>
        <p class="text-secondary mt-2"><?= e($e['blueprint_name']) ?></p>
        <div class="flex">
            <span class="chip"><?= (int) $e['total_questions'] ?> questions</span>
            <span class="chip"><?= (int) $e['duration_minutes'] ?> min</span>
            <span class="chip">+<?= e($e['positive_marks'] + 0) ?>/<?= (float) $e['negative_marks'] > 0 ? '-' . e($e['negative_marks'] + 0) : '0' ?></span>
            <?php if ((int) $e['max_attempts'] > 0): ?>
            <span class="chip"><?= (int) $e['attempts_used'] ?>/<?= (int) $e['max_attempts'] ?> attempts used</span>
            <?php endif; ?>
        </div>
        <div class="mt-2">
            <?php
            $canAttempt = (int) $e['max_attempts'] === 0 || (int) $e['attempts_used'] < (int) $e['max_attempts'];
            $window = ($e['available_from'] === null || $e['available_from'] <= date('Y-m-d H:i:s')) && ($e['available_until'] === null || $e['available_until'] >= date('Y-m-d H:i:s'));
            ?>
            <?php if (!$window): ?>
                <span class="badge badge-info">Outside availability window</span>
            <?php elseif (!$canAttempt): ?>
                <span class="badge badge-muted">Attempt limit reached</span>
            <?php else: ?>
            <form method="post" action="<?= e(url('/student/exams/' . (int) $e['id'] . '/start')) ?>" data-confirm="Start the examination now? The timer begins immediately.">
                <?= csrf_field() ?>
                <button class="btn btn-primary" type="submit">Start Examination</button>
            </form>
            <?php endif; ?>
        </div>
        <p class="text-secondary" style="font-size:12px;margin-top:10px;">Window: <?= e($e['available_from'] ?: 'open') ?> &rarr; <?= e($e['available_until'] ?: 'open') ?></p>
    </div>
<?php endforeach; ?>
</div>
