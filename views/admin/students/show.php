
<div class="grid-2">
    <!-- Student Profile -->
    <div class="card">
        <div class="card-title">
            <h3>Profile</h3>

            <div class="flex" style="gap:6px;">
                <a
                    class="btn btn-outline btn-sm"
                    href="<?= e(url('/admin/students/' . (int) $student['id'] . '/edit')) ?>"
                >
                    Edit
                </a>
            </div>
        </div>

        <p><strong>Name:</strong> <?= e($student['full_name'] ?: '-') ?></p>
        <p><strong>Username:</strong> <?= e($student['username']) ?></p>
        <p><strong>Email:</strong> <?= e($student['email']) ?></p>
        <p><strong>Phone:</strong> <?= e($student['phone'] ?: '-') ?></p>
        <p><strong>Institution:</strong> <?= e($student['institution'] ?: '-') ?></p>
        <p><strong>Status:</strong> <?= status_badge($student['status']) ?></p>
        <p><strong>Registered:</strong> <?= e($student['created_at']) ?></p>
        <p><strong>Last login:</strong> <?= e($student['last_login_at'] ?: 'Never') ?></p>

        <hr>

        <!-- Permanent Delete Section -->
        <div style="border:1px solid #dc3545; border-radius:8px; padding:15px; margin-top:15px;">

            <h3 style="color:#dc3545; margin-top:0;">
                Danger Zone
            </h3>

            <p>
                Permanently delete this student's account and associated
                examination attempts, answers, results, and personal records.
            </p>

            <p style="color:#dc3545; font-weight:600;">
                Warning: This action cannot be undone.
            </p>

            <form
                method="post"
                action="<?= e(url('/admin/students/' . (int) $student['id'] . '/delete')) ?>"
                onsubmit="return confirmStudentDeletion(this);"
            >
                <?= csrf_field() ?>

                <label for="studentDeleteConfirmation">
                    Type <strong>DELETE</strong> to confirm:
                </label>

                <input
                    type="text"
                    id="studentDeleteConfirmation"
                    name="confirmation"
                    class="form-control"
                    placeholder="Type DELETE"
                    pattern="DELETE"
                    maxlength="6"
                    autocomplete="off"
                    required
                    style="margin:10px 0;"
                >

                <button type="submit" class="btn btn-danger">
                    Permanently Delete Student
                </button>
            </form>
        </div>
    </div>

    <!-- Examination History -->
    <div class="card">
        <div class="card-title">
            <h3>Examination History</h3>
        </div>

        <div class="table-wrap">
            <table class="data-table" data-enhance id="studentHistory">
                <thead>
                    <tr>
                        <th>Examination</th>
                        <th>Score</th>
                        <th>Result</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!$history): ?>
                        <tr>
                            <td colspan="4" class="table-empty">
                                No attempts yet.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><?= e($h['exam_title']) ?></td>

                            <td>
                                <?= e(
                                    $h['final_marks'] . ' / ' .
                                    $h['max_marks'] . ' (' .
                                    $h['percentage'] . '%)'
                                ) ?>
                            </td>

                            <td>
                                <?= $h['passed']
                                    ? '<span class="badge badge-success">Passed</span>'
                                    : '<span class="badge badge-danger">Failed</span>' ?>
                            </td>

                            <td><?= e($h['calculated_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Chapter-wise Performance -->
<div class="card mt-2">
    <div class="card-title">
        <h3>Chapter-wise Performance</h3>
    </div>

    <div class="chart-box" style="height:280px;">
        <canvas id="chartStudentChapters"></canvas>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <script>
    (function () {
        var data = <?= json_encode(
            array_values(array_map(
                fn($r) => [
                    'c' => mb_substr($r['chapter_title'] ?? '', 0, 22),
                    'acc' => (int) $r['total_q'] > 0
                        ? round(100 * $r['correct'] / $r['total_q'])
                        : 0
                ],
                $chapterPerf
            )),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>;

        var canvas = document.getElementById('chartStudentChapters');

        if (!data.length) {
            canvas.closest('.chart-box').innerHTML =
                '<div class="table-empty">No graded answers yet.</div>';
            return;
        }

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: data.map(d => d.c),
                datasets: [{
                    label: 'Accuracy %',
                    data: data.map(d => d.acc),
                    backgroundColor: '#A51F2D'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    }
                }
            }
        });
    })();
    </script>
</div>

<script>
function confirmStudentDeletion(form) {
    const confirmation = form.elements.confirmation.value;

    if (confirmation !== 'DELETE') {
        alert('Please type DELETE exactly.');
        return false;
    }

    return confirm(
        'FINAL WARNING!\n\n' +
        'You are about to permanently delete this student account ' +
        'and its associated records.\n\n' +
        'This operation cannot be undone.\n\n' +
        'Are you absolutely sure?'
    );
}
</script>
