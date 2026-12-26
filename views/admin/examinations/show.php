
<div class="card">
    <div class="card-title">
        <h3><?= e($exam['title']) ?></h3>

        <a
            class="btn btn-outline btn-sm"
            href="<?= e(url('/admin/examinations')) ?>"
        >
            Back
        </a>
    </div>

    <!-- Examination Settings -->
    <form
        method="post"
        action="<?= e(url('/admin/examinations/' . (int) $exam['id'] . '/update')) ?>"
    >
        <?= csrf_field() ?>

        <div class="grid-2">
            <div class="form-group">
                <label>Status</label>

                <select class="form-control" name="status">
                    <?php foreach (
                        [
                            'scheduled' => 'Scheduled',
                            'published' => 'Published',
                            'closed' => 'Closed'
                        ] as $k => $v
                    ): ?>
                        <option
                            value="<?= e($k) ?>"
                            <?= $exam['status'] === $k ? 'selected' : '' ?>
                        >
                            <?= e($v) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Available From</label>

                <input
                    class="form-control"
                    type="datetime-local"
                    name="available_from"
                    value="<?= e($exam['available_from'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label>Available Until</label>

                <input
                    class="form-control"
                    type="datetime-local"
                    name="available_until"
                    value="<?= e($exam['available_until'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label>Maximum Attempts (0 = unlimited)</label>

                <input
                    class="form-control"
                    type="number"
                    min="0"
                    name="max_attempts"
                    value="<?= (int) $exam['max_attempts'] ?>"
                >
            </div>
        </div>

        <label class="checkbox-row">
            <input
                type="checkbox"
                name="answer_review_enabled"
                <?= (int) $exam['answer_review_enabled'] ? 'checked' : '' ?>
            >
            Allow students to review answers after the attempt
        </label>

        <button class="btn btn-primary mt-2" type="submit">
            Save Changes
        </button>
    </form>
</div>

<!-- Examination Attempts -->
<div class="card mt-2">
    <div class="card-title">
        <h3>Attempts</h3>
        <span class="text-secondary">
            <?= count($attempts) ?> attempts
        </span>
    </div>

    <div class="table-wrap">
        <table class="data-table" data-enhance id="examAttempts">
            <thead>
                <tr>
                    <th>Attempt</th>
                    <th>Student</th>
                    <th data-sort="2">Status</th>
                    <th data-sort="3">Score</th>
                    <th>Started</th>
                    <th>Submitted</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$attempts): ?>
                    <tr>
                        <td colspan="6" class="table-empty">
                            No attempts for this examination yet.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($attempts as $a): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/admin/results/' . (int) $a['id'])) ?>">
                                #<?= (int) $a['id'] ?>
                            </a>
                        </td>

                        <td>
                            <?= e($a['full_name'] ?: $a['username']) ?>
                        </td>

                        <td><?= status_badge($a['status']) ?></td>

                        <td>
                            <?= $a['percentage'] !== null
                                ? e(round((float) $a['percentage'], 1) . '%')
                                : '-' ?>
                        </td>

                        <td><?= e($a['started_at']) ?></td>

                        <td><?= e($a['submitted_at'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Permanent Examination Deletion -->
<div
    class="card mt-2"
    style="border:1px solid #dc3545;"
>
    <div class="card-title">
        <h3 style="color:#dc3545;">
            Danger Zone — Permanent Deletion
        </h3>
    </div>

    <p>
        Permanently delete this examination and its associated records,
        including examination attempts, question snapshots, student answers,
        violations and results.
    </p>

    <p style="color:#dc3545; font-weight:600;">
        Warning: This operation cannot be undone.
    </p>

    <p>
        The original question bank and examination blueprint will remain
        available.
    </p>

    <form
        method="post"
        action="<?= e(url('/admin/examinations/' . (int) $exam['id'] . '/delete')) ?>"
        onsubmit="return confirmExamDeletion(this);"
    >
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="examDeleteConfirmation">
                Type <strong>DELETE</strong> to confirm
            </label>

            <input
                type="text"
                id="examDeleteConfirmation"
                name="confirmation"
                class="form-control"
                placeholder="Type DELETE"
                pattern="DELETE"
                maxlength="6"
                autocomplete="off"
                required
            >
        </div>

        <button type="submit" class="btn btn-danger">
            Permanently Delete Examination
        </button>
    </form>
</div>

<script>
function confirmExamDeletion(form) {
    if (form.elements.confirmation.value !== 'DELETE') {
        alert('Please type DELETE exactly.');
        return false;
    }

    return confirm(
        'FINAL WARNING!\n\n' +
        'You are about to permanently delete this examination ' +
        'and its associated attempts, answers, violations and results.\n\n' +
        'This action cannot be undone.\n\n' +
        'Are you sure you want to continue?'
    );
}
</script>
