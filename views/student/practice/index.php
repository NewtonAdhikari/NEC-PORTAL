<div class="card">
    <div class="card-title"><h3>Practice Questions</h3></div>
    <p class="text-secondary">Choose a chapter and run an instant-feedback practice session. Practice does not count as an examination attempt.</p>
    <?php if (!$chapters): ?>
    <div class="table-empty">No published chapters with questions yet.</div>
    <?php else: ?>
    <table class="data-table" data-enhance id="practiceChapters">
        <thead><tr><th>Chapter</th><th data-sort="1">Available Questions</th><th>Start Practice</th></tr></thead>
        <tbody>
        <?php foreach ($chapters as $c): ?>
        <tr>
            <td><?= e($c['code'] ? $c['code'] . ' - ' : '') . e($c['title']) ?></td>
            <td><?= (int) ($counts[$c['id']] ?? 0) ?></td>
            <td>
                <?php if ((int) ($counts[$c['id']] ?? 0) > 0): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('/student/practice/run?chapter_id=' . (int) $c['id'])) ?>">Practise (10 questions)</a>
                <?php else: ?>
                <span class="text-secondary">No published questions yet</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
