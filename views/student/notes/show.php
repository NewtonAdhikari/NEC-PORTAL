<div class="grid-2">
    <div class="card deco-corner" style="grid-column:1/-1;">
        <div class="card-title">
            <h3><?= e($note['title']) ?></h3>
            <a class="btn btn-outline btn-sm" href="<?= e(url('/student/notes')) ?>">Back to Library</a>
        </div>
        <div class="flex mb-2">
            <?php if ($note['chapter_title']): ?><span class="chip"><?= e($note['chapter_title']) ?></span><?php endif; ?>
            <?php if ($note['unit_title']): ?><span class="chip"><?= e($note['unit_title']) ?></span><?php endif; ?>
            <span class="chip"><?= e(['external' => 'External Link', 'file' => 'Document', 'written' => 'Written Note'][$note['note_type']] ?? $note['note_type']) ?></span>
        </div>
        <p class="text-secondary"><?= e($note['description'] ?: '') ?></p>

        <?php if (trim((string) $note['written_content']) !== ''): ?>
            <div class="note-content"><?= $note['written_content'] /* sanitized on save */ ?></div>
        <?php endif; ?>
    </div>

    <?php if ($attachments): ?>
    <div class="card">
        <div class="card-title"><h3>Documents</h3></div>
        <table class="data-table" data-enhance id="noteAttachments">
            <thead><tr><th>File</th><th>Type</th><th>Size</th><th>Open</th><th>Download</th></tr></thead>
            <tbody>
            <?php foreach ($attachments as $a): $ext = strtolower(pathinfo($a['original_name'], PATHINFO_EXTENSION)); ?>
            <tr>
                <td><?= e($a['original_name']) ?></td>
                <td><?= strtoupper(e($ext)) ?></td>
                <td><?= e(human_size((int) $a['file_size'])) ?></td>
                <td><a class="btn btn-outline btn-sm" href="<?= e(url('/files/notes/' . (int) $a['id'])) ?>" target="_blank" rel="noopener">Open</a></td>
                <td><a class="btn btn-secondary btn-sm" href="<?= e(url('/files/notes/' . (int) $a['id'])) ?>" download="<?= e($a['original_name']) ?>">Download</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="form-hint mt-2">PDF files open in the browser reader; Word documents download (inline preview depends on your browser).</p>
    </div>
    <?php endif; ?>

    <?php if ($links): ?>
    <div class="card">
        <div class="card-title"><h3>External Resources</h3></div>
        <table class="data-table" data-enhance id="noteLinks">
            <thead><tr><th>Provider</th><th>Link</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($links as $l): ?>
            <tr>
                <td><?= e($l['provider'] ?: 'Link') ?></td>
                <td><?= e(mb_substr($l['url'], 0, 64)) ?>...</td>
                <td><a class="btn btn-primary btn-sm" href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer">Open</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
