<div class="toolbar">
    <form method="get" action="<?= e(url('/admin/results')) ?>">
        <select class="form-control" name="exam_id">
            <option value="">All examinations</option>
            <?php foreach ($exams as $e): ?>
            <option value="<?= (int) $e['id'] ?>" <?= $examId == $e['id'] ? 'selected' : '' ?>><?= e(mb_substr($e['title'], 0, 44)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
        <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/analytics/export.csv')) ?>">Export CSV</a>
    </form>
</div>

<div class="table-wrap">
    <table class="data-table" id="resultsTable" data-enhance>
        <thead><tr><th>Attempt</th><th>Student</th><th>Examination</th><th data-sort="3">Score</th><th data-sort="4">%</th><th data-sort="5">Result</th><th data-sort="6">Status</th><th>View</th></tr></thead>
        <tbody>
        <?php if (!$results): ?><tr><td colspan="8" class="table-empty">No graded results yet.</td></tr><?php endif; ?>
        <?php foreach ($results as $r): ?>
        <tr>
            <td>#<?= (int) $r['attempt_id'] ?></td>
            <td><a href="<?= e(url('/admin/students/' . (int) $r['student_id'])) ?>"><?= e($r['full_name'] ?: $r['username']) ?></a></td>
            <td><?= e(mb_substr($r['exam_title'], 0, 32)) ?></td>
            <td><?= e($r['final_marks'] . ' / ' . $r['max_marks']) ?></td>
            <td><?= e($r['percentage'] + 0) ?>%</td>
            <td><?= $r['passed'] ? '<span class="badge badge-success">Passed</span>' : '<span class="badge badge-danger">Failed</span>' ?></td>
            <td><?= status_badge($r['attempt_status']) ?></td>
            <td><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/results/' . (int) $r['attempt_id'])) ?>">Detail</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= paginate_links($total, $page, $perPage, 'exam_id=' . $examId) ?>
