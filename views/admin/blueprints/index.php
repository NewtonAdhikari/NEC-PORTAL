
<div class="flex-between mb-2">
    <p class="text-secondary">
        Define examination rules: distributions, difficulty weights,
        randomization and versioning. Publishing validates real question
        availability first.
    </p>

    <a class="btn btn-primary"
       href="<?= e(url('/admin/blueprints/create')) ?>">
        + Create Blueprint
    </a>
</div>

<div class="table-wrap">
    <table class="data-table" id="blueprintsTable" data-enhance>
        <thead>
            <tr>
                <th data-sort="0">ID</th>
                <th>Name</th>
                <th data-sort="2">Type</th>
                <th data-sort="3">Questions</th>
                <th data-sort="4">Duration</th>
                <th>Versions</th>
                <th data-sort="6">Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if (!$blueprints): ?>
            <tr>
                <td colspan="8" class="table-empty">
                    No blueprints yet. Create the first examination blueprint.
                </td>
            </tr>
        <?php endif; ?>

        <?php foreach ($blueprints as $b): ?>
            <tr>
                <td><?= (int) $b['id'] ?></td>

                <td>
                    <a href="<?= e(url('/admin/blueprints/' . (int) $b['id'] . '/preview')) ?>">
                        <?= e($b['name']) ?>
                    </a>
                </td>

                <td>
                    <span class="chip">
                        <?= e(strtoupper($b['exam_type'])) ?>
                    </span>
                </td>

                <td><?= (int) $b['total_questions'] ?></td>

                <td><?= (int) $b['duration_minutes'] ?> min</td>

                <td><?= (int) $b['version_count'] ?></td>

                <td><?= status_badge($b['status']) ?></td>

                <td>
                    <div class="flex" style="gap:6px; flex-wrap:wrap;">

                        <!-- Availability -->
                        <a class="btn btn-outline btn-sm"
                           href="<?= e(url('/admin/blueprints/' . (int) $b['id'] . '/availability')) ?>">
                            Availability
                        </a>

                        <!-- Edit -->
                        <a class="btn btn-outline btn-sm"
                           href="<?= e(url('/admin/blueprints/' . (int) $b['id'] . '/edit')) ?>">
                            Edit
                        </a>

                        <!-- Publish -->
                        <?php if ($b['status'] !== 'published'): ?>
                            <form class="inline-form"
                                  method="post"
                                  action="<?= e(url('/admin/blueprints/' . (int) $b['id'] . '/publish')) ?>"
                                  data-confirm="Validate availability and publish this blueprint?">
                                <?= csrf_field() ?>

                                <button class="btn btn-primary btn-sm" type="submit">
                                    Publish
                                </button>
                            </form>
                        <?php endif; ?>

                        <!-- Archive -->
                        <?php if ($b['status'] === 'published'): ?>
                            <form class="inline-form"
                                  method="post"
                                  action="<?= e(url('/admin/blueprints/' . (int) $b['id'] . '/archive')) ?>"
                                  data-confirm="Archive blueprint and close its examinations? Existing attempts are preserved.">
                                <?= csrf_field() ?>

                                <button class="btn btn-danger btn-sm" type="submit">
                                    Archive
                                </button>
                            </form>
                        <?php endif; ?>

                        <!-- Duplicate -->
                        <form class="inline-form"
                              method="post"
                              action="<?= e(url('/admin/blueprints/' . (int) $b['id'] . '/duplicate')) ?>">
                            <?= csrf_field() ?>

                            <button class="btn btn-secondary btn-sm" type="submit">
                                Duplicate
                            </button>
                        </form>

                        <!-- Permanent Delete -->
                        <form class="inline-form blueprint-delete-form"
                              method="post"
                              action="<?= e(url('/admin/blueprints/' . (int) $b['id'] . '/delete')) ?>"
                              onsubmit="return confirmBlueprintDeletion(this);">

                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="confirmation"
                                value=""
                            >

                            <button
                                class="btn btn-danger btn-sm"
                                type="submit">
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

<!-- Blueprint Usage Overview -->
<div class="card mt-3">
    <div class="card-title">
        <h3>Blueprint Usage Overview</h3>
    </div>

    <div class="table-wrap">
        <table class="data-table" data-enhance id="bpUsage">
            <thead>
                <tr>
                    <th>Blueprint</th>
                    <th>Status</th>
                    <th>Version</th>
                    <th>Attempts</th>
                </tr>
            </thead>

            <tbody>
            <?php if (!$usage): ?>
                <tr>
                    <td colspan="4" class="table-empty">
                        No usage data yet.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($usage as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= status_badge($u['status']) ?></td>
                    <td><?= (int) $u['versions'] ?></td>
                    <td><?= (int) $u['attempts'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function confirmBlueprintDeletion(form) {
    const blueprintName = <?= json_encode(
        'this blueprint',
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
    ) ?>;

    const confirmation = prompt(
        'WARNING: Permanent blueprint deletion!\n\n' +
        'This action cannot be undone.\n' +
        'Type DELETE to continue:'
    );

    if (confirmation !== 'DELETE') {
        alert('Deletion cancelled. You must type DELETE exactly.');
        return false;
    }

    const finalConfirm = confirm(
        'Are you absolutely sure you want to permanently delete ' +
        blueprintName + '?\n\n' +
        'Blueprints linked to existing examinations cannot be deleted.'
    );

    if (!finalConfirm) {
        return false;
    }

    form.querySelector('[name="confirmation"]').value = 'DELETE';

    return true;
}
</script>
