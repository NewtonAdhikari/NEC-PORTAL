<div class="toolbar">
    <form method="get" action="<?= e(url('/admin/analytics')) ?>">
        <input class="form-control" type="date" name="from" value="<?= e($from) ?>">
        <input class="form-control" type="date" name="to" value="<?= e($to) ?>">
        <select class="form-control" name="exam_id">
            <option value="">All examinations</option>
            <?php foreach ($exams as $e): ?>
            <option value="<?= (int) $e['id'] ?>" <?= $examId == $e['id'] ? 'selected' : '' ?>><?= e(mb_substr($e['title'], 0, 40)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">Apply</button>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/analytics/export.csv') . '?' . http_build_query(array_filter(['from' => $from, 'to' => $to, 'exam_id' => $examId]))) ?>">Export CSV</a>
    </form>
</div>

<?php if ($overall && (int) $overall['graded'] > 0): ?>
<div class="grid-4 mb-3">
    <div class="card stat-card"><div class="stat-value"><?= e((string) $overall['avg_pct']) ?>%</div><div class="stat-label">Average Marks %</div></div>
    <div class="card stat-card"><div class="stat-value"><?= e((string) $overall['pass_pct']) ?>%</div><div class="stat-label">Pass Percentage</div></div>
    <div class="card stat-card"><div class="stat-value"><?= e((string) $overall['highest']) ?>%</div><div class="stat-label">Highest Score</div></div>
    <div class="card stat-card"><div class="stat-value"><?= e((string) $overall['lowest']) ?>%</div><div class="stat-label">Lowest Score</div></div>
</div>
<?php else: ?>
<div class="alert alert-info">No graded attempts yet - analytics will populate as students complete examinations.</div>
<?php endif; ?>

<div class="grid-2">
    <div class="card">
        <div class="card-title"><h3>Chapter Performance (weakest first)</h3></div>
        <div class="chart-box"><canvas id="chartChapters"></canvas></div>
    </div>
    <div class="card">
        <div class="card-title"><h3>Question Bank Difficulty Distribution</h3></div>
        <div class="chart-box"><canvas id="chartDifficulty"></canvas></div>
    </div>
</div>

<div class="grid-2 mt-2">
    <div class="card">
        <div class="card-title"><h3>Participation by Examination</h3></div>
        <div class="table-wrap">
            <table class="data-table" data-enhance id="participationTable">
                <thead><tr><th>Examination</th><th data-sort="1">Attempts</th><th data-sort="2">Avg %</th><th data-sort="3">Pass %</th><th>Highest</th><th>Lowest</th></tr></thead>
                <tbody>
                <?php if (!$participation): ?><tr><td colspan="6" class="table-empty">No attempts yet.</td></tr><?php endif; ?>
                <?php foreach ($participation as $p): ?>
                <tr>
                    <td><?= e(mb_substr($p['title'], 0, 32)) ?></td>
                    <td><?= (int) $p['attempts'] ?></td>
                    <td><?= e($p['avg_pct'] ?? '-') ?></td>
                    <td><?= e($p['pass_pct'] ?? '-') ?></td>
                    <td><?= e($p['highest'] ?? '-') ?></td>
                    <td><?= e($p['lowest'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-title"><h3>Student Registrations (last 6 months)</h3></div>
        <div class="chart-box"><canvas id="chartRegs"></canvas></div>
    </div>
</div>

<div class="grid-2 mt-2">
    <div class="card">
        <div class="card-title"><h3>Most Frequently Selected Questions</h3></div>
        <div class="table-wrap">
            <table class="data-table" data-enhance id="questionUsageTable">
                <thead><tr><th>Question</th><th data-sort="1">Times Selected</th></tr></thead>
                <tbody>
                <?php if (!$questionUsage): ?><tr><td colspan="2" class="table-empty">No usage yet.</td></tr><?php endif; ?>
                <?php foreach ($questionUsage as $q): ?>
                <tr><td>#<?= (int) $q['id'] ?> - <?= e(mb_substr($q['question_text'], 0, 70)) ?></td><td><?= (int) $q['times_selected'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-title"><h3>Unused Published Questions</h3></div>
        <div class="table-wrap">
            <table class="data-table" data-enhance id="unusedTable">
                <thead><tr><th>Question</th><th>Difficulty</th></tr></thead>
                <tbody>
                <?php if (!$unused): ?><tr><td colspan="2" class="table-empty">All published questions have been used.</td></tr><?php endif; ?>
                <?php foreach ($unused as $q): ?>
                <tr><td>#<?= (int) $q['id'] ?> - <?= e(mb_substr($q['question_text'], 0, 70)) ?></td><td><?= difficulty_badge($q['difficulty']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-2">
    <div class="card-title"><h3>Filtered Attempt Results (first 100)</h3><span class="text-secondary"><?= count($filtered) ?> matching rows</span></div>
    <div class="table-wrap" style="max-height:420px;overflow:auto;">
        <table class="data-table" data-enhance id="filteredTable">
            <thead><tr><th>Attempt</th><th>Student</th><th>Exam</th><th>Score</th><th>%</th><th>Passed</th></tr></thead>
            <tbody>
            <?php if (!$filtered): ?><tr><td colspan="6" class="table-empty">No matching attempts.</td></tr><?php endif; ?>
            <?php foreach ($filtered as $f): ?>
            <tr>
                <td>#<?= (int) $f['attempt_id'] ?></td>
                <td><?= e($f['full_name'] ?: $f['username']) ?></td>
                <td><?= e(mb_substr($f['exam_title'], 0, 30)) ?></td>
                <td><?= $f['final_marks'] !== null ? e($f['final_marks'] . '/' . $f['max_marks']) : '-' ?></td>
                <td><?= $f['percentage'] !== null ? e($f['percentage'] + 0) . '%' : '-' ?></td>
                <td><?= $f['passed'] ? 'Yes' : ($f['percentage'] !== null ? 'No' : '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var chapData = <?= json_encode(array_values(array_map(fn($r) => ['c' => mb_substr($r['chapter'] ?? '', 0, 20), 'a' => (float) ($r['accuracy'] ?? 0)], $chapterPerf))) ?>;
    if (chapData.length) {
        new Chart(document.getElementById('chartChapters'), {
            type: 'bar',
            data: { labels: chapData.map(d => d.c), datasets: [{ label: 'Accuracy %', data: chapData.map(d => d.a), backgroundColor: '#861426' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { max: 100 } } }
        });
    } else {
        document.getElementById('chartChapters').closest('.chart-box').innerHTML = '<div class="table-empty">No graded answers yet.</div>';
    }
    var diff = <?= json_encode(array_values(array_map(fn($r) => ['d' => $r['difficulty'], 'c' => (int) $r['cnt']], $difficulty))) ?>;
    if (diff.length) {
        new Chart(document.getElementById('chartDifficulty'), {
            type: 'doughnut',
            data: { labels: diff.map(d => d.d), datasets: [{ data: diff.map(d => d.c), backgroundColor: ['#25824B', '#D58B21', '#C43B3B'] }] },
            options: { responsive: true, maintainAspectRatio: false }
        });
    } else {
        document.getElementById('chartDifficulty').closest('.chart-box').innerHTML = '<div class="table-empty">No published questions yet.</div>';
    }
    var regs = <?= json_encode(array_values(array_map(fn($r) => ['m' => $r['ym'], 'c' => (int) $r['cnt']], $registrations))) ?>;
    if (regs.length) {
        new Chart(document.getElementById('chartRegs'), {
            type: 'line',
            data: { labels: regs.map(d => d.m), datasets: [{ label: 'New students', data: regs.map(d => d.c), borderColor: '#A51F2D', backgroundColor: 'rgba(165,31,45,.12)', fill: true, tension: .3 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    } else {
        document.getElementById('chartRegs').closest('.chart-box').innerHTML = '<div class="table-empty">No registrations yet.</div>';
    }
});
</script>
