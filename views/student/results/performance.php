<div class="grid-4 mb-3">
    <div class="card stat-card"><div class="stat-value"><?= (int) ($summary['attempts'] ?? 0) ?></div><div class="stat-label">Total Attempts</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $summary['avg_score'] !== null ? e((string) $summary['avg_score']) . '%' : '-' ?></div><div class="stat-label">Average Score</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $summary['highest'] !== null ? e((string) $summary['highest']) . '%' : '-' ?></div><div class="stat-label">Highest Score</div></div>
    <div class="card stat-card"><div class="stat-value"><?= (int) ($summary['passed_count'] ?? 0) ?></div><div class="stat-label">Passed Examinations</div></div>
</div>

<div class="card mb-2">
    <div class="card-title"><h3>Score Trend (last 30 attempts)</h3></div>
    <div class="chart-box"><canvas id="chartTrend"></canvas></div>
</div>

<div class="card mb-2">
    <div class="card-title"><h3>Chapter-wise Accuracy</h3></div>
    <div class="chart-box"><canvas id="chartChapterAcc"></canvas></div>
</div>

<div class="card">
    <div class="card-title"><h3>Learning Progress by Chapter</h3></div>
    <div class="table-wrap">
        <table class="data-table" data-enhance id="chapterProgress">
            <thead><tr><th>Chapter</th><th>Questions Answered</th><th>Correct</th><th>Incorrect</th><th>Unattempted</th><th>Accuracy</th></tr></thead>
            <tbody>
            <?php if (!$chapterPerf): ?><tr><td colspan="6" class="table-empty">No graded answers yet.</td></tr><?php endif; ?>
            <?php foreach ($chapterPerf as $r): $tq = (int) $r['total_q']; $acc = $tq > 0 ? round(100 * (int) $r['correct'] / $tq) : 0; ?>
            <tr>
                <td><?= e($r['chapter_title'] ?: 'General') ?></td>
                <td><?= $tq ?></td>
                <td><?= (int) $r['correct'] ?></td>
                <td><?= (int) $r['incorrect'] ?></td>
                <td><?= (int) $r['unattempted'] ?></td>
                <td><span class="badge badge-<?= $acc < 40 ? 'danger' : ($acc < 65 ? 'warning' : 'success') ?>"><?= $acc ?>%</span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var trend = <?= json_encode(array_values(array_map(fn($r) => ['t' => mb_substr($r['exam_title'], 0, 18), 'p' => (float) $r['percentage']], array_reverse($history)))) ?>;
    if (trend.length) {
        new Chart(document.getElementById('chartTrend'), {
            type: 'line',
            data: { labels: trend.map(d => d.t), datasets: [{ label: 'Score %', data: trend.map(d => d.p), borderColor: '#A51F2D', backgroundColor: 'rgba(165,31,45,.1)', fill: true, tension: .3 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { max: 100 } } }
        });
    } else {
        document.getElementById('chartTrend').closest('.chart-box').innerHTML = '<div class="table-empty">Attempt an examination to see your trend.</div>';
    }
    var chap = <?= json_encode(array_values(array_map(fn($r) => ['c' => mb_substr($r['chapter_title'] ?? '', 0, 20), 'a' => (int) $r['total_q'] > 0 ? round(100 * $r['correct'] / $r['total_q']) : 0], $chapterPerf))) ?>;
    if (chap.length) {
        new Chart(document.getElementById('chartChapterAcc'), {
            type: 'bar',
            data: { labels: chap.map(d => d.c), datasets: [{ label: 'Accuracy %', data: chap.map(d => d.a), backgroundColor: '#D5AA43' }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { max: 100 } } }
        });
    } else {
        document.getElementById('chartChapterAcc').closest('.chart-box').innerHTML = '<div class="table-empty">No graded answers yet.</div>';
    }
});
</script>
