<?php
/** Syllabus management: chapters, units, topics, subtopics in one tree view. */
$editType = $_GET['edit_type'] ?? null;
$editId = (int) ($_GET['edit_id'] ?? 0);
?>
<?php if ($errors ?? []): ?><div class="alert alert-error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

<div class="flex-between mb-2">
    <p class="text-secondary">Chapter &rarr; Unit &rarr; Topic &rarr; Subtopic. Publish levels to make them visible to students.</p>
    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/syllabus?new=chapter')) ?>" onclick="document.getElementById('panel-chapter').scrollIntoView({behavior:'smooth'});return false;">+ Add Chapter</a>
</div>

<?php if (!$chapters): ?>
<div class="card table-empty">
    <h3>No chapters yet</h3>
    <p class="text-secondary">Enter the official NEC Computer Engineering syllabus chapters from the official NEC syllabus document.
    Use the form below to create the first chapter, then add units, topics and subtopics.</p>
</div>
<?php endif; ?>

<?php foreach ($chapters as $c): ?>
<div class="syllabus-item">
    <div class="row-head">
        <strong style="font-size:15px;"><?= e($c['code'] ? $c['code'] . ' - ' : '') . e($c['title']) ?></strong>
        <?= status_badge($c['status']) ?>
        <span class="chip"><?= (int) ($qCounts[$c['id']] ?? 0) ?> questions</span>
        <span class="chip"><?= (int) ($nCounts[$c['id']] ?? 0) ?> notes</span>
        <span class="spacer" style="flex:1;"></span>
        <form class="inline-form" method="post" action="<?= e(url('/admin/syllabus/chapter/' . (int) $c['id'] . '/reorder')) ?>"><?= csrf_field() ?>
            <button class="btn btn-outline btn-sm" name="direction" value="up" type="submit">&uarr;</button>
            <button class="btn btn-outline btn-sm" name="direction" value="down" type="submit">&darr;</button>
        </form>
        <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/syllabus?edit_type=chapter&edit_id=' . (int) $c['id'])) ?>">Edit</a>
        <form class="inline-form" method="post" action="<?= e(url('/admin/syllabus/chapter/' . (int) $c['id'] . '/toggle')) ?>"><?= csrf_field() ?>
            <button class="btn btn-secondary btn-sm" type="submit"><?= $c['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
        </form>
        <form class="inline-form" method="post" action="<?= e(url('/admin/syllabus/chapter/' . (int) $c['id'] . '/delete')) ?>" data-confirm="Delete or archive this chapter?"><?= csrf_field() ?>
            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
        </form>
    </div>
    <div class="children">
        <?php $chapterUnits = array_filter($units, fn($u) => (int) $u['chapter_id'] === (int) $c['id']); ?>
        <?php foreach ($chapterUnits as $u): ?>
            <div class="syllabus-item" style="background:var(--surface);">
                <div class="row-head">
                    <strong>Unit <?= e($u['unit_number'] ?: (string) $u['id']) ?>:</strong> <?= e($u['title']) ?>
                    <?= status_badge($u['status']) ?>
                    <span class="spacer" style="flex:1;"></span>
                    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/syllabus?edit_type=unit&edit_id=' . (int) $u['id'])) ?>">Edit</a>
                    <form class="inline-form" method="post" action="<?= e(url('/admin/syllabus/unit/' . (int) $u['id'] . '/toggle')) ?>"><?= csrf_field() ?>
                        <button class="btn btn-secondary btn-sm" type="submit"><?= $u['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                    </form>
                    <form class="inline-form" method="post" action="<?= e(url('/admin/syllabus/unit/' . (int) $u['id'] . '/delete')) ?>" data-confirm="Delete or archive this unit?"><?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                    </form>
                </div>
                <div class="children">
                    <?php $unitTopics = array_filter($topics, fn($t) => (int) $t['unit_id'] === (int) $u['id']); ?>
                    <?php foreach ($unitTopics as $t): ?>
                        <div class="flex-between" style="padding:6px 0;border-bottom:1px dashed var(--border);">
                            <span><strong>Topic:</strong> <?= e($t['title']) ?> <?= status_badge($t['status']) ?></span>
                            <span class="flex" style="gap:6px;">
                                <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/syllabus?edit_type=topic&edit_id=' . (int) $t['id'])) ?>">Edit</a>
                                <form class="inline-form" method="post" action="<?= e(url('/admin/syllabus/topic/' . (int) $t['id'] . '/toggle')) ?>"><?= csrf_field() ?>
                                    <button class="btn btn-secondary btn-sm" type="submit"><?= $t['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                                </form>
                                <form class="inline-form" method="post" action="<?= e(url('/admin/syllabus/topic/' . (int) $t['id'] . '/delete')) ?>" data-confirm="Delete or archive this topic?"><?= csrf_field() ?>
                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </span>
                        </div>
                        <?php foreach (array_filter($subtopics, fn($s) => (int) $s['topic_id'] === (int) $t['id']) as $s): ?>
                            <div class="flex-between" style="padding:4px 0 4px 24px;">
                                <span class="text-secondary">&ndash; <?= e($s['title']) ?> <?= status_badge($s['status']) ?></span>
                                <span class="flex" style="gap:6px;">
                                    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/syllabus?edit_type=subtopic&edit_id=' . (int) $s['id'])) ?>">Edit</a>
                                    <form class="inline-form" method="post" action="<?= e(url('/admin/syllabus/subtopic/' . (int) $s['id'] . '/delete')) ?>" data-confirm="Delete this subtopic?"><?= csrf_field() ?>
                                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                    </form>
                                </span>
                            </div>
                        <?php endforeach; ?>
                        <form class="inline-form mt-1" method="post" action="<?= e(url('/admin/syllabus/subtopic/create')) ?>"><?= csrf_field() ?>
                            <input type="hidden" name="topic_id" value="<?= (int) $t['id'] ?>">
                            <input class="form-control" name="title" placeholder="Add subtopic to this topic" required>
                            <button class="btn btn-primary btn-sm" type="submit">+ Subtopic</button>
                        </form>
                    <?php endforeach; ?>
                    <form class="inline-form mt-2" method="post" action="<?= e(url('/admin/syllabus/topic/create')) ?>"><?= csrf_field() ?>
                        <input type="hidden" name="unit_id" value="<?= (int) $u['id'] ?>">
                        <input class="form-control" name="title" placeholder="Add topic to this unit" required>
                        <button class="btn btn-primary btn-sm" type="submit">+ Topic</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        <form class="inline-form mt-1" method="post" action="<?= e(url('/admin/syllabus/unit/create')) ?>"><?= csrf_field() ?>
            <input type="hidden" name="chapter_id" value="<?= (int) $c['id'] ?>">
            <input class="form-control" style="width:80px;" name="unit_number" placeholder="No.">
            <input class="form-control" name="title" placeholder="Add unit to this chapter" required>
            <button class="btn btn-primary btn-sm" type="submit">+ Unit</button>
        </form>
    </div>
</div>
<?php endforeach; ?>

<!-- Add / edit panel -->
<?php
$type = $editType ?? ($_GET['new'] ?? null);
if ($type === 'chapter' && !$editId): ?>
    <?php $showPanel = 'chapter'; ?>
<?php elseif ($type): ?>
    <?php $showPanel = $type; ?>
<?php else: ?>
    <?php $showPanel = null; ?>
<?php endif; ?>

<div class="card mt-3" id="panel-anchor">
    <h3><?= $editId ? 'Edit' : 'Add' ?> Syllabus Element</h3>
    <div class="flex mb-2">
        <?php foreach (['chapter' => 'Chapter', 'unit' => 'Unit', 'topic' => 'Topic'] as $t => $label): ?>
            <a class="btn <?= ($type ?? '') === $t ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= e(url('/admin/syllabus?new=' . $t . '#panel-anchor')) ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (($type ?? '') === 'chapter'): ?>
    <form method="post" action="<?= e(url($editId && $type === 'chapter' ? '/admin/syllabus/chapter/' . $editId . '/update' : '/admin/syllabus/chapter/create')) ?>">
        <?= csrf_field() ?>
        <?php if ($type === 'chapter' && $editId): $row = \App\Models\Chapter::find($editId); else: $row = null; endif; ?>
        <div class="grid-2">
            <div class="form-group"><label>Chapter Code</label><input class="form-control" name="code" value="<?= e($row['code'] ?? '') ?>" placeholder="e.g. CH1"></div>
            <div class="form-group"><label>Title <span class="req">*</span></label><input class="form-control" name="title" value="<?= e($row['title'] ?? '') ?>" required></div>
            <div class="form-group"><label>Description</label><input class="form-control" name="description" value="<?= e($row['description'] ?? '') ?>"></div>
            <div class="form-group"><label>Status</label>
                <select class="form-control" name="status">
                    <?php foreach (['draft', 'published'] as $st): ?>
                    <option value="<?= $st ?>" <?= ($row['status'] ?? 'draft') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Save Chapter</button>
    </form>
    <?php elseif (($type ?? '') === 'unit'): ?>
    <form method="post" action="<?= e(url($editId && $type === 'unit' ? '/admin/syllabus/unit/' . $editId . '/update' : '/admin/syllabus/unit/create')) ?>">
        <?= csrf_field() ?>
        <?php if ($type === 'unit' && $editId): $row = \App\Models\Unit::find($editId); else: $row = null; endif; ?>
        <div class="grid-2">
            <div class="form-group"><label>Parent Chapter <span class="req">*</span></label>
                <select class="form-control" name="chapter_id" required>
                    <option value="">-- Select chapter --</option>
                    <?php foreach ($chapters as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= ($row['chapter_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Unit Number</label><input class="form-control" name="unit_number" value="<?= e($row['unit_number'] ?? '') ?>"></div>
            <div class="form-group"><label>Title <span class="req">*</span></label><input class="form-control" name="title" value="<?= e($row['title'] ?? '') ?>" required></div>
            <div class="form-group"><label>Status</label>
                <select class="form-control" name="status">
                    <?php foreach (['draft', 'published'] as $st): ?>
                    <option value="<?= $st ?>" <?= ($row['status'] ?? 'draft') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Save Unit</button>
    </form>
    <?php elseif (($type ?? '') === 'topic'): ?>
    <form method="post" action="<?= e(url($editId && $type === 'topic' ? '/admin/syllabus/topic/' . $editId . '/update' : '/admin/syllabus/topic/create')) ?>">
        <?= csrf_field() ?>
        <?php if ($type === 'topic' && $editId): $row = \App\Models\SyllabusTopic::find($editId); else: $row = null; endif; ?>
        <div class="grid-2">
            <div class="form-group"><label>Parent Unit <span class="req">*</span></label>
                <select class="form-control" name="unit_id" required>
                    <option value="">-- Select unit --</option>
                    <?php foreach ($units as $u): ?>
                    <option value="<?= (int) $u['id'] ?>" <?= ($row['unit_id'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= e(($u['chapter_title'] ?? '') . ' - ' . ($u['title'] ?? '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label>Title <span class="req">*</span></label><input class="form-control" name="title" value="<?= e($row['title'] ?? '') ?>" required></div>
            <div class="form-group"><label>Status</label>
                <select class="form-control" name="status">
                    <?php foreach (['draft', 'published'] as $st): ?>
                    <option value="<?= $st ?>" <?= ($row['status'] ?? 'draft') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Save Topic</button>
    </form>
    <?php else: ?>
    <p class="text-secondary">Choose Chapter, Unit or Topic above - or add units/topics/subtopics directly inside the tree.</p>
    <?php endif; ?>
</div>
