<div class="card">
    <div class="card-title">
        <h3>Import Preview: <?= e($job['filename']) ?></h3>
        <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/questions/import')) ?>">Cancel</a>
    </div>
    <div class="grid-3 mb-2">
        <div class="card stat-card" style="box-shadow:none;"><div class="stat-value"><?= (int) $job['total_rows'] ?></div><div class="stat-label">Total Rows</div></div>
        <div class="card stat-card" style="box-shadow:none;"><div class="stat-value" style="color:var(--success);"><?= (int) $job['valid_rows'] ?></div><div class="stat-label">Valid Rows</div></div>
        <div class="card stat-card" style="box-shadow:none;"><div class="stat-value" style="color:var(--danger);"><?= (int) $job['invalid_rows'] ?></div><div class="stat-label">Invalid Rows</div></div>
    </div>

    <?php if ($invalid): ?>
    <div class="alert alert-warning"><strong><?= count($invalid) ?> row(s) will NOT be imported:</strong>
        <ul style="margin:8px 0 0;padding-left:20px;">
            <?php foreach ($invalid as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <?php if ($valid): ?>
    <h3>Valid rows to import</h3>
    <div class="table-wrap" style="max-height:400px;overflow:auto;">
        <table class="data-table" data-enhance id="previewTable">
            <thead><tr><th>#</th><th>Chapter</th><th>Unit</th><th>Question</th><th>Correct</th><th>Difficulty</th><th>Marks</th></tr></thead>
            <tbody>
            <?php foreach ($valid as $i => $v): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= (int) $v['chapter_id'] ?></td>
                <td><?= (int) $v['unit_id'] ?></td>
                <td style="max-width:320px;"><?= e(mb_substr($v['question_text'], 0, 100)) ?></td>
                <td><?= strtoupper(e($v['correct_answer'])) ?></td>
                <td><?= difficulty_badge($v['difficulty']) ?></td>
                <td><?= e($v['marks'] + 0) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <form method="post" action="<?= e(url('/admin/questions/import/' . (int) $job['id'] . '/confirm')) ?>" class="mt-2" data-confirm="Import <?= count($valid) ?> valid questions now?">
        <?= csrf_field() ?>
        <button class="btn btn-primary btn-lg" type="submit">Confirm Import (<?= count($valid) ?> questions)</button>
    </form>
    <?php else: ?>
    <div class="alert alert-error">No valid rows to import. Fix the errors listed above and upload again.</div>
    <?php endif; ?>
</div>
