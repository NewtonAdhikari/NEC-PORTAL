
<div class="toolbar">
    <form method="get" action="<?= e(url('/admin/questions')) ?>">
        <input
            class="form-control"
            name="search"
            placeholder="Search question text"
            value="<?= e($filters['search']) ?>"
        >

        <select class="form-control" name="chapter_id">
            <option value="">All chapters</option>
            <?php foreach ($chapters as $c): ?>
                <option
                    value="<?= (int) $c['id'] ?>"
                    <?= $filters['chapter_id'] == $c['id'] ? 'selected' : '' ?>
                >
                    <?= e($c['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select class="form-control" name="difficulty">
            <option value="">All difficulty</option>
            <?php foreach (['easy', 'medium', 'hard'] as $d): ?>
                <option
                    value="<?= $d ?>"
                    <?= $filters['difficulty'] === $d ? 'selected' : '' ?>
                >
                    <?= ucfirst($d) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select class="form-control" name="status">
            <option value="">All statuses</option>
            <?php foreach (['published', 'draft', 'archived'] as $st): ?>
                <option
                    value="<?= $st ?>"
                    <?= $filters['status'] === $st ? 'selected' : '' ?>
                >
                    <?= ucfirst($st) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button class="btn btn-primary btn-sm" type="submit">
            Filter
        </button>
    </form>

    <div class="flex">
        <a class="btn btn-secondary"
           href="<?= e(url('/admin/questions/import')) ?>">
            Import CSV/XLSX
        </a>

        <a class="btn btn-primary"
           href="<?= e(url('/admin/questions/create')) ?>">
            + Add Question
        </a>
    </div>
</div>

<p class="text-secondary">
    <?= (int) $total ?> question<?= $total == 1 ? '' : 's' ?> found.
</p>

<div class="table-wrap">
    <table class="data-table" id="questionsTable" data-enhance>
        <thead>
            <tr>
                <th data-sort="0">ID</th>
                <th>Question</th>
                <th>Chapter</th>
                <th>Unit</th>
                <th data-sort="4">Difficulty</th>
                <th data-sort="5">Marks</th>
                <th data-sort="6">Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if (!$questions): ?>
            <tr>
                <td colspan="8" class="table-empty">
                    No questions match the filters.
                </td>
            </tr>
        <?php endif; ?>

        <?php foreach ($questions as $q): ?>
            <tr>
                <td><?= (int) $q['id'] ?></td>

                <td style="max-width:340px;">
                    <a href="<?= e(url('/admin/questions/' . (int) $q['id'] . '/edit')) ?>">
                        <?= e(mb_substr($q['question_text'], 0, 90)) ?>
                        <?= mb_strlen($q['question_text']) > 90 ? '...' : '' ?>
                    </a>
                </td>

                <td>
                    <?= e(mb_substr($q['chapter_title'] ?? '-', 0, 18)) ?>
                </td>

                <td>
                    <?= e(mb_substr($q['unit_title'] ?? '-', 0, 18)) ?>
                </td>

                <td>
                    <?= difficulty_badge($q['difficulty']) ?>
                </td>

                <td>
                    <?= e($q['marks'] + 0) ?>
                    <?= (float) $q['negative_marks'] > 0
                        ? ' <span class="text-secondary">(-' . e($q['negative_marks'] + 0) . ')</span>'
                        : '' ?>
                </td>

                <td>
                    <?= status_badge($q['status']) ?>
                </td>

                <td>
                    <div class="flex" style="gap:6px; flex-wrap:wrap;">

                        <!-- Edit -->
                        <a
                            class="btn btn-outline btn-sm"
                            href="<?= e(url('/admin/questions/' . (int) $q['id'] . '/edit')) ?>"
                        >
                            Edit
                        </a>

                        <!-- Publish / Unpublish -->
                        <form
                            class="inline-form"
                            method="post"
                            action="<?= e(url('/admin/questions/' . (int) $q['id'] . '/toggle')) ?>"
                        >
                            <?= csrf_field() ?>

                            <button
                                class="btn btn-secondary btn-sm"
                                type="submit"
                            >
                                <?= $q['status'] === 'published'
                                    ? 'Unpublish'
                                    : 'Publish' ?>
                            </button>
                        </form>

                        <!-- Archive -->
                        <form
                            class="inline-form"
                            method="post"
                            action="<?= e(url('/admin/questions/' . (int) $q['id'] . '/archive')) ?>"
                            data-confirm="Archive this question?"
                        >
                            <?= csrf_field() ?>

                            <button
                                class="btn btn-danger btn-sm"
                                type="submit"
                            >
                                Archive
                            </button>
                        </form>

                        <!-- Permanent Delete -->
                        <form
                            class="inline-form"
                            method="post"
                            action="<?= e(url('/admin/questions/' . (int) $q['id'] . '/delete')) ?>"
                            onsubmit="return confirm('WARNING: Permanently delete this question? This action cannot be undone.');"
                        >
                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="confirmation"
                                value="DELETE"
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

<?= paginate_links($total, $page, $perPage, $query) ?>
