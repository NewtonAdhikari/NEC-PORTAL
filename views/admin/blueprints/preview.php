<div class="grid-2">
    <div class="card">
        <div class="card-title"><h3><?= e($bp['name']) ?></h3><?= status_badge($bp['status']) ?></div>
        <p class="text-secondary"><?= e($bp['description'] ?: '') ?></p>
        <div class="grid-2">
            <p><strong>Type:</strong> <?= strtoupper(e($bp['exam_type'])) ?></p>
            <p><strong>Questions:</strong> <?= (int) $bp['total_questions'] ?></p>
            <p><strong>Duration:</strong> <?= (int) $bp['duration_minutes'] ?> min</p>
            <p><strong>Total Marks:</strong> <?= e($bp['total_marks'] + 0) ?></p>
            <p><strong>Passing:</strong> <?= e($bp['passing_marks'] + 0) ?> marks / <?= e($bp['passing_percentage'] + 0) ?>%</p>
            <p><strong>Scoring:</strong> +<?= e($bp['positive_marks'] + 0) ?> / -<?= e($bp['negative_marks'] + 0) ?></p>
            <p><strong>Max Attempts:</strong> <?= (int) $bp['max_attempts'] ?: 'Unlimited' ?></p>
            <p><strong>Window:</strong> <?= e($bp['available_from'] ?: 'open') ?> &rarr; <?= e($bp['available_until'] ?: 'open') ?></p>
        </div>
        <div class="flex mt-2">
            <span class="chip">Question order: <?= (int) $bp['randomize_questions'] ? 'randomized' : 'fixed' ?></span>
            <span class="chip">Options: <?= (int) $bp['randomize_options'] ? 'randomized' : 'fixed' ?></span>
            <span class="chip">Per-student sets: <?= (int) $bp['distinct_per_student'] ? 'distinct' : 'shared' ?></span>
            <span class="chip">Previous-attempt exclusion: <?= (int) $bp['exclude_previous_attempts'] ? 'on' : 'off' ?></span>
            <span class="chip">Recent-question avoidance: <?= (int) $bp['avoid_recent_questions'] ? 'on' : 'off' ?></span>
            <span class="chip">Review after attempt: <?= (int) $bp['answer_review_enabled'] ? 'allowed' : 'hidden' ?></span>
        </div>
        <div class="form-actions mt-3">
            <a class="btn btn-outline" href="<?= e(url('/admin/blueprints/' . (int) $bp['id'] . '/edit')) ?>">Edit</a>
            <a class="btn btn-outline" href="<?= e(url('/admin/blueprints/' . (int) $bp['id'] . '/availability')) ?>">Availability Check</a>
        </div>
    </div>

    <div class="card">
        <div class="card-title"><h3>Version History (immutable)</h3></div>
        <div class="table-wrap">
            <table class="data-table" data-enhance id="versionsTable">
                <thead><tr><th>Version</th><th>Published</th><th>Attempts</th></tr></thead>
                <tbody>
                <?php if (!$versions): ?><tr><td colspan="3" class="table-empty">Not published yet.</td></tr><?php endif; ?>
                <?php foreach ($versions as $v): ?>
                <tr><td>v<?= (int) $v['version_number'] ?></td><td><?= e($v['published_at']) ?></td><td><?= (int) $v['attempts'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-2">
    <div class="card-title"><h3>Distribution Configuration</h3></div>
    <div class="grid-3">
        <div>
            <h4>Chapters</h4>
            <ul style="padding-left:18px;">
                <?php if (!$dist['chapters']): ?><li class="text-secondary">None (global selection)</li><?php endif; ?>
                <?php foreach ($dist['chapters'] as $c): ?>
                <li><?= e($c['chapter_title']) ?> - <?= (int) $c['question_count'] ?> questions</li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h4>Units</h4>
            <ul style="padding-left:18px;">
                <?php if (!$dist['units']): ?><li class="text-secondary">None</li><?php endif; ?>
                <?php foreach ($dist['units'] as $u): ?>
                <li><?= e($u['chapter_title']) ?> / <?= e($u['unit_title']) ?> - <?= (int) $u['question_count'] ?> questions</li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h4>Difficulty</h4>
            <ul style="padding-left:18px;">
                <?php if (!$dist['difficulties']): ?><li class="text-secondary">No constraint</li><?php endif; ?>
                <?php foreach ($dist['difficulties'] as $d): ?>
                <li><?= ucfirst($d['difficulty']) ?> - <?= e($d['percentage'] + 0) ?>%</li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
