<div class="toolbar">
    <form method="get" action="<?= e(url('/admin/notes')) ?>">
        <input class="form-control" name="search" placeholder="Search title" value="<?= e($search) ?>">
        <select class="form-control" name="chapter_id">
            <option value="">All chapters</option>
            <?php foreach ($chapters as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $chapterId == $c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-control" name="note_type">
            <option value="">All types</option>
            <?php foreach (['external' => 'External Link', 'file' => 'File', 'written' => 'Written Note'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-control" name="status">
            <option value="">All statuses</option>
            <?php foreach (['published', 'draft', 'archived'] as $st): ?>
            <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
    </form>
    <a class="btn btn-primary" href="<?= e(url('/admin/notes/create')) ?>">+ Create Note</a>
</div>

<div class="table-wrap">
    <table class="data-table" id="notesTable" data-enhance>
        <thead><tr><th data-sort="0">ID</th><th data-sort="1">Title</th><th data-sort="2">Type</th><th>Chapter</th><th>Unit</th><th data-sort="5">Status</th><th data-sort="6">Updated</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (!$notes): ?><tr><td colspan="8" class="table-empty">No notes yet. Create the first resource.</td></tr><?php endif; ?>
        <?php foreach ($notes as $n): ?>
        <tr>
            <td><?= (int) $n['id'] ?></td>
            <td><a href="<?= e(url('/admin/notes/' . (int) $n['id'] . '/edit')) ?>"><?= e($n['title']) ?></a></td>
            <td><span class="chip"><?= e(['external' => 'Link', 'file' => 'File', 'written' => 'Written'][$n['note_type']] ?? $n['note_type']) ?></span></td>
            <td><?= e($n['chapter_title'] ?: '-') ?></td>
            <td><?= e($n['unit_title'] ?: '-') ?></td>
            <td><?= status_badge($n['status']) ?></td>
            <td><?= e($n['updated_at']) ?></td>
            <td>
                <div class="flex" style="gap:6px;">
                    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/notes/' . (int) $n['id'] . '/edit')) ?>">Edit</a>
                    <form class="inline-form" method="post" action="<?= e(url('/admin/notes/' . (int) $n['id'] . '/toggle')) ?>"><?= csrf_field() ?>
                        <button class="btn btn-secondary btn-sm" type="submit"><?= $n['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                    </form>
                    <form class="inline-form" method="post" action="<?= e(url('/admin/notes/' . (int) $n['id'] . '/delete')) ?>" data-confirm="Delete this note and its attachments?"><?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= paginate_links($total, $page, $perPage, 'search=' . urlencode($search) . '&chapter_id=' . $chapterId . '&status=' . urlencode($status)) ?>
