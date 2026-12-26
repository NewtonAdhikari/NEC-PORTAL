<?php namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Models\ExaminationBlueprint;
use App\Services\AuditService;
use App\Services\BlueprintService;
use App\Services\QuestionAvailabilityService;
use App\Services\BlueprintVersionService;

final class BlueprintController
{
    /**
     * Display all examination blueprints.
     */
    public function index(): void
    {
        $blueprints = Database::fetchAll(
            'SELECT b.*, u.username AS created_by_name,
                    (SELECT COUNT(*) FROM blueprint_versions v
                     WHERE v.blueprint_id = b.id) AS version_count,
                    (SELECT COUNT(*) FROM examinations e
                     WHERE e.blueprint_id = b.id
                     AND e.status = "published") AS published_exams
             FROM examination_blueprints b
             LEFT JOIN users u ON u.id = b.created_by
             ORDER BY b.id DESC'
        );

        view('admin/blueprints/index', [
            'title' => 'Examination Blueprint Management',
            'blueprints' => $blueprints,
            'usage' => BlueprintVersionService::blueprintCoverageOverview(),
        ], 'layouts/admin.php');
    }

    /**
     * Display blueprint creation form.
     */
    public function showCreate(): void
    {
        $this->renderForm(null, [], []);
    }

    /**
     * Create a new blueprint.
     */
    public function create(): void
    {
        [$errors, $form] = $this->save(null);

        if ($errors) {
            $this->renderForm($form, $errors, $form);
            return;
        }

        set_flash(
            'success',
            'Blueprint saved as draft. Review availability before publishing.'
        );

        redirect('/admin/blueprints');
    }

    /**
     * Display blueprint editing form.
     */
    public function showEdit(array $params): void
    {
        $bp = ExaminationBlueprint::find((int) $params['id']);

        if (!$bp) {
            set_flash('error', 'Blueprint not found.');
            redirect('/admin/blueprints');
            return;
        }

        $dist = ExaminationBlueprint::distributions((int) $bp['id']);

        $this->renderForm($bp, [], $dist);
    }

    /**
     * Update an existing blueprint.
     */
    public function update(array $params): void
    {
        $id = (int) $params['id'];

        $bp = ExaminationBlueprint::find($id);

        if (!$bp) {
            set_flash('error', 'Blueprint not found.');
            redirect('/admin/blueprints');
            return;
        }

        [$errors, $form] = $this->save($bp);

        if ($errors) {
            $form['id'] = $id;
            $this->renderForm($form, $errors, $form);
            return;
        }

        set_flash(
            'success',
            'Blueprint updated. Existing published versions and attempts are preserved.'
        );

        redirect('/admin/blueprints');
    }

    /**
     * Analyze question availability before publication.
     */
    public function availability(array $params): void
    {
        $bp = ExaminationBlueprint::find((int) $params['id']);

        if (!$bp) {
            redirect('/admin/blueprints');
            return;
        }

        $dist = ExaminationBlueprint::distributions((int) $bp['id']);

        $result = QuestionAvailabilityService::analyze(
            ExaminationBlueprint::configArray($bp, $dist)
        );

        $alloc = [];

        if (!empty($dist['difficulties'])) {
            $pct = [];

            foreach ($dist['difficulties'] as $d) {
                $pct[$d['difficulty']] = (float) $d['percentage'];
            }

            $alloc = \App\Services\DifficultyDistributionService::allocate(
                $pct,
                (int) $bp['total_questions']
            );
        }

        view('admin/blueprints/availability', [
            'title' => 'Question Availability',
            'bp' => $bp,
            'result' => $result,
            'alloc' => $alloc,
            'blueprintId' => (int) $bp['id'],
        ], 'layouts/admin.php');
    }

    /**
     * Display full blueprint preview.
     */
    public function preview(array $params): void
    {
        $bp = ExaminationBlueprint::find((int) $params['id']);

        if (!$bp) {
            redirect('/admin/blueprints');
            return;
        }

        $dist = ExaminationBlueprint::distributions((int) $bp['id']);

        $result = QuestionAvailabilityService::analyze(
            ExaminationBlueprint::configArray($bp, $dist)
        );

        view('admin/blueprints/preview', [
            'title' => 'Blueprint Preview',
            'bp' => $bp,
            'dist' => $dist,
            'availability' => $result,
            'versions' => BlueprintVersionService::versions((int) $bp['id']),
        ], 'layouts/admin.php');
    }

