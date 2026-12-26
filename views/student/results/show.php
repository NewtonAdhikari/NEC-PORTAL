<div class="grid-2">
    <div class="card">
        <div class="card-title"><h3><?= e($attempt['title']) ?></h3>
            <a class="btn btn-outline btn-sm" href="<?= e(url('/student/results')) ?>">All Results</a></div>
        <p><strong>Attempt:</strong> #<?= (int) $attempt['id'] ?> (attempt <?= (int) $attempt['attempt_number'] ?>)</p>
        <p><strong>Status:</strong> <?= status_badge($attempt['status']) ?></p>
        <p><strong>Submitted:</strong> <?= e($attempt['submitted_at'] ?: '-') ?></p>
        <p><strong>Time taken:</strong> <?= $attempt['time_taken_seconds'] ? e(gmdate('H:i:s', (int) $attempt['time_taken_seconds'])) : '-' ?></p>
        <?php if ((int) $attempt['answer_review_enabled']): ?>
        <a class="btn btn-secondary mt-2" href="<?= e(url('/student/attempt/' . (int) $attempt['id'] . '/review')) ?>">Review Answers and Explanations</a>
        <?php endif; ?>
    </div>
    <div class="card">
        <div class="card-title"><h3>Result</h3></div>
        <?php if ($result): ?>
        <div class="grid-3">
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= e($result['percentage'] + 0) ?>%</div><div class="stat-label">Percentage</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= e($result['final_marks'] . '/' . $result['max_marks']) ?></div><div class="stat-label">Final Marks</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= $result['passed'] ? 'Yes' : 'No' ?></div><div class="stat-label"><?= $result['passed'] ? 'Passed' : 'Not Passed' ?></div></div>
        </div>
        <div class="table-wrap mt-2">
            <table class="data-table" data-enhance id="resultSummary">
                <thead><tr><th>Total Questions</th><th>Correct</th><th>Incorrect</th><th>Unattempted</th><th>Positive Marks</th><th>Negative Marks</th></tr></thead>
                <tbody><tr>
                    <td><?= (int) $result['total_questions'] ?></td>
                    <td><?= (int) $result['correct_answers'] ?></td>
                    <td><?= (int) $result['incorrect_answers'] ?></td>
                    <td><?= (int) $result['unattempted'] ?></td>
                    <td>+<?= e($result['positive_marks_obtained'] + 0) ?></td>
                    <td>-<?= e($result['negative_marks_obtained'] + 0) ?></td>
                </tr></tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="table-empty">Result pending. If the deadline has passed, this page will finalize and display your result.</div>
        <?php endif; ?>
    </div>
</div>

<?php if ($breakdown): ?>
<div class="card mt-2">
    <div class="card-title"><h3>Chapter-wise Breakdown</h3></div>
    <div class="table-wrap">
        <table class="data-table" data-enhance id="chapterBreakdown">
            <thead><tr><th>Chapter</th><th>Questions</th><th>Correct</th><th>Incorrect</th><th>Unattempted</th><th>Accuracy</th></tr></thead>
            <tbody>
            <?php foreach ($breakdown as $b): $tq = (int) $b['total_q']; $acc = $tq > 0 ? round(100 * (int) $b['correct'] / $tq) : 0; ?>
            <tr>
                <td><?= e($b['chapter_title'] ?: 'General') ?></td>
                <td><?= $tq ?></td>
                <td><?= (int) $b['correct'] ?></td>
                <td><?= (int) $b['incorrect'] ?></td>
                <td><?= (int) $b['unattempted'] ?></td>
                <td><span class="badge badge-<?= $acc < 40 ? 'danger' : ($acc < 65 ? 'warning' : 'success') ?>"><?= $acc ?>%</span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
