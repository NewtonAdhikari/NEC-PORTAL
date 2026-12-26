<div class="grid-4 mb-3">
    <?php
    $cards = [
        ['Total Students', $stats['students_total'], '/admin/students'],
        ['Active Students', $stats['students_active'], '/admin/students'],
        ['Total Questions', $stats['questions_total'], '/admin/questions'],
        ['Total Chapters', $stats['chapters_total'], '/admin/syllabus'],
        ['Total Units', $stats['units_total'], '/admin/syllabus'],
        ['Total Notes', $stats['notes_total'], '/admin/notes'],
        ['Examinations', $stats['examinations_total'], '/admin/examinations'],
        ['Examination Attempts', $stats['attempts_total'], '/admin/results'],
    ];
    foreach ($cards as [$label, $value, $href]): ?>
    <a class="card stat-card" href="<?= e(url($href)) ?>" style="text-decoration:none;">
        <div class="stat-value"><?= (int) $value ?></div>
        <div class="stat-label"><?= e($label) ?></div>
    </a>
    <?php endforeach; ?>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-title"><h3>Student Registrations</h3></div>
        <div class="chart-box"><canvas id="chartRegistrations"></canvas></div>
        <?php $regData = $registrations; ?>
        <script>
        (function () {
            var data = <?= json_encode(array_values(array_map(fn($r) => ['m' => $r['ym'], 'c' => (int) $r['cnt']], $regData))) ?>;
            if (!data.length) { document.querySelector('#chartRegistrations').closest('.chart-box').innerHTML = '<div class="table-empty">No registrations yet.</div>'; return; }
            new Chart(document.getElementById('chartRegistrations'), {
                type: 'line',
                data: { labels: data.map(d => d.m), datasets: [{ label: 'New students', data: data.map(d => d.c), borderColor: '#A51F2D', backgroundColor: 'rgba(165,31,45,.12)', fill: true, tension: .3 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });
        })();
        </script>
    </div>
    <div class="card">
        <div class="card-title"><h3>Examination Participation</h3></div>
        <div class="chart-box"><canvas id="chartParticipation"></canvas></div>
        <?php $partData = $participation; ?>
        <script>
        (function () {
            var data = <?= json_encode(array_values(array_map(fn($r) => ['t' => mb_substr($r['title'], 0, 24), 'a' => (int) $r['attempts']], $partData))) ?>;
            if (!data.length) { document.querySelector('#chartParticipation').closest('.chart-box').innerHTML = '<div class="table-empty">No attempts yet.</div>'; return; }
            new Chart(document.getElementById('chartParticipation'), {
                type: 'bar',
                data: { labels: data.map(d => d.t), datasets: [{ label: 'Attempts', data: data.map(d => d.a), backgroundColor: '#861426' }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });
        })();
        </script>
    </div>
</div>

<div class="grid-2 mt-2">
    <div class="card">
        <div class="card-title"><h3>Average Performance by Chapter</h3></div>
        <div class="chart-box"><canvas id="chartChapters"></canvas></div>
        <?php $chapData = $chapterPerf; ?>
        <script>
        (function () {
            var data = <?= json_encode(array_values(array_map(fn($r) => ['c' => mb_substr($r['chapter'] ?? '', 0, 22), 'a' => (float) ($r['accuracy'] ?? 0)], $chapData))) ?>;
            if (!data.length) { document.querySelector('#chartChapters').closest('.chart-box').innerHTML = '<div class="table-empty">No graded answers yet.</div>'; return; }
            new Chart(document.getElementById('chartChapters'), {
                type: 'bar',
                data: { labels: data.map(d => d.c), datasets: [{ label: 'Accuracy %', data: data.map(d => d.a), backgroundColor: '#D5AA43' }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { max: 100 } } }
            });
        })();
        </script>
    </div>
    <div class="card">
        <div class="card-title"><h3>Overall Performance</h3></div>
        <?php if ($overall && (int) $overall['graded'] > 0): ?>
        <div class="grid-2 mt-1">
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= e((string) ($overall['avg_pct'] ?? '0')) ?>%</div><div class="stat-label">Average Score</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= e((string) ($overall['pass_pct'] ?? '0')) ?>%</div><div class="stat-label">Pass Rate</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= e((string) ($overall['highest'] ?? '0')) ?>%</div><div class="stat-label">Highest Score</div></div>
            <div class="stat-card card" style="box-shadow:none;"><div class="stat-value"><?= e((string) ($overall['lowest'] ?? '0')) ?>%</div><div class="stat-label">Lowest Score</div></div>
        </div>
        <?php else: ?>
        <div class="table-empty">No graded attempts yet.</div>
        <?php endif; ?>
    </div>
</div>

<div class="card mt-2">
    <div class="card-title"><h3>Recent Examination Attempts</h3><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/results')) ?>">All Results</a></div>
    <div class="table-wrap">
        <table class="data-table" id="recentAttempts" data-enhance>
            <thead><tr><th>#</th><th>Student</th><th>Examination</th><th>Status</th><th>Score</th><th>Started</th></tr></thead>
            <tbody>
            <?php if (!$recentAttempts): ?>
                <tr><td colspan="6" class="table-empty">No attempts yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($recentAttempts as $a): ?>
                <tr>
                    <td><?= (int) $a['id'] ?></td>
                    <td><a href="<?= e(url('/admin/students/' . (int) $a['id'])) ?>"><?= e($a['full_name'] ?: $a['username']) ?></a></td>
                    <td><?= e(mb_substr($a['title'], 0, 40)) ?></td>
                    <td><?= status_badge($a['status']) ?></td>
                    <td><?= $a['percentage'] !== null ? e(round((float) $a['percentage'], 1) . '%') : '-' ?></td>
                    <td><?= e($a['started_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
