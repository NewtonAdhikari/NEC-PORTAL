<?php /** @var array|null $note @var array $errors @var array $attachments @var array $links */
$isEdit = !empty($note['id']);
$unitsByChapterJs = [];
foreach ($chapters as $c) {
    $chapterUnits = \App\Models\Unit::byChapter((int) $c['id']);
    $unitsByChapterJs[(int) $c['id']] = array_map(fn($u) => ['id' => (int) $u['id'], 'title' => $u['title']], $chapterUnits);
}
?>
<div class="card">
    <div class="card-title"><h3><?= $isEdit ? 'Edit Note' : 'Create Note' ?></h3>
        <?php if ($isEdit): ?><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/notes')) ?>">Back to list</a><?php endif; ?>
    </div>

    <form method="post" action="<?= e(url($isEdit ? '/admin/notes/' . (int) $note['id'] . '/edit' : '/admin/notes/create')) ?>">
        <?= csrf_field() ?>
        <?php if (isset($errors['unit_id'])): ?><div class="alert alert-error"><?= e($errors['unit_id']) ?></div><?php endif; ?>
        <?php if (isset($errors['topic_id'])): ?><div class="alert alert-error"><?= e($errors['topic_id']) ?></div><?php endif; ?>
        <?php if (isset($errors['chapter_id'])): ?><div class="alert alert-error"><?= e($errors['chapter_id']) ?></div><?php endif; ?>
        <div class="grid-2">
            <div class="form-group">
                <label>Title <span class="req">*</span></label>
                <input class="form-control" name="title" value="<?= e($note['title'] ?? old('title')) ?>" required>
            </div>
            <div class="form-group">
                <label>Note Type</label>
                <select class="form-control" name="note_type">
                    <?php foreach (['written' => 'Written Note', 'file' => 'Uploaded File(s)', 'external' => 'External Link(s)'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= ($note['note_type'] ?? 'written') === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
                <label>Description</label>
                <textarea class="form-control" name="description" rows="2"><?= e($note['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Chapter</label>
                <select class="form-control" name="chapter_id" data-cascade="unitSelect">
                    <option value="">-- None --</option>
                    <?php foreach ($chapters as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= ($note['chapter_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Unit</label>
                <select class="form-control" name="unit_id" id="unitSelect" data-placeholder="-- None --">
                    <option value="">-- None --</option>
                    <?php if (!empty($note['unit_id'])): ?>
                    <?php foreach (\App\Models\Unit::byChapter((int) $note['chapter_id']) as $u): ?>
                    <option value="<?= (int) $u['id'] ?>" <?= $note['unit_id'] == $u['id'] ? 'selected' : '' ?>><?= e($u['title']) ?></option>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </select>
                <script type="application/json" id="unitSelect_map"><?= json_encode($unitsByChapterJs) ?></script>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select class="form-control" name="status">
                    <?php foreach (['draft', 'published', 'archived'] as $st): ?>
                    <option value="<?= $st ?>" <?= ($note['status'] ?? 'draft') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Display Order</label>
                <input class="form-control" type="number" name="display_order" value="<?= (int) ($note['display_order'] ?? 0) ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Written Content (headings, lists, tables, links and images supported - sanitized on save)</label>
            <textarea class="form-control" name="written_content" id="writtenEditor" rows="12" style="font-family:monospace;font-size:13.5px;"><?= e($note['written_content'] ?? '') ?></textarea>
            <div class="form-hint">You may paste formatted HTML. Allowed tags: p, h1-h6, ul/ol/li, table, a, img, pre, code, strong, em, blockquote. Scripts and event handlers are stripped.</div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save Changes' : 'Create Note' ?></button>
        </div>
    </form>
</div>

<?php if ($isEdit): ?>
<div class="grid-2 mt-3">
    <div class="card">
        <div class="card-title"><h3>File Attachments (max <?= e(nec_setting('max_upload_mb', '10')) ?> MB each)</h3></div>
        <form method="post" action="<?= e(url('/admin/notes/' . (int) $note['id'] . '/upload')) ?>" enctype="multipart/form-data" class="flex mb-2">
            <?= csrf_field() ?>
            <input class="form-control" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
            <button class="btn btn-primary btn-sm" type="submit">Upload</button>
        </form>
        <?php if (!$attachments): ?><p class="text-secondary">No attachments.</p><?php endif; ?>
        <table class="data-table" data-enhance id="attachmentsTable">
            <thead><tr><th>File</th><th>Type</th><th>Size</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($attachments as $a): ?>
            <tr>
                <td><a href="<?= e(url('/files/notes/' . (int) $a['id'])) ?>" target="_blank" rel="noopener"><?= e($a['original_name']) ?></a></td>
                <td><?= e(strtoupper(pathinfo($a['original_name'], PATHINFO_EXTENSION))) ?></td>
                <td><?= e(human_size((int) $a['file_size'])) ?></td>
                <td>
                    <form class="inline-form" method="post" action="<?= e(url('/admin/notes/' . (int) $note['id'] . '/attachments/' . (int) $a['id'] . '/delete')) ?>" data-confirm="Delete this attachment?"><?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title"><h3>External Links (HTTPS only)</h3></div>
        <form method="post" action="<?= e(url('/admin/notes/' . (int) $note['id'] . '/links/create')) ?>" class="flex mb-2">
            <?= csrf_field() ?>
            <input class="form-control" type="url" name="url" placeholder="https://drive.google.com/..." required>
            <button class="btn btn-primary btn-sm" type="submit">Add Link</button>
        </form>
        <?php if (!$links): ?><p class="text-secondary">No external links.</p><?php endif; ?>
        <table class="data-table" data-enhance id="linksTable">
            <thead><tr><th>Provider</th><th>URL</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($links as $l): ?>
            <tr>
                <td><?= e($l['provider'] ?: 'Link') ?></td>
                <td><a href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(mb_substr($l['url'], 0, 60)) ?>...</a></td>
                <td>
                    <form class="inline-form" method="post" action="<?= e(url('/admin/notes/' . (int) $note['id'] . '/links/' . (int) $l['id'] . '/delete')) ?>" data-confirm="Remove this link?"><?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
