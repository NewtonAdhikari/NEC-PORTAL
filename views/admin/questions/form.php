<?php /** @var array|null $question @var array $errors */
$isEdit = !empty($question['id']);
$options = [];
foreach (['a', 'b', 'c', 'd'] as $k) {
    $options[$k] = $question['options'][$k]['option_text'] ?? old('option_' . $k);
    if ($isEdit && !empty($question['options'])) {
        foreach ($question['options'] as $o) {
            if ($o['option_key'] === $k) { $options[$k] = $o['option_text']; }
        }
    }
}
$correct = $isEdit ? '' : old('correct_answer');
if ($isEdit && !empty($question['options'])) {
    foreach ($question['options'] as $o) if ((int) $o['is_correct'] === 1) $correct = $o['option_key'];
}
?>
<div class="card" style="max-width:900px;">
    <div class="card-title"><h3><?= $isEdit ? 'Edit Question #' . (int) $question['id'] : 'Create Question' ?></h3>
        <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/questions')) ?>">Back to bank</a></div>

    <?php if ($errors): ?><div class="alert alert-error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

    <form method="post" action="<?= e(url($isEdit ? '/admin/questions/' . (int) $question['id'] . '/edit' : '/admin/questions/create')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
            <label>Question Text <span class="req">*</span></label>
            <textarea class="form-control" name="question_text" rows="3" required><?= e($question['question_text'] ?? old('question_text')) ?></textarea>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label>Chapter <span class="req">*</span></label>
                <select class="form-control" name="chapter_id" data-cascade="unitSelect" required>
                    <option value="">-- Select chapter --</option>
                    <?php foreach ($chapters as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $selectedChapter == $c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Unit</label>
                <select class="form-control" name="unit_id" id="unitSelect" data-placeholder="-- None --">
                    <option value="">-- None --</option>
                    <?php foreach ($units as $u): ?>
                    <option value="<?= (int) $u['id'] ?>" <?= $selectedUnit == $u['id'] ? 'selected' : '' ?>><?= e($u['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Topic</label>
                <select class="form-control" name="topic_id">
                    <option value="">-- None --</option>
                    <?php foreach ($topics as $t): ?>
                    <option value="<?= (int) $t['id'] ?>" <?= $selectedTopic == $t['id'] ? 'selected' : '' ?>><?= e($t['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Difficulty</label>
                <select class="form-control" name="difficulty">
                    <?php foreach (['easy', 'medium', 'hard'] as $d): ?>
                    <option value="<?= $d ?>" <?= ($question['difficulty'] ?? 'medium') === $d ? 'selected' : '' ?>><?= ucfirst($d) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Marks</label>
                <input class="form-control" type="number" step="0.25" min="0.25" name="marks" value="<?= e($question['marks'] ?? old('marks', '1')) ?>">
            </div>
            <div class="form-group">
                <label>Negative Marks</label>
                <input class="form-control" type="number" step="0.25" min="0" name="negative_marks" value="<?= e($question['negative_marks'] ?? old('negative_marks', '0')) ?>">
            </div>
        </div>

        <h3>Options (single correct answer)</h3>
        <?php foreach (['a', 'b', 'c', 'd'] as $k): ?>
        <div class="flex mb-2">
            <label class="inline-form" style="font-weight:700;"><?= strtoupper($k) ?></label>
            <input class="form-control" style="flex:1;" name="option_<?= $k ?>" value="<?= e($options[$k]) ?>" placeholder="Option text<?= $k === 'c' || $k === 'd' ? ' (optional)' : '' ?>">
            <label class="inline-form checkbox-row"><input type="radio" name="correct_answer" value="<?= $k ?>" <?= $correct === $k ? 'checked' : '' ?>> Correct</label>
        </div>
        <?php endforeach; ?>
        <?php if (isset($errors['options'])): ?><div class="field-error"><?= e($errors['options']) ?></div><?php endif; ?>
        <?php if (isset($errors['correct_answer'])): ?><div class="field-error"><?= e($errors['correct_answer']) ?></div><?php endif; ?>

        <div class="form-group mt-2">
            <label>Explanation (shown to students in permitted reviews)</label>
            <textarea class="form-control" name="explanation" rows="3"><?= e($question['explanation'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label>Status</label>
            <select class="form-control" name="status">
                <?php foreach (['draft', 'published', 'archived'] as $st): ?>
                <option value="<?= $st ?>" <?= ($question['status'] ?? 'draft') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Save Question</button>
        </div>
    </form>

    <?php if ($isEdit): ?>
    <hr style="border:none;border-top:1px solid var(--border);margin:24px 0;">
    <h3>Question Image (optional)</h3>
    <?php if (!empty($question['question_image_path'])): ?>
        <p><img src="<?= e(url('/files/questions/' . basename($question['question_image_path']))) ?>" alt="Question image" style="max-width:400px;border:1px solid var(--border);border-radius:6px;"></p>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/admin/questions/' . (int) $question['id'] . '/upload-image')) ?>" enctype="multipart/form-data" class="flex">
        <?= csrf_field() ?>
        <input class="form-control" type="file" name="image" accept=".jpg,.jpeg,.png" required>
        <button class="btn btn-secondary btn-sm" type="submit">Upload Image</button>
    </form>
    <?php endif; ?>
</div>
