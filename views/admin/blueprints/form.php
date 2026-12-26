<?php
/** Blueprint configuration form: full distributions for all chapters/units + difficulty. */
$isEdit = !empty($bp['id']);
$totalQ = (int) ($bp['total_questions'] ?? 0);
$chapterSum = array_sum($chapterAlloc);
$unitSum = array_sum($unitAlloc);
$unitsByChapterJs = [];
foreach ($chapters as $c) {
    $unitsByChapterJs[(int) $c['id']] = array_map(fn($u) => ['id' => (int) $u['id'], 'title' => $u['title']], $unitsByChapter[(int) $c['id']] ?? []);
}
?>
<div class="card">
    <div class="card-title">
        <h3><?= $isEdit ? 'Edit Blueprint: ' . e($bp['name']) : 'Create Examination Blueprint' ?></h3>
        <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/blueprints')) ?>">Back</a>
    </div>

    <?php if ($errors): ?><div class="alert alert-error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

    <form method="post" action="<?= e(url($isEdit ? '/admin/blueprints/' . (int) $bp['id'] . '/edit' : '/admin/blueprints/create')) ?>">
        <?= csrf_field() ?>
        <h3>1. Basic Configuration</h3>
        <div class="grid-2">
            <div class="form-group">
                <label>Blueprint Name <span class="req">*</span></label>
                <input class="form-control" name="name" value="<?= e($bp['name'] ?? old('name')) ?>" required>
            </div>
            <div class="form-group">
                <label>Examination Type</label>
                <select class="form-control" name="exam_type">
                    <?php foreach (['unit' => 'Unit-wise', 'chapter' => 'Chapter-wise', 'mock' => 'Full-length Mock', 'custom' => 'Custom Practice'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= ($bp['exam_type'] ?? 'mock') === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Total Questions <span class="req">*</span></label>
                <input class="form-control" type="number" name="total_questions" id="totalQuestions" min="1" value="<?= $totalQ ?: old('total_questions', '') ?>" required>
            </div>
            <div class="form-group">
                <label>Duration (minutes) <span class="req">*</span></label>
                <input class="form-control" type="number" name="duration_minutes" min="1" value="<?= (int) ($bp['duration_minutes'] ?? 60) ?>" required>
            </div>
            <div class="form-group">
                <label>Total Marks</label>
                <input class="form-control" type="number" step="0.5" name="total_marks" value="<?= e($bp['total_marks'] ?? '0') ?>">
                <div class="form-hint">0 = computed from per-question marks during generation.</div>
            </div>
            <div class="form-group"><label>Passing Marks</label><input class="form-control" type="number" step="0.5" min="0" name="passing_marks" value="<?= e($bp['passing_marks'] ?? '0') ?>"></div>
            <div class="form-group"><label>Passing Percentage</label><input class="form-control" type="number" step="0.5" min="0" max="100" name="passing_percentage" value="<?= e($bp['passing_percentage'] ?? '0') ?>"></div>
            <div class="form-group"><label>Positive Marks per Question</label><input class="form-control" type="number" step="0.25" min="0.25" name="positive_marks" value="<?= e($bp['positive_marks'] ?? '1') ?>"></div>
            <div class="form-group"><label>Negative Marks per Wrong Answer</label><input class="form-control" type="number" step="0.25" min="0" name="negative_marks" value="<?= e($bp['negative_marks'] ?? '0') ?>"></div>
            <div class="form-group"><label>Available From (optional)</label><input class="form-control" type="datetime-local" name="available_from" value="<?= e($bp['available_from'] ?? '') ?>"></div>
            <div class="form-group"><label>Available Until (optional)</label><input class="form-control" type="datetime-local" name="available_until" value="<?= e($bp['available_until'] ?? '') ?>"></div>
            <div class="form-group"><label>Maximum Attempts (0 = unlimited)</label><input class="form-control" type="number" min="0" name="max_attempts" value="<?= (int) ($bp['max_attempts'] ?? 0) ?>"></div>
            <div class="form-group"><label>Selection Fallback on Shortage</label>
                <select class="form-control" name="selection_fallback">
                    <?php foreach (['relax_difficulty' => 'Relax difficulty constraint (report it)', 'relax_unit' => 'Relax unit constraint to chapter (report it)', 'fail' => 'Fail generation strictly'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= ($bp['selection_fallback'] ?? 'relax_difficulty') === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid-2">
            <label class="checkbox-row"><input type="checkbox" name="randomize_questions" <?= (int) ($bp['randomize_questions'] ?? 1) ? 'checked' : '' ?>> Randomize question order</label>
            <label class="checkbox-row"><input type="checkbox" name="randomize_options" <?= (int) ($bp['randomize_options'] ?? 0) ? 'checked' : '' ?>> Randomize option order</label>
            <label class="checkbox-row"><input type="checkbox" name="exclude_previous_attempts" <?= (int) ($bp['exclude_previous_attempts'] ?? 0) ? 'checked' : '' ?>> Exclude questions from this student's previous attempts</label>
            <label class="checkbox-row"><input type="checkbox" name="avoid_recent_questions" <?= (int) ($bp['avoid_recent_questions'] ?? 1) ? 'checked' : '' ?>> Avoid recently used questions where possible</label>
            <label class="checkbox-row"><input type="checkbox" name="distinct_per_student" <?= (int) ($bp['distinct_per_student'] ?? 1) ? 'checked' : '' ?>> Generate a different question set per student</label>
            <label class="checkbox-row"><input type="checkbox" name="answer_review_enabled" <?= (int) ($bp['answer_review_enabled'] ?? 1) ? 'checked' : '' ?>> Allow answer review after the attempt</label>
        </div>

        <h3 class="mt-3">2. Chapter Distribution (allocation must total the blueprint questions)</h3>
        <p class="text-secondary">Sum: <strong id="chapterSum"><?= $chapterSum ?></strong> of <strong><?= $totalQ ?: '?' ?></strong> required.
        Unit distribution (below) overrides/finances chapter totals per chapter when both are used.</p>
        <table class="data-table" data-enhance id="chapterDist">
            <thead><tr><th>Chapter</th><th>Allocation</th><th>Available (published)</th></tr></thead>
            <tbody>
            <?php foreach ($chapters as $c): ?>
            <tr>
                <td><?= e($c['code'] ? $c['code'] . ' - ' : '') . e($c['title']) ?></td>
                <td><input class="form-control chapter-count" style="width:110px;" type="number" min="0" name="chapter_alloc[<?= (int) $c['id'] ?>]" value="<?= (int) ($chapterAlloc[(int) $c['id']] ?? 0) ?>"></td>
                <td>-</td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <h3 class="mt-3">3. Unit Distribution (optional - per chapter, must sum to the chapter allocation)</h3>
        <?php foreach ($chapters as $c): ?>
            <?php if (empty($unitsByChapter[(int) $c['id']])) continue; ?>
            <p class="text-secondary mt-2"><strong><?= e($c['title']) ?></strong></p>
            <div class="flex">
                <?php foreach ($unitsByChapter[(int) $c['id']] as $u): ?>
                <div class="inline-form">
                    <input type="hidden" name="unit_chapter[<?= (int) $u['id'] ?>]" value="<?= (int) $c['id'] ?>">
                    <label style="font-size:13px;"><?= e($u['unit_number'] ? 'U' . $u['unit_number'] . ': ' : '') . e(mb_substr($u['title'], 0, 30)) ?></label>
                    <input class="form-control" style="width:90px;" type="number" min="0" name="unit_alloc[<?= (int) $u['id'] ?>]" value="<?= (int) ($unitAlloc[(int) $u['id']] ?? 0) ?>">
                </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <h3 class="mt-3">4. Difficulty Distribution (percentages must total 100 when used)</h3>
        <div class="flex">
            <?php foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $k => $label): ?>
            <div class="inline-form">
                <label style="font-size:13px;"><?= $label ?> %</label>
                <input class="form-control diff-pct" style="width:90px;" type="number" min="0" max="100" step="0.5" name="diff_<?= $k ?>" value="<?= e($diffPct[$k] ?? ($k === 'easy' ? '' : '')) ?>">
            </div>
            <?php endforeach; ?>
            <span class="text-secondary" id="diffSum"></span>
        </div>
        <p class="form-hint">Leave all blank for no difficulty constraint. Example: 100 questions at 30/50/20 gives 30 Easy, 50 Medium, 20 Hard (largest-remainder allocation).</p>

        <div class="form-group mt-2">
            <label>Description</label>
            <textarea class="form-control" name="description" rows="2"><?= e($bp['description'] ?? '') ?></textarea>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save Blueprint (draft)</button>
            <a class="btn btn-outline" href="<?= e(url('/admin/blueprints')) ?>">Cancel</a>
        </div>
    </form>
</div>
<script>
document.addEventListener('input', function (e) {
    if (e.target.classList.contains('chapter-count') || e.target.id === 'totalQuestions') {
        var s = 0;
        document.querySelectorAll('.chapter-count').forEach(function (i) { s += parseInt(i.value || 0, 10); });
        var el = document.getElementById('chapterSum');
        if (el) el.textContent = s;
    }
    if (e.target.classList.contains('diff-pct')) {
        var d = 0, any = false;
        document.querySelectorAll('.diff-pct').forEach(function (i) { if (i.value !== '') { any = true; d += parseFloat(i.value || 0); } });
        var el2 = document.getElementById('diffSum');
        if (el2) el2.textContent = any ? 'Total: ' + d + '%' : '';
    }
});
</script>
