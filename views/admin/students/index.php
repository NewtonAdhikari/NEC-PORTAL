
<div class="toolbar">
    <form method="get" action="<?= e(url('/admin/students')) ?>">
        <input
            class="form-control"
            type="text"
            name="search"
            placeholder="Search name, username, email"
            value="<?= e($search) ?>"
        >

        <select class="form-control" name="status">
            <option value="">All statuses</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>

        <button class="btn btn-primary btn-sm" type="submit">Filter</button>

        <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/students')) ?>">
            Reset
        </a>
    </form>

    <a class="btn btn-primary" href="<?= e(url('/admin/students/create')) ?>">
        + Create Student
    </a>
</div>

<div class="table-wrap">
    <table class="data-table" id="studentsTable" data-enhance>
        <thead>
            <tr>
                <th data-sort="0">ID</th>
                <th data-sort="1">Full Name</th>
                <th data-sort="2">Username</th>
                <th data-sort="3">Email</th>
                <th data-sort="4">Phone</th>
                <th data-sort="5">Status</th>
                <th data-sort="6">Attempts</th>
                <th data-sort="7">Last Login</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if (!$students): ?>
            <tr>
                <td colspan="9" class="table-empty">
                    No students found. Create the first student account.
                </td>
            </tr>
        <?php endif; ?>

        <?php foreach ($students as $s): ?>
            <tr>
                <td><?= (int) $s['id'] ?></td>

                <td>
                    <a href="<?= e(url('/admin/students/' . (int) $s['id'])) ?>">
                        <?= e($s['full_name'] ?: '(no name)') ?>
                    </a>
                </td>

                <td><?= e($s['username']) ?></td>
                <td><?= e($s['email']) ?></td>
                <td><?= e($s['phone'] ?: '-') ?></td>
                <td><?= status_badge($s['status']) ?></td>
                <td><?= (int) $s['attempts'] ?></td>
                <td><?= e($s['last_login_at'] ?: 'Never') ?></td>

                <td>
                    <div class="flex" style="gap:6px; flex-wrap:wrap;">

                        <!-- Edit Student -->
                        <a
                            class="btn btn-outline btn-sm"
                            href="<?= e(url('/admin/students/' . (int) $s['id'] . '/edit')) ?>"
                        >
                            Edit
                        </a>

                        <!-- Activate / Deactivate -->
                        <form
                            class="inline-form"
                            method="post"
                            action="<?= e(url('/admin/students/' . (int) $s['id'] . '/toggle')) ?>"
                            data-confirm="Change status for <?= e($s['username']) ?>?"
                        >
                            <?= csrf_field() ?>

                            <button class="btn btn-secondary btn-sm" type="submit">
                                <?= $s['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                            </button>
                        </form>

                        <!-- Permanently Delete Student -->
                        <form
                            class="inline-form student-delete-form"
                            method="post"
                            action="<?= e(url('/admin/students/' . (int) $s['id'] . '/delete')) ?>"
                            onsubmit="return confirmStudentDeletion(this);"
                        >
                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="confirmation"
                                value=""
                            >

                            <button
                                class="btn btn-danger btn-sm"
                                type="button"
                                onclick="requestStudentDeletion(this)"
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

<?= paginate_links(
    $total,
    $page,
    $perPage,
    'search=' . urlencode($search) . '&status=' . urlencode($status)
) ?>

<script>
function requestStudentDeletion(button) {
    const form = button.closest('form');

    const username = <?= json_encode(
        'this student account',
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    const firstConfirm = confirm(
        'WARNING: You are about to permanently delete this student.\n\n' +
        'This will remove the account and associated examination history, ' +
        'answers, results and personal records.\n\n' +
        'This action cannot be undone.\n\nContinue?'
    );

    if (!firstConfirm) {
        return;
    }

    const typed = prompt(
        'Type DELETE exactly to permanently remove this student:'
    );

    if (typed !== 'DELETE') {
        alert('Deletion cancelled. You must type DELETE exactly.');
        return;
    }

    form.elements.confirmation.value = 'DELETE';

    if (confirm('Final confirmation: Permanently delete this student?')) {
        form.submit();
    } else {
        form.elements.confirmation.value = '';
    }
}

function confirmStudentDeletion(form) {
    return form.elements.confirmation.value === 'DELETE';
}
</script>
