<div class="card">
    <div class="card-title">
        <h3>Live Attempts</h3>
        <span class="text-secondary">Expired attempts are auto-finalized server-side on each page load.</span>
    </div>
    <div class="table-wrap">
        <table class="data-table" id="liveAttempts" data-enhance>
            <thead><tr><th>Attempt</th><th>Student</th><th>Examination</th><th data-sort="3">Remaining</th><th data-sort="4">Answered</th><th data-sort="5">Started</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (!$active): ?><tr><td colspan="7" class="table-empty">No examinations in progress right now.</td></tr><?php endif; ?>
            <?php foreach ($active as $a): ?>
            <tr>
                <td><a href="<?= e(url('/admin/results/' . (int) $a['id'])) ?>">#<?= (int) $a['id'] ?></a></td>
                <td><?= e($a['full_name'] ?: $a['username']) ?></td>
                <td><?= e(mb_substr($a['exam_title'], 0, 36)) ?></td>
                <td><?= (int) $a['seconds_remaining'] > 0 ? e(gmdate('H:i:s', (int) $a['seconds_remaining'])) : '<span class="badge badge-danger">Expired - pending finalize</span>' ?></td>
                <td><?= (int) $a['answered'] ?>/<?= (int) $a['total_questions'] ?? '?' ?></td>
                <td><?= e($a['started_at']) ?></td>
                <td>
                    <form class="inline-form" method="post" action="<?= e(url('/admin/monitoring/' . (int) $a['id'] . '/finalize')) ?>" data-confirm="Finalize this attempt now with the latest saved answers?"><?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">Finalize</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-2">
    <div class="card-title"><h3>Recorded Violations</h3><span class="text-secondary">Browser-based monitoring only; it cannot prevent OS shortcuts or second devices.</span></div>
    <div class="table-wrap">
        <table class="data-table" data-enhance id="violationsTable">
            <thead><tr><th>Time</th><th>Student</th><th>Examination</th><th>Attempt</th><th>Violation</th><th>Details</th></tr></thead>
            <tbody>
            <?php if (!$violations): ?><tr><td colspan="6" class="table-empty">No violations recorded.</td></tr><?php endif; ?>
            <?php foreach ($violations as $v): ?>
            <tr>
                <td><?= e($v['occurred_at']) ?></td>
                <td><?= e($v['username']) ?></td>
                <td><?= e(mb_substr($v['exam_title'], 0, 30)) ?></td>
                <td><a href="<?= e(url('/admin/results/' . (int) $v['attempt_id'])) ?>">#<?= (int) $v['attempt_id'] ?></a></td>
                <td><span class="badge badge-warning"><?= e(ucwords(str_replace('_', ' ', $v['violation_type']))) ?></span></td>
                <td><?= e($v['details'] ?: '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
