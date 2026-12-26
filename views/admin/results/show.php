<div class="grid-2">
    <div class="card">
        <div class="card-title"><h3>Attempt #<?= (int) $attempt['id'] ?></h3>
            <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/results')) ?>">Back</a></div>
        <p><strong>Student:</strong> <?= e($attempt['student_name'] ?: $attempt['student_username']) ?></p>
        <p><strong>Examination:</strong> <?= e($attempt['title']) ?> <span class="chip"><?= strtoupper(e($attempt['exam_type'])) ?></span></p>
        <p><strong>Status:</strong> <?= status_badge($attempt['status']) ?></p>
        <p><strong>Blueprint version:</strong> #<?= (int) $attempt['blueprint_version_id'] ?></p>
        <p><strong>Started:</strong> <?= e($attempt['started_at']) ?></p>
        <p><strong>Deadline:</strong> <?= e($attempt['deadline_at']) ?></p>
        <p><strong>Submitted:</strong> <?= e($attempt['submitted_at'] ?: '-') ?></p>
        <p><strong>Time taken:</strong> <?= $attempt['time_taken_seconds'] ? e(gmdate('H:i:s', (int) $attempt['time_taken_seconds'])) : '-' ?></p>
    </div>
    <div class="card">
        <div class="card-title"><h3>Result</h3></div>
        <?php if ($result): ?>
        <div class="grid-2">
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= e($result['final_marks'] . ' / ' . $result['max_marks']) ?></div><div class="stat-label">Final Marks</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= e($result['percentage'] + 0) ?>%</div><div class="stat-label">Percentage</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value" style="color:var(--success);"><?= (int) $result['correct_answers'] ?></div><div class="stat-label">Correct</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value" style="color:var(--danger);"><?= (int) $result['incorrect_answers'] ?></div><div class="stat-label">Incorrect</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= (int) $result['unattempted'] ?></div><div class="stat-label">Unattempted</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= $result['passed'] ? 'Yes' : 'No' ?></div><div class="stat-label">Passed</div></div>
        </div>
        <?php else: ?>
        <div class="table-empty">Result pending (attempt still in progress).</div>
        <?php endif; ?>
    </div>
</div>

<?php if ($violations): ?>
<div class="card mt-2">
    <div class="card-title"><h3>Browser Violations (<?= count($violations) ?>)</h3></div>
    <div class="table-wrap">
        <table class="data-table" data-enhance id="attemptViolations">
            <thead><tr><th>Time</th><th>Type</th><th>Details</th></tr></thead>
            <tbody>
            <?php foreach ($violations as $v): ?>
            <tr><td><?= e($v['occurred_at']) ?></td><td><span class="badge badge-warning"><?= e(ucwords(str_replace('_', ' ', $v['violation_type']))) ?></span></td><td><?= e($v['details'] ?: '-') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card mt-2">
    <div class="card-title"><h3>Question-by-Question Review</h3></div>
    <div class="table-wrap">
        <table class="data-table" data-enhance id="attemptQuestions">
            <thead><tr><th>#</th><th>Question</th><th>Student Answer</th><th>Correct</th><th>Marks</th></tr></thead>
            <tbody>
            <?php foreach ($questions as $i => $q): $opts = json_decode($q['options_snapshot'], true) ?: []; $correctText = '';
            foreach ($opts as $o) { if ($o['key'] === $q['correct_answer_key']) $correctText = $o['text']; } ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td style="max-width:380px;"><?= e(mb_substr($q['question_text_snapshot'], 0, 120)) ?></td>
                <td><?= $q['answer_key'] ? e(strtoupper($q['answer_key']) . ' - ' . (isset($opts[0]) ? '' : '')) : '<span class="text-secondary">Unattempted</span>' ?></td>
                <td><?= e(strtoupper($q['correct_answer_key'])) ?></td>
                <td><?= $q['answer_key'] === $q['correct_answer_key'] && $q['answer_key'] ? '+' . e($q['marks'] + 0) : ($q['answer_key'] ? '-' . e($q['negative_marks'] + 0) : '0') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
