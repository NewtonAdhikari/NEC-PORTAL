<div class="card mb-3" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;position:relative;overflow:hidden;">
    <div class="flex-between">
        <div>
            <h3 style="color:#fff;">Welcome back, <?= e($profile['full_name'] ?? 'Student') ?>. Continue your NEC preparation.</h3>
            <p style="color:var(--gold-light);">Prepare with Knowledge. Practice with Confidence. Achieve with Excellence.</p>
        </div>
        <?= nec_emblem(64) ?>
    </div>
</div>

<div class="grid-4 mb-3">
    <div class="card stat-card"><div class="stat-value"><?= (int) ($stats['attempts'] ?? 0) ?></div><div class="stat-label">Examinations Attempted</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $stats['avg_score'] !== null ? e((string) $stats['avg_score']) . '%' : '-' ?></div><div class="stat-label">Average Score</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $stats['highest'] !== null ? e((string) $stats['highest']) . '%' : '-' ?></div><div class="stat-label">Highest Score</div></div>
    <div class="card stat-card"><div class="stat-value"><?= (int) ($stats['correct'] ?? 0) ?>/<?= (int) (($stats['correct'] ?? 0) + ($stats['incorrect'] ?? 0) + ($stats['unattempted'] ?? 0)) ?></div><div class="stat-label">Correct Answers</div></div>
</div>

<div class="grid-4 mb-3">
    <a class="card feature-card" href="<?= e(url('/student/syllabus')) ?>"><div class="feature-icon">&#128218;</div><strong>Browse Syllabus</strong><p class="text-secondary">Chapters, units, topics.</p></a>
    <a class="card feature-card" href="<?= e(url('/student/notes')) ?>"><div class="feature-icon">&#128214;</div><strong>Study Notes</strong><p class="text-secondary">PDFs, links, written notes.</p></a>
    <a class="card feature-card" href="<?= e(url('/student/practice')) ?>"><div class="feature-icon">&#9997;</div><strong>Practice Questions</strong><p class="text-secondary">Instant feedback sessions.</p></a>
    <a class="card feature-card" href="<?= e(url('/student/exams')) ?>"><div class="feature-icon">&#9201;</div><strong>Start Mock Examination</strong><p class="text-secondary">Timed, auto-scored papers.</p></a>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-title"><h3>Recent Examination Results</h3><a class="btn btn-outline btn-sm" href="<?= e(url('/student/results')) ?>">All</a></div>
        <div class="table-wrap">
            <table class="data-table" data-enhance id="recentResults">
                <thead><tr><th>Examination</th><th data-sort="1">Score</th><th data-sort="2">Result</th></tr></thead>
                <tbody>
                <?php if (!$recent): ?><tr><td colspan="3" class="table-empty">No attempts yet. Your first mock examination awaits!</td></tr><?php endif; ?>
                <?php foreach ($recent as $r): ?>
                <tr>
                    <td><a href="<?= e(url('/student/results/' . (int) $r['attempt_id'])) ?>"><?= e(mb_substr($r['exam_title'], 0, 34)) ?></a></td>
                    <td><?= e($r['percentage'] + 0) ?>%</td>
                    <td><?= $r['passed'] ? '<span class="badge badge-success">Passed</span>' : '<span class="badge badge-danger">Failed</span>' ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title"><h3>Weak Chapters (based on your results)</h3></div>
        <?php if (!$weak): ?>
            <p class="text-secondary">Attempt some examinations to see your weak chapters identified automatically.</p>
        <?php else: ?>
            <?php foreach ($weak as $w): ?>
            <div class="flex-between" style="padding:8px 0;border-bottom:1px dashed var(--border);">
                <span><?= e($w['chapter_title']) ?></span>
                <span><span class="badge badge-<?= $w['accuracy'] < 40 ? 'danger' : ($w['accuracy'] < 65 ? 'warning' : 'success') ?>"><?= $w['accuracy'] ?>% accuracy</span></span>
            </div>
            <?php endforeach; ?>
            <p class="form-hint mt-2">Recommended: review notes for your weakest chapters, then practise questions on those units.</p>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2 mt-2">
    <div class="card">
        <div class="card-title"><h3>Continue Learning</h3><a class="btn btn-outline btn-sm" href="<?= e(url('/student/notes')) ?>">Notes Library</a></div>
        <?php if (!$recentNotes): ?><p class="text-secondary">No notes published yet.</p><?php endif; ?>
        <?php foreach ($recentNotes as $n): ?>
        <div class="flex-between" style="padding:8px 0;border-bottom:1px dashed var(--border);">
            <span><a href="<?= e(url('/student/notes/' . (int) $n['id'])) ?>"><?= e($n['title']) ?></a>
                <span class="chip"><?= e(['external' => 'Link', 'file' => 'File', 'written' => 'Written'][$n['note_type']] ?? $n['note_type']) ?></span></span>
            <span class="text-secondary"><?= e($n['updated_at']) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <div class="card-title"><h3>Upcoming Examinations</h3></div>
        <?php if (!$upcoming): ?><p class="text-secondary">No scheduled examinations opening soon.</p><?php endif; ?>
        <?php foreach ($upcoming as $u): ?>
        <div class="flex-between" style="padding:8px 0;border-bottom:1px dashed var(--border);">
            <span><?= e($u['title']) ?></span>
            <span class="badge badge-info">Opens <?= e($u['available_from']) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
