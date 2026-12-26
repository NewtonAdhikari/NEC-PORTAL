
<div class="table-wrap">
    <table class="data-table" id="examsTable" data-enhance>
        <thead>
            <tr>
                <th data-sort="0">ID</th>
                <th>Title</th>
                <th>Blueprint</th>
                <th data-sort="3">Type</th>
                <th data-sort="4">Questions</th>
                <th data-sort="5">Duration</th>
                <th data-sort="6">Window</th>
                <th data-sort="7">Status</th>
                <th data-sort="8">Attempts</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if (!$exams): ?>
            <tr>
                <td colspan="10" class="table-empty">
                    No examinations yet. Publish a blueprint to create one.
                </td>
            </tr>
        <?php endif; ?>

        <?php foreach ($exams as $e): ?>
            <tr>
                <td><?= (int) $e['id'] ?></td>

                <td>
                    <a href="<?= e(url('/admin/examinations/' . (int) $e['id'])) ?>">
                        <?= e($e['title']) ?>
                    </a>
                </td>

                <td>
                    <?= e($e['blueprint_name']) ?>
                    (v<?= (int) $e['version_number'] ?>)
                </td>

                <td>
                    <span class="chip">
                        <?= strtoupper(e($e['exam_type'])) ?>
                    </span>
                </td>

                <td><?= (int) $e['total_questions'] ?></td>

                <td><?= (int) $e['duration_minutes'] ?> min</td>

                <td class="text-secondary">
                    <?= e($e['available_from'] ?: 'open') ?>
                    &rarr;
                    <?= e($e['available_until'] ?: 'open') ?>
                </td>

                <td><?= status_badge($e['status']) ?></td>

                <td><?= (int) $e['attempt_count'] ?></td>

                <td>
                    <div class="flex" style="gap:6px; flex-wrap:wrap;">

                        <!-- Manage Examination -->
                        <a
                            class="btn btn-outline btn-sm"
                            href="<?= e(url('/admin/examinations/' . (int) $e['id'])) ?>"
                        >
                            Manage
                        </a>

                        <!-- Close Examination -->
                        <?php if ($e['status'] !== 'closed'): ?>
                            <form
                                class="inline-form"
                                method="post"
                                action="<?= e(url('/admin/examinations/' . (int) $e['id'] . '/close')) ?>"
                                data-confirm="Close this examination? In-progress attempts will be finalized."
                            >
                                <?= csrf_field() ?>

                                <button class="btn btn-danger btn-sm" type="submit">
                                    Close
                                </button>
                            </form>
                        <?php endif; ?>

                        <!-- Permanently Delete Examination -->
                        <form
                            class="inline-form"
                            method="post"
                            action="<?= e(url('/admin/examinations/' . (int) $e['id'] . '/delete')) ?>"
                            onsubmit="return confirmExamDeletion(this);"
                        >
                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="confirmation"
                                value=""
                            >

                            <button
                                class="btn btn-danger btn-sm"
                                type="submit"
                            >
                                Delete
                            </button>
                        </form>

                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function confirmExamDeletion(form) {

    const typed = prompt(
        'WARNING: You are about to permanently delete this examination.\n\n' +
        'All associated examination attempts, answers, results and violations ' +
        'will also be deleted.\n\n' +
        'Type DELETE to continue:'
    );

    if (typed !== 'DELETE') {
        alert('Examination deletion cancelled.');
        return false;
    }

    const confirmed = confirm(
        'FINAL CONFIRMATION\n\n' +
        'Permanently delete this examination and its associated history?'
    );

    if (!confirmed) {
        return false;
    }

    form.elements.confirmation.value = 'DELETE';

    return true;
}
</script>
