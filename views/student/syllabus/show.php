<div class="card mb-3 deco-corner">
    <h1 style="font-size:26px;"><?= e($chapter['code'] ? $chapter['code'] . ' - ' : '') . e($chapter['title']) ?></h1>
    <p class="text-secondary"><?= e($chapter['description'] ?: '') ?></p>
    <div class="flex mt-2">
        <span class="chip"><?= (int) $questionCount ?> practice questions</span>
        <span class="chip"><?= count($notes) ?> notes</span>
        <span class="chip"><?= count($exams) ?> examinations</span>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/student/practice/run?chapter_id=' . (int) $chapter['id'])) ?>">Practise This Chapter</a>
    </div>
</div>

<?php foreach ($units as $u): ?>
<div class="syllabus-item">
    <div class="row-head">
        <strong style="color:var(--primary);">Unit <?= e($u['unit_number'] ?: (string) $u['id']) ?>:</strong>
        <strong><?= e($u['title']) ?></strong>
        <span class="spacer" style="flex:1;"></span>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/student/notes?chapter_id=' . (int) $chapter['id'] . '&unit_id=' . (int) $u['id'])) ?>">Notes for Unit</a>
    </div>
    <div class="children">
        <?php foreach ($topicsByUnit[(int) $u['id']] ?? [] as $t): ?>
        <p style="margin:4px 0;"><strong>Topic:</strong> <?= e($t['title']) ?></p>
        <?php foreach ($t['subtopics'] as $s): ?>
        <div class="text-secondary" style="padding-left:20px;">&ndash; <?= e($s['title']) ?></div>
        <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if (empty($topicsByUnit[(int) $u['id']])): ?><div class="text-secondary">Topics coming soon.</div><?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
<?php if (!$units): ?><div class="card table-empty">Units for this chapter will be published soon.</div><?php endif; ?>

<?php if ($notes): ?>
<div class="card mt-3">
    <div class="card-title"><h3>Chapter Notes</h3></div>
    <?php foreach ($notes as $n): ?>
    <div class="flex-between" style="padding:8px 0;border-bottom:1px dashed var(--border);">
        <span><a href="<?= e(url('/student/notes/' . (int) $n['id'])) ?>"><?= e($n['title']) ?></a>
            <span class="chip"><?= e(['external' => 'External Link', 'file' => 'File', 'written' => 'Written'][$n['note_type']] ?? $n['note_type']) ?></span></span>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($exams): ?>
<div class="card mt-2">
    <div class="card-title"><h3>Examinations Covering This Chapter</h3></div>
    <div class="table-wrap">
        <table class="data-table" data-enhance id="chapterExams">
            <thead><tr><th>Examination</th><th>Type</th><th>Questions</th><th>Duration</th></tr></thead>
            <tbody>
            <?php foreach ($exams as $ex): ?>
            <tr>
                <td><?= e($ex['title']) ?></td>
                <td><span class="chip"><?= strtoupper(e($ex['exam_type'])) ?></span></td>
                <td><?= (int) $ex['total_questions'] ?></td>
                <td><?= (int) $ex['duration_minutes'] ?> min</td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="form-hint mt-1">Find these under <a href="<?= e(url('/student/exams')) ?>">Available Examinations</a>.</p>
</div>
<?php endif; ?>