    /**
     * Publish a blueprint.
     */
    public function publish(array $params): void
    {
        $result = BlueprintService::publish(
            (int) $params['id'],
            Auth::id()
        );

        if ($result['ok']) {
            set_flash(
                'success',
                'Blueprint published. Examination #' .
                $result['exam_id'] .
                ' is now available to students.'
            );
        } else {
            set_flash('error', $result['error']);

            if (
                $result['availability'] !== null &&
                !$result['availability']['ok']
            ) {
                redirect(
                    '/admin/blueprints/' .
                    (int) $params['id'] .
                    '/availability'
                );
                return;
            }
        }

        redirect('/admin/blueprints');
    }

    /**
     * Archive a blueprint.
     */
    public function archive(array $params): void
    {
        BlueprintService::archive(
            (int) $params['id'],
            Auth::id()
        );

        set_flash(
            'success',
            'Blueprint archived. Its examinations are closed; existing attempts are preserved.'
        );

        redirect('/admin/blueprints');
    }

    /**
     * Duplicate an existing blueprint.
     */
    public function duplicate(array $params): void
    {
        $sourceId = (int) $params['id'];

        $bp = ExaminationBlueprint::find($sourceId);

        if (!$bp) {
            set_flash('error', 'Blueprint not found.');
            redirect('/admin/blueprints');
            return;
        }

        $transactionStarted = false;

        try {
            Database::beginTransaction();
            $transactionStarted = true;

            unset($bp['id'], $bp['current_version_id']);

            $bp['name'] = $bp['name'] . ' (Copy)';
            $bp['status'] = 'draft';

            $newId = Database::insert(
                'examination_blueprints',
                $bp
            );

            $dist = ExaminationBlueprint::distributions($sourceId);

            foreach ($dist['chapters'] as $c) {
                Database::insert(
                    'blueprint_chapter_distribution',
                    [
                        'blueprint_id' => $newId,
                        'chapter_id' => $c['chapter_id'],
                        'question_count' => $c['question_count']
                    ]
                );
            }

            foreach ($dist['units'] as $u) {
                Database::insert(
                    'blueprint_unit_distribution',
                    [
                        'blueprint_id' => $newId,
                        'chapter_id' => $u['chapter_id'],
                        'unit_id' => $u['unit_id'],
                        'question_count' => $u['question_count']
                    ]
                );
            }

            foreach ($dist['topics'] as $t) {
                Database::insert(
                    'blueprint_topic_distribution',
                    [
                        'blueprint_id' => $newId,
                        'topic_id' => $t['topic_id'],
                        'question_count' => $t['question_count']
                    ]
                );
            }

            foreach ($dist['difficulties'] as $d) {
                Database::insert(
                    'blueprint_difficulty_distribution',
                    [
                        'blueprint_id' => $newId,
                        'difficulty' => $d['difficulty'],
                        'percentage' => $d['percentage']
                    ]
                );
            }

            Database::commit();
            $transactionStarted = false;

            AuditService::log(
                Auth::id(),
                'blueprint.duplicate',
                'examination_blueprints',
                $newId,
                'From #' . $sourceId
            );

            set_flash(
                'success',
                'Blueprint duplicated as a draft.'
            );

        } catch (\Throwable $e) {
            if ($transactionStarted) {
                try {
                    Database::rollBack();
                } catch (\Throwable $rollbackError) {
                    error_log('[bp-dup-rollback] ' . $rollbackError->getMessage());
                }
            }

            error_log('[bp-dup] ' . $e->getMessage());

            set_flash(
                'error',
                'Could not duplicate the blueprint.'
            );
        }

        redirect('/admin/blueprints');
    }

