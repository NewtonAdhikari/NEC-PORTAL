<p class="text-secondary mb-2">Expand a chapter to see its units, topics and related resources. All content comes from the official NEC syllabus entered by your administrators.</p>

<?php if (!$chapters): ?>
<div class="card table-empty">The syllabus is being prepared. Please check back soon.</div>
<?php endif; ?>

<?php foreach ($chapters as $c): ?>
<div class="syllabus-item">
    <div class="row-head">
        <strong style="font-size:15px;color:var(--primary-dark);"><?= e($c['code'] ? $c['code'] . ' - ' : '') . e($c['title']) ?></strong>
        <span class="spacer" style="flex:1;"></span>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/student/syllabus/' . (int) $c['id'])) ?>">Open Chapter</a>
    </div>
    <div class="children">
        <?php foreach ($unitsByChapter[(int) $c['id']] ?? [] as $u): ?>
        <div class="text-secondary" style="padding:3px 0;">&bull; Unit <?= e($u['unit_number'] ?: '') ?>: <?= e($u['title']) ?></div>
        <?php endforeach; ?>
        <?php if (empty($unitsByChapter[(int) $c['id']])): ?><div class="text-secondary">Units coming soon.</div><?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
