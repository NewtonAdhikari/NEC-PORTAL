<div class="toolbar">
    <form method="get" action="<?= e(url('/student/notes')) ?>">
        <input class="form-control" name="search" placeholder="Search notes..." value="<?= e($search) ?>">
        <select class="form-control" name="chapter_id" data-cascade="unitFilter">
            <option value="">All chapters</option>
            <?php foreach ($chapters as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $chapterId == $c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-control" name="unit_id" id="unitFilter" data-placeholder="All units">
            <option value="">All units</option>
            <?php foreach ($units as $u): ?>
            <option value="<?= (int) $u['id'] ?>" <?= $unitId == $u['id'] ? 'selected' : '' ?>><?= e($u['title']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php $unitsMap = []; foreach ($chapters as $c) { $unitsMap[(int) $c['id']] = array_map(fn($u) => ['id' => (int) $u['id'], 'title' => $u['title']], \App\Models\Unit::byChapter((int) $c['id'], 'published')); } ?>
        <script type="application/json" id="unitFilter_map"><?= json_encode($unitsMap) ?></script>
        <select class="form-control" name="note_type">
            <option value="">All types</option>
            <option value="external" <?= $type === 'external' ? 'selected' : '' ?>>External Links</option>
            <option value="file" <?= $type === 'file' ? 'selected' : '' ?>>Documents</option>
            <option value="written" <?= $type === 'written' ? 'selected' : '' ?>>Written Notes</option>
        </select>
        <select class="form-control" name="sort">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
            <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title A-Z</option>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
    </form>
</div>

<?php if (!$notes): ?>
<div class="card table-empty">No published resources match your filters yet.</div>
<?php endif; ?>

<div class="grid-3">
<?php foreach ($notes as $n): ?>
    <div class="card feature-card">
        <div class="flex">
            <div class="resource-icon"><?= ['external' => '&#128279;', 'file' => '&#128196;', 'written' => '&#128221;'][$n['note_type']] ?? '&#128196;' ?></div>
            <div>
                <h4 style="margin:0;"><a href="<?= e(url('/student/notes/' . (int) $n['id'])) ?>"><?= e($n['title']) ?></a></h4>
                <span class="text-secondary"><?= e($n['chapter_title'] ?: 'General') ?><?= $n['unit_title'] ? ' / ' . e(mb_substr($n['unit_title'], 0, 24)) : '' ?></span>
            </div>
        </div>
        <p class="text-secondary mt-2"><?= e(mb_substr($n['description'] ?: '', 0, 110)) ?></p>
        <div class="flex-between mt-2">
            <span class="text-secondary" style="font-size:12px;"><?= e($n['updated_at']) ?></span>
            <a class="btn btn-primary btn-sm" href="<?= e(url('/student/notes/' . (int) $n['id'])) ?>">Open</a>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?= paginate_links($total, $page, $perPage, 'search=' . urlencode($search) . '&chapter_id=' . $chapterId . '&note_type=' . urlencode($type)) ?>
