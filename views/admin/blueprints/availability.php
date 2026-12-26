<div class="card">
    <div class="card-title">
        <h3>Question Availability: <?= e($bp['name']) ?></h3>
        <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/blueprints')) ?>">Back</a>
    </div>

    <p>Required total: <strong><?= (int) $bp['total_questions'] ?></strong> questions.
    <?php if ($alloc): ?>
        Largest-remainder allocation:
        <?php foreach ($alloc as $d => $n): ?><span class="chip"><?= ucfirst($d) ?>: <?= (int) $n ?></span><?php endforeach; ?>
    <?php endif; ?></p>

    <?php if ($result['ok']): ?>
        <div class="alert alert-success">All distribution requirements can be satisfied by the current published question bank. Blueprint is ready to publish.</div>
    <?php else: ?>
        <div class="alert alert-error"><strong>Publication blocked:</strong> <?= (int) $result['missing'] ?> question(s) missing. Add or publish questions in the short categories below.</div>
    <?php endif; ?>

    <?php if ($result['rows']): ?>
    <div class="table-wrap">
        <table class="data-table" data-enhance id="availabilityTable">
            <thead><tr><th>Scope</th><th>Label</th><th>Difficulty</th><th>Required</th><th>Available</th><th>Short</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($result['rows'] as $r): ?>
            <tr>
                <td><span class="chip"><?= e(strtoupper($r['scope'])) ?></span></td>
                <td><?= e($r['chapter_label'] ? $r['chapter_label'] . ' / ' : '') . e($r['label']) ?></td>
                <td><?= $r['difficulty'] === 'any' ? 'Any' : ucfirst($r['difficulty']) ?></td>
                <td><?= (int) $r['required'] ?></td>
                <td><?= (int) $r['available'] ?></td>
                <td><?= (int) $r['short'] ?></td>
                <td><?= $r['status'] === 'ok' ? '<span class="badge badge-success">OK</span>' : '<span class="badge badge-danger">Insufficient</span>' ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div class="form-actions mt-2">
        <?php if ($result['ok']): ?>
        <form method="post" action="<?= e(url('/admin/blueprints/' . $blueprintId . '/publish')) ?>"><?= csrf_field() ?>
            <button class="btn btn-primary btn-lg" type="submit">Publish Blueprint</button>
        </form>
        <?php endif; ?>
        <a class="btn btn-secondary" href="<?= e(url('/admin/questions?status=published')) ?>">Open Question Bank Filter</a>
        <a class="btn btn-outline" href="<?= e(url('/admin/blueprints/' . $blueprintId . '/preview')) ?>">Preview</a>
    </div>
</div>