    /**
     * Permanently delete an examination blueprint.
     *
     * A blueprint linked to an examination cannot be deleted.
     * Deletion is performed inside a transaction.
     */
    public function destroy(array $params): void
    {
        $blueprintId = (int) ($params['id'] ?? 0);

        if (
            ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' ||
            ($_POST['confirmation'] ?? '') !== 'DELETE'
        ) {
            set_flash(
                'error',
                'Type DELETE to confirm blueprint deletion.'
            );

            redirect('/admin/blueprints');
            return;
        }

        if ($blueprintId <= 0) {
            set_flash('error', 'Invalid blueprint ID.');
            redirect('/admin/blueprints');
            return;
        }

        $blueprint = null;
        $transactionStarted = false;

        try {
            Database::beginTransaction();
            $transactionStarted = true;

            $blueprint = Database::fetch(
                'SELECT id, name
                 FROM examination_blueprints
                 WHERE id = ?
                 LIMIT 1
                 FOR UPDATE',
                [$blueprintId]
            );

            if (!$blueprint) {
                Database::rollBack();
                $transactionStarted = false;

                set_flash('error', 'Blueprint not found.');
                redirect('/admin/blueprints');
                return;
            }

            // Preserve blueprints referenced by any examination.
            $examCount = (int) Database::value(
                'SELECT COUNT(*)
                 FROM examinations
                 WHERE blueprint_id = ?',
                [$blueprintId]
            );

            if ($examCount > 0) {
                Database::rollBack();
                $transactionStarted = false;

                set_flash(
                    'error',
                    'This blueprint is linked to existing examinations. It cannot be deleted. Archive or manage the associated examinations instead.'
                );

                redirect('/admin/blueprints');
                return;
            }

            // Delete distribution records.
            $distributionTables = [
                'blueprint_chapter_distribution',
                'blueprint_unit_distribution',
                'blueprint_topic_distribution',
                'blueprint_difficulty_distribution'
            ];

            foreach ($distributionTables as $table) {
                Database::query(
                    "DELETE FROM {$table} WHERE blueprint_id = ?",
                    [$blueprintId]
                );
            }

            // Clear the current version reference.
            Database::update(
                'examination_blueprints',
                ['current_version_id' => null],
                'id = ?',
                [$blueprintId]
            );

            // Delete blueprint versions.
            Database::query(
                'DELETE FROM blueprint_versions WHERE blueprint_id = ?',
                [$blueprintId]
            );

            // Delete the blueprint itself.
            Database::query(
                'DELETE FROM examination_blueprints WHERE id = ?',
                [$blueprintId]
            );

            Database::commit();
            $transactionStarted = false;

        } catch (\Throwable $e) {
            if ($transactionStarted) {
                try {
                    Database::rollBack();
                } catch (\Throwable $rollbackError) {
                    error_log(
                        '[blueprint-delete-rollback] ' .
                        $rollbackError->getMessage()
                    );
                }
            }

            error_log('[blueprint-delete] ' . $e->getMessage());

            set_flash(
                'error',
                'Blueprint deletion failed. Check the database relationships and server error log.'
            );

            redirect('/admin/blueprints');
            return;
        }

        // Write audit record after successful deletion.
        try {
            AuditService::log(
                Auth::id(),
                'blueprint.permanently_deleted',
                'examination_blueprints',
                $blueprintId,
                'Deleted blueprint: ' . $blueprint['name']
            );
        } catch (\Throwable $e) {
            error_log('[blueprint-delete-audit] ' . $e->getMessage());
        }

        set_flash(
            'success',
            'Blueprint "' . $blueprint['name'] .
            '" and its associated versions were permanently deleted.'
        );

        redirect('/admin/blueprints');
    }

