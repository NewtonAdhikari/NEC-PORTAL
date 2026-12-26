<div class="card">
    <div class="card-title"><h3>My Examination Results</h3><a class="btn btn-outline btn-sm" href="<?= e(url('/student/performance')) ?>">Performance Charts</a></div>
    <div class="table-wrap">
        <table class="data-table" id="myResults" data-enhance>
            <thead><tr><th>Examination</th><th data-sort="1">Score</th><th data-sort="2">%</th><th data-sort="3">Correct</th><th data-sort="4">Incorrect</th><th data-sort="5">Unattempted</th><th data-sort="6">Result</th><th>Review</th></tr></thead>
            <tbody>
            <?php if (!$results): ?><tr><td colspan="8" class="table-empty">No attempts yet.</td></tr><?php endif; ?>
            <?php foreach ($results as $r): ?>
            <tr>
                <td><?= e(mb_substr($r['exam_title'], 0, 36)) ?></td>
                <td><?= e($r['final_marks'] . '/' . $r['max_marks']) ?></td>
                <td><?= e($r['percentage'] + 0) ?>%</td>
                <td><?= (int) $r['correct_answers'] ?></td>
                <td><?= (int) $r['incorrect_answers'] ?></td>
                <td><?= (int) $r['unattempted'] ?></td>
                <td><?= $r['passed'] ? '<span class="badge badge-success">Passed</span>' : '<span class="badge badge-danger">Failed</span>' ?></td>
                <td>
                    <a class="btn btn-outline btn-sm" href="<?= e(url('/student/results/' . (int) $r['attempt_id'])) ?>">Detail</a>
                    <?php if ((int) $r['answer_review_enabled'] ?? 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/student/attempt/' . (int) $r['attempt_id'] . '/review')) ?>">Review</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= paginate_links($total, $page, $perPage) ?>
