<div class="card mb-2">
    <div class="card-title">
        <h3>Answer Review: <?= e($attempt['title']) ?></h3>
        <a class="btn btn-outline btn-sm" href="<?= e(url('/student/results/' . (int) $attempt['id'])) ?>">Back to Result</a>
    </div>
    <?php if ($result): ?>
    <div class="flex">
        <span class="chip">Score: <?= e($result['final_marks'] . '/' . $result['max_marks']) ?> (<?= e($result['percentage'] + 0) ?>%)</span>
        <span class="chip">Correct: <?= (int) $result['correct_answers'] ?></span>
        <span class="chip">Incorrect: <?= (int) $result['incorrect_answers'] ?></span>
        <span class="chip">Unattempted: <?= (int) $result['unattempted'] ?></span>
    </div>
    <?php endif; ?>
</div>

<?php foreach ($questions as $i => $q): $opts = $q['options']; $given = $q['answer_key'] ?? null; ?>
<div class="card mb-2" style="max-width:900px;">
    <p><strong>Q<?= $i + 1 ?>.</strong> <?= e($q['question_text']) ?></p>
    <?php foreach ($opts as $o): ?>
        <?php
        $cls = '';
        if ($o['key'] === $q['correct_answer_key']) $cls = 'border-color:#25824B;background:#e9f5ee;';
        elseif ($o['key'] === $given) $cls = 'border-color:#C43B3B;background:#fbeaea;';
        ?>
        <div class="option-row" style="<?= $cls ?>">
            <span><span class="option-key"><?= e($o['key']) ?>)</span> <?= e($o['text']) ?></span>
        </div>
    <?php endforeach; ?>
    <div class="flex mt-2">
        <?php if ($given === null || $given === ''): ?>
            <span class="badge badge-secondary">Unattempted</span>
        <?php elseif ($given === $q['correct_answer_key']): ?>
            <span class="badge badge-success">Correct (+<?= e($q['marks'] + 0) ?>)</span>
        <?php else: ?>
            <span class="badge badge-danger">Incorrect (<?= $q['negative_marks'] + 0 > 0 ? '-' . e($q['negative_marks'] + 0) : 'no negative' ?>) - correct: <?= strtoupper(e($q['correct_answer_key'])) ?></span>
        <?php endif; ?>
        <?= difficulty_badge($q['difficulty']) ?>
    </div>
    <?php $exp = $explanations[(int) ($q['question_id'] ?? 0)] ?? null; ?>
    <?php if ($exp): ?>
    <div class="note-content mt-2" style="background:#fdf6e8;padding:12px;border-radius:6px;border:1px solid var(--gold-light);">
        <strong>Explanation:</strong> <?= e($exp) ?>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