    /**
     * Save or update blueprint configuration.
     *
     * @return array{0: array<string,string>, 1: array}
     */
    private function save(?array $existing): array
    {
        $form = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'exam_type' => (string) ($_POST['exam_type'] ?? 'mock'),
            'description' => trim(
                (string) ($_POST['description'] ?? '')
            ) ?: null,
            'total_questions' => (int) ($_POST['total_questions'] ?? 0),
            'duration_minutes' => (int) ($_POST['duration_minutes'] ?? 60),
            'total_marks' => (float) ($_POST['total_marks'] ?? 0),
            'passing_marks' => (float) ($_POST['passing_marks'] ?? 0),
            'passing_percentage' => (float) ($_POST['passing_percentage'] ?? 0),
            'positive_marks' => (float) ($_POST['positive_marks'] ?? 1),
            'negative_marks' => (float) ($_POST['negative_marks'] ?? 0),
            'randomize_questions' => isset($_POST['randomize_questions']) ? 1 : 0,
            'randomize_options' => isset($_POST['randomize_options']) ? 1 : 0,
            'exclude_previous_attempts' => isset($_POST['exclude_previous_attempts']) ? 1 : 0,
            'avoid_recent_questions' => isset($_POST['avoid_recent_questions']) ? 1 : 0,
            'distinct_per_student' => isset($_POST['distinct_per_student']) ? 1 : 0,
            'max_attempts' => (int) ($_POST['max_attempts'] ?? 0),
            'answer_review_enabled' => isset($_POST['answer_review_enabled']) ? 1 : 0,
            'selection_fallback' => in_array(
                $_POST['selection_fallback'] ?? '',
                ['relax_difficulty', 'relax_unit', 'fail'],
                true
            ) ? $_POST['selection_fallback'] : 'relax_difficulty',
            'available_from' => trim(
                (string) ($_POST['available_from'] ?? '')
            ) ?: null,
            'available_until' => trim(
                (string) ($_POST['available_until'] ?? '')
            ) ?: null,
        ];

        $errors = [];

        if ($form['name'] === '') {
            $errors['name'] = 'Blueprint name is required.';
        }

        if (!in_array(
            $form['exam_type'],
            ['unit', 'chapter', 'mock', 'custom'],
            true
        )) {
            $errors['exam_type'] = 'Invalid type.';
        }

        if ($form['total_questions'] <= 0) {
            $errors['total_questions'] = 'Total questions must be greater than zero.';
        }

        if ($form['duration_minutes'] <= 0) {
            $errors['duration_minutes'] = 'Duration must be greater than zero.';
        }

        if ($form['positive_marks'] <= 0) {
            $errors['positive_marks'] = 'Positive marks must be greater than zero.';
        }

        // Collect chapter distributions.
        $chapters = [];

        foreach ((array) ($_POST['chapter_alloc'] ?? []) as $chapterId => $count) {
            $count = (int) $count;

            if ($count > 0) {
                $chapters[] = [
                    'chapter_id' => (int) $chapterId,
                    'question_count' => $count
                ];
            }
        }

        // Collect unit distributions.
        $units = [];

        foreach ((array) ($_POST['unit_alloc'] ?? []) as $unitId => $count) {
            $count = (int) $count;

            if ($count > 0) {
                $units[] = [
                    'unit_id' => (int) $unitId,
                    'chapter_id' => (int) ($_POST['unit_chapter'][$unitId] ?? 0),
                    'question_count' => $count
                ];
            }
        }

        // Collect topic distributions.
        $topics = [];

        foreach ((array) ($_POST['topic_alloc'] ?? []) as $topicId => $count) {
            $count = (int) $count;

            if ($count > 0) {
                $topics[] = [
                    'topic_id' => (int) $topicId,
                    'question_count' => $count
                ];
            }
        }

        // Collect difficulty distributions.
        $difficulties = [];

        foreach (['easy', 'medium', 'hard'] as $d) {
            if (
                isset($_POST['diff_' . $d]) &&
                $_POST['diff_' . $d] !== ''
            ) {
                $difficulties[] = [
                    'difficulty' => $d,
                    'percentage' => (float) $_POST['diff_' . $d]
                ];
            }
        }

        $dists = [
            'chapters' => $chapters,
            'units' => $units,
            'topics' => $topics,
            'difficulties' => $difficulties
        ];

        $validation = BlueprintService::validate($form, $dists);

        if (!$validation['ok']) {
            $errors = array_merge(
                $errors,
                $validation['errors']
            );
        }

        if ($errors) {
            $form['_dists'] = $dists;
            return [$errors, $form];
        }

        $transactionStarted = false;

