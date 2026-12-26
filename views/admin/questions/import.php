<div class="grid-2">
    <div class="card">
        <h3>Upload Import File</h3>
        <p class="text-secondary">CSV or XLSX with the required columns. Download the template first and keep the header row exactly as provided.</p>
        <form method="post" action="<?= e(url('/admin/questions/import/upload')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="form-group">
                <input class="form-control" type="file" name="import_file" accept=".csv,.xlsx" required>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Upload and Validate</button>
                <a class="btn btn-secondary" href="<?= e(url('/admin/questions/import/template.csv')) ?>">Download CSV Template</a>
            </div>
        </form>
    </div>
    <div class="card">
        <h3>Import Rules</h3>
        <ul style="padding-left:20px;">
            <li>Required columns: <code>chapter_code, unit_number, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty</code></li>
            <li>Optional columns: <code>topic_title, marks, negative_marks, explanation</code></li>
            <li><code>correct_answer</code> must be one of a, b, c, d.</li>
            <li><code>difficulty</code> must be easy, medium or hard.</li>
            <li>Chapters and units must already exist (match by code/number or exact title).</li>
            <li>Duplicate questions (same chapter, unit and text) are rejected and reported.</li>
            <li>Invalid rows are never imported silently - you will review every error before confirming.</li>
        </ul>
    </div>
</div>

<div class="card mt-3">
    <h3>Recent Import Jobs</h3>
    <div class="table-wrap">
        <table class="data-table" data-enhance id="importJobs">
            <thead><tr><th>ID</th><th>File</th><th>Total</th><th>Valid</th><th>Invalid</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php if (!$jobs): ?><tr><td colspan="7" class="table-empty">No imports yet.</td></tr><?php endif; ?>
            <?php foreach ($jobs as $j): ?>
            <tr>
                <td><?= (int) $j['id'] ?></td>
                <td><?= e($j['filename']) ?></td>
                <td><?= (int) $j['total_rows'] ?></td>
                <td><?= (int) $j['valid_rows'] ?></td>
                <td><?= (int) $j['invalid_rows'] ?></td>
                <td><?= status_badge($j['status']) ?></td>
                <td><?= e($j['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
