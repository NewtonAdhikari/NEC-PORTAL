<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Services\AuditService;
use App\Services\FileStorageService;

final class QuestionController
{
    public function index(): void
    {
        [$page, $perPage, $offset] = paginate_params(20);
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'chapter_id' => (int) ($_GET['chapter_id'] ?? 0) ?: null,
            'unit_id' => (int) ($_GET['unit_id'] ?? 0) ?: null,
            'topic_id' => (int) ($_GET['topic_id'] ?? 0) ?: null,
            'difficulty' => (string) ($_GET['difficulty'] ?? ''),
            'status' => (string) ($_GET['status'] ?? ''),
        ];
        $total = 0;
        $questions = Question::search($filters, $perPage, $offset, $total);
        $query = http_build_query(array_filter($filters, fn($v) => $v !== null && $v !== ''));

        view('admin/questions/index', [
            'title' => 'Question Bank', 'questions' => $questions, 'total' => $total,
            'page' => $page, 'perPage' => $perPage, 'filters' => $filters, 'query' => $query,
            'chapters' => \App\Models\Chapter::ordered(),
        ], 'layouts/admin.php');
    }

    public function showCreate(): void
    {
        $this->renderForm(null, [], $_GET);
    }

    public function create(): void
    {
        [$data, $errors] = $this->saveFromRequest(null);
        if ($errors) { $this->renderForm($data, $errors, $_POST); return; }
        set_flash('success', 'Question created.');
        redirect('/admin/questions');
    }

    public function showEdit(array $params): void
    {
        $question = Question::withOptions((int) $params['id']);
        if (!$question) { set_flash('error', 'Question not found.'); redirect('/admin/questions'); }
        $this->renderForm($question, [], []);
    }

    public function update(array $params): void
    {
        $id = (int) $params['id'];
        $existing = Question::withOptions($id);
        if (!$existing) { set_flash('error', 'Question not found.'); redirect('/admin/questions'); }
        [$data, $errors] = $this->saveFromRequest($existing);
        if ($errors) { $data['id'] = $id; $this->renderForm($data, $errors, $_POST); return; }
        set_flash('success', 'Question updated.');
        redirect('/admin/questions');
    }

    public function toggleStatus(array $params): void
    {
        $id = (int) $params['id'];
        $q = Question::find($id);
        if ($q) {
            $new = $q['status'] === 'published' ? 'draft' : 'published';
            Database::update('questions', ['status' => $new], 'id = ?', [$id]);
            AuditService::log(Auth::id(), 'question.publish', 'questions', $id, 'New status: ' . $new);
            set_flash('success', 'Question ' . ($new === 'published' ? 'published' : 'unpublished') . '.');
        }
        redirect('/admin/questions');
    }

    public function archive(array $params): void
    {
        Database::update('questions', ['status' => 'archived'], 'id = ?', [(int) $params['id']]);
        AuditService::log(Auth::id(), 'question.archive', 'questions', (int) $params['id'], null);
        set_flash('success', 'Question archived.');
        redirect('/admin/questions');
    }

    public function destroy(array $params): void
    {
        $id = (int) $params['id'];
        // Hard delete only when the question was never used in an attempt
        $used = (int) Database::value('SELECT COUNT(*) FROM examination_questions WHERE question_id = ?', [$id]);
        if ($used > 0) {
            Database::update('questions', ['status' => 'archived'], 'id = ?', [$id]);
            set_flash('success', 'Question was used in past attempts and was archived instead.');
        } else {
            FileStorageService::delete(Database::value('SELECT question_image_path FROM questions WHERE id = ?', [$id]));
            Database::query('DELETE FROM questions WHERE id = ?', [$id]);
            set_flash('success', 'Question deleted.');
        }
        AuditService::log(Auth::id(), 'question.delete', 'questions', $id, null);
        redirect('/admin/questions');
    }

    public function uploadImage(array $params): void
    {
        $id = (int) $params['id'];
        $q = Question::find($id);
        if ($q && !empty($_FILES['image']['name'])) {
            $res = FileStorageService::store($_FILES['image'], 'questions');
            if ($res['ok']) {
                Database::update('questions', ['question_image_path' => $res['path']], 'id = ?', [$id]);
                set_flash('success', 'Image attached to question.');
            } else {
                set_flash('error', $res['error']);
            }
        }
        redirect('/admin/questions/' . $id . '/edit');
    }

    /** @return array{0: array, 1: array<string,string>} */
    private function saveFromRequest(?array $existing): array
    {
        $data = [
            'chapter_id' => (int) ($_POST['chapter_id'] ?? 0),
            'unit_id' => (int) ($_POST['unit_id'] ?? 0) ?: null,
            'topic_id' => (int) ($_POST['topic_id'] ?? 0) ?: null,
            'difficulty' => (string) ($_POST['difficulty'] ?? 'medium'),
            'question_text' => trim((string) ($_POST['question_text'] ?? '')),
            'marks' => (float) ($_POST['marks'] ?? 1),
            'negative_marks' => (float) ($_POST['negative_marks'] ?? 0),
            'explanation' => trim((string) ($_POST['explanation'] ?? '')) ?: null,
            'status' => in_array($_POST['status'] ?? '', ['published', 'draft', 'archived'], true) ? $_POST['status'] : 'draft',
        ];

        $errors = [];
        if ($data['question_text'] === '') $errors['question_text'] = 'Question text is required.';
        if ($data['chapter_id'] <= 0) $errors['chapter_id'] = 'Chapter is required.';
        if (!in_array($data['difficulty'], ['easy', 'medium', 'hard'], true)) $errors['difficulty'] = 'Invalid difficulty.';
        if ($data['marks'] <= 0) $errors['marks'] = 'Marks must be greater than zero.';
        if ($data['negative_marks'] < 0 || $data['negative_marks'] > $data['marks']) $errors['negative_marks'] = 'Negative marks must be between 0 and marks.';

        $options = [];
        $correct = strtolower(trim((string) ($_POST['correct_answer'] ?? '')));
        foreach (['a', 'b', 'c', 'd'] as $k) {
            $text = trim((string) ($_POST['option_' . $k] ?? ''));
            if ($text !== '') $options[$k] = $text;
        }
        if (count($options) < 2) $errors['options'] = 'At least two options are required.';
        if (!in_array($correct, array_keys($options), true)) $errors['correct_answer'] = 'The correct answer must be one of the filled options.';
        if ($data['chapter_id'] && $data['unit_id'] && !Database::value('SELECT id FROM units WHERE id = ? AND chapter_id = ?', [$data['unit_id'], $data['chapter_id']])) {
            $errors['unit_id'] = 'Selected unit does not belong to the selected chapter.';
        }

        if ($errors) return [$data, $errors];

        Database::beginTransaction();
        try {
            if ($existing) {
                Database::update('questions', $data, 'id = ?', [$existing['id']]);
                $qid = (int) $existing['id'];
                Database::query('DELETE FROM question_options WHERE question_id = ?', [$qid]);
            } else {
                $data['created_by'] = Auth::id();
                $qid = Database::insert('questions', $data);
            }
            $order = 0;
            foreach ($options as $key => $text) {
                $order++;
                Database::insert('question_options', [
                    'question_id' => $qid,
                    'option_key' => $key,
                    'option_text' => $text,
                    'display_order' => $order,
                    'is_correct' => $key === $correct ? 1 : 0,
                ]);
            }
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            error_log('[question-save] ' . $e->getMessage());
            $errors['general'] = 'Could not save the question.';
            return [$data, $errors];
        }

        AuditService::log(Auth::id(), $existing ? 'question.update' : 'question.create', 'questions', $qid, mb_substr($data['question_text'], 0, 100));
        return [$data, []];
    }

    private function renderForm(?array $question, array $errors, array $input = []): void
    {
        $chapterId = (int) ($question['chapter_id'] ?? $input['chapter_id'] ?? 0);
        $unitId = (int) ($question['unit_id'] ?? $input['unit_id'] ?? 0);
        $units = $chapterId ? \App\Models\Unit::byChapter($chapterId) : [];
        $topics = $unitId ? \App\Models\SyllabusTopic::byUnit($unitId) : [];
        view('admin/questions/form', [
            'title' => $question ? 'Edit Question' : 'Create Question',
            'question' => $question, 'errors' => $errors,
            'chapters' => \App\Models\Chapter::ordered(),
            'units' => $units, 'topics' => $topics,
            'selectedChapter' => $chapterId, 'selectedUnit' => $unitId,
            'selectedTopic' => (int) ($question['topic_id'] ?? $input['topic_id'] ?? 0),
        ], 'layouts/admin.php');
    }
}