        try {
            Database::beginTransaction();
            $transactionStarted = true;

            if ($existing) {
                Database::update(
                    'examination_blueprints',
                    $form,
                    'id = ?',
                    [$existing['id']]
                );

                $bpId = (int) $existing['id'];

                foreach ([
                    'blueprint_chapter_distribution',
                    'blueprint_unit_distribution',
                    'blueprint_topic_distribution',
                    'blueprint_difficulty_distribution'
                ] as $table) {
                    Database::query(
                        "DELETE FROM {$table} WHERE blueprint_id = ?",
                        [$bpId]
                    );
                }

            } else {
                $form['created_by'] = Auth::id();
                $form['status'] = 'draft';

                $bpId = Database::insert(
                    'examination_blueprints',
                    $form
                );
            }

            foreach ($chapters as $c) {
                Database::insert(
                    'blueprint_chapter_distribution',
                    [
                        'blueprint_id' => $bpId,
                        'chapter_id' => $c['chapter_id'],
                        'question_count' => $c['question_count']
                    ]
                );
            }

            foreach ($units as $u) {
                Database::insert(
                    'blueprint_unit_distribution',
                    [
                        'blueprint_id' => $bpId,
                        'chapter_id' => $u['chapter_id'],
                        'unit_id' => $u['unit_id'],
                        'question_count' => $u['question_count']
                    ]
                );
            }

            foreach ($topics as $t) {
                Database::insert(
                    'blueprint_topic_distribution',
                    [
                        'blueprint_id' => $bpId,
                        'topic_id' => $t['topic_id'],
                        'question_count' => $t['question_count']
                    ]
                );
            }

            foreach ($difficulties as $d) {
                Database::insert(
                    'blueprint_difficulty_distribution',
                    [
                        'blueprint_id' => $bpId,
                        'difficulty' => $d['difficulty'],
                        'percentage' => $d['percentage']
                    ]
                );
            }

            Database::commit();
            $transactionStarted = false;

            AuditService::log(
                Auth::id(),
                $existing ? 'blueprint.update' : 'blueprint.create',
                'examination_blueprints',
                $bpId,
                $form['name']
            );

        } catch (\Throwable $e) {
            if ($transactionStarted) {
                try {
                    Database::rollBack();
                } catch (\Throwable $rollbackError) {
                    error_log('[bp-save-rollback] ' . $rollbackError->getMessage());
                }
            }

            error_log('[bp-save] ' . $e->getMessage());

            return [
                ['general' => 'Could not save the blueprint.'],
                $form
            ];
        }

        return [[], $form];
    }

    /**
     * Render blueprint creation/editing form.
     */
    private function renderForm(
        ?array $bp,
        array $errors,
        array $distsInput
    ): void {
        $chapters = \App\Models\Chapter::ordered();

        $units = [];
        $topics = [];

        foreach ($chapters as $c) {
            $chapterUnits = \App\Models\Unit::byChapter(
                (int) $c['id']
            );

            $units[(int) $c['id']] = $chapterUnits;

            foreach ($chapterUnits as $u) {
                $topics[(int) $u['id']] =
                    \App\Models\SyllabusTopic::byUnit(
                        (int) $u['id']
                    );
            }
        }

        $chapterAlloc = [];

        foreach (
            $distsInput['chapters'] ??
            ($distsInput['_dists']['chapters'] ?? []) as $c
        ) {
            $chapterAlloc[(int) $c['chapter_id']] =
                (int) $c['question_count'];
        }

        $unitAlloc = [];

        foreach (
            $distsInput['units'] ??
            ($distsInput['_dists']['units'] ?? []) as $u
        ) {
            $unitAlloc[(int) $u['unit_id']] =
                (int) $u['question_count'];
        }

        $topicAlloc = [];

        foreach (
            $distsInput['topics'] ??
            ($distsInput['_dists']['topics'] ?? []) as $t
        ) {
            $topicAlloc[(int) $t['topic_id']] =
                (int) $t['question_count'];
        }

        $diffPct = [];

        foreach (
            $distsInput['difficulties'] ??
            ($distsInput['_dists']['difficulties'] ?? []) as $d
        ) {
            $diffPct[$d['difficulty']] =
                (float) $d['percentage'];
        }

        view('admin/blueprints/form', [
            'title' => $bp ? 'Edit Blueprint' : 'Create Blueprint',
            'bp' => $bp,
            'errors' => $errors,
            'chapters' => $chapters,
            'unitsByChapter' => $units,
            'topicsByUnit' => $topics,
            'chapterAlloc' => $chapterAlloc,
            'unitAlloc' => $unitAlloc,
            'topicAlloc' => $topicAlloc,
            'diffPct' => $diffPct,
        ], 'layouts/admin.php');
    }
}
