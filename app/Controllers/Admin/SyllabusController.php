<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Chapter;
use App\Models\Unit;
use App\Models\SyllabusTopic;
use App\Models\SyllabusSubtopic;
use App\Services\AuditService;

/**
 * Unified syllabus hierarchy management:
 * Chapters -> Units -> Topics -> Subtopics.
 * The "type" parameter selects the level being edited.
 */
final class SyllabusController
{
    private const TYPES = ['chapter', 'unit', 'topic', 'subtopic'];

    public function index(): void
    {
        $chapters = Chapter::ordered();
        $units = Database::fetchAll('SELECT u.*, c.title AS chapter_title FROM units u JOIN chapters c ON c.id = u.chapter_id ORDER BY c.display_order, u.display_order');
        $topics = Database::fetchAll('SELECT t.*, u.title AS unit_title FROM syllabus_topics t JOIN units u ON u.id = t.unit_id ORDER BY t.unit_id, t.display_order');
        $subtopics = Database::fetchAll('SELECT s.*, t.title AS topic_title FROM syllabus_subtopics s JOIN syllabus_topics t ON t.id = s.topic_id ORDER BY s.topic_id, s.display_order');
        $qCounts = [];
        foreach (Database::fetchAll("SELECT chapter_id, COUNT(*) c FROM questions WHERE status <> 'archived' GROUP BY chapter_id") as $r) $qCounts[(int) $r['chapter_id']] = (int) $r['c'];
        $nCounts = [];
        foreach (Database::fetchAll("SELECT chapter_id, COUNT(*) c FROM notes WHERE status <> 'archived' GROUP BY chapter_id") as $r) $nCounts[(int) $r['chapter_id']] = (int) $r['c'];

        view('admin/syllabus/index', [
            'title' => 'Syllabus Management', 'chapters' => $chapters, 'units' => $units,
            'topics' => $topics, 'subtopics' => $subtopics, 'qCounts' => $qCounts, 'nCounts' => $nCounts,
            'errors' => [], 'edit' => null,
        ], 'layouts/admin.php');
    }

    // ---------- Create ----------
    public function store(array $params): void
    {
        $type = $params['type'] ?? '';
        if (!in_array($type, self::TYPES, true)) redirect('/admin/syllabus');
        [$data, $errors] = $this->validate($type, $_POST);
        if ($errors) {
            set_flash('error', implode(' ', $errors));
            redirect('/admin/syllabus');
        }
        $table = ['chapter' => 'chapters', 'unit' => 'units', 'topic' => 'syllabus_topics', 'subtopic' => 'syllabus_subtopics'][$type];
        Database::insert($table, $data);
        AuditService::log(Auth::id(), "syllabus.$type.create", $table, null, $data['title'] ?? null);
        set_flash('success', ucfirst($type) . ' created.');
        redirect('/admin/syllabus');
    }

    // ---------- Update ----------
    public function update(array $params): void
    {
        $type = $params['type'] ?? '';
        $id = (int) ($params['id'] ?? 0);
        if (!in_array($type, self::TYPES, true)) redirect('/admin/syllabus');
        [$data, $errors] = $this->validate($type, $_POST);
        if ($errors) {
            set_flash('error', implode(' ', $errors));
            redirect('/admin/syllabus');
        }
        $table = ['chapter' => 'chapters', 'unit' => 'units', 'topic' => 'syllabus_topics', 'subtopic' => 'syllabus_subtopics'][$type];
        Database::update($table, $data, 'id = ?', [$id]);
        AuditService::log(Auth::id(), "syllabus.$type.update", $table, $id, null);
        set_flash('success', ucfirst($type) . ' updated.');
        redirect('/admin/syllabus');
    }

    /** Archive (safe default) or hard delete when empty. */
    public function destroy(array $params): void
    {
        $type = $params['type'] ?? '';
        $id = (int) ($params['id'] ?? 0);
        if (!in_array($type, self::TYPES, true)) redirect('/admin/syllabus');
        $table = ['chapter' => 'chapters', 'unit' => 'units', 'topic' => 'syllabus_topics', 'subtopic' => 'syllabus_subtopics'][$type];
        $childTables = [
            'chapter' => ['units', 'questions', 'notes'],
            'unit' => ['syllabus_topics', 'questions', 'notes'],
            'topic' => ['syllabus_subtopics', 'questions', 'notes'],
            'subtopic' => [],
        ];
        $canDelete = true;
        foreach ($childTables[$type] as $child) {
            if ($type === 'chapter') {
                if (Database::value("SELECT COUNT(*) FROM $child WHERE chapter_id = ?", [$id])) $canDelete = false;
            } elseif ($type === 'unit') {
                if (Database::value("SELECT COUNT(*) FROM $child WHERE unit_id = ?", [$id])) $canDelete = false;
            } elseif ($type === 'topic') {
                if (Database::value("SELECT COUNT(*) FROM $child WHERE topic_id = ?", [$id])) $canDelete = false;
            }
        }
        if ($canDelete) {
            Database::query("DELETE FROM $table WHERE id = ?", [$id]);
            set_flash('success', ucfirst($type) . ' deleted.');
        } else {
            Database::update($table, ['status' => 'archived'], 'id = ?', [$id]);
            set_flash('success', ucfirst($type) . ' has dependent content and was archived instead.');
        }
        AuditService::log(Auth::id(), "syllabus.$type.delete", $table, $id, $canDelete ? 'deleted' : 'archived');
        redirect('/admin/syllabus');
    }

    public function reorder(array $params): void
    {
        $type = $params['type'] ?? '';
        $id = (int) ($params['id'] ?? 0);
        $dir = ($_POST['direction'] ?? 'up') === 'down' ? 'down' : 'up';
        $map = ['chapter' => ['chapters', 'chapter_id'], 'unit' => ['units', 'chapter_id'],
                'topic' => ['syllabus_topics', 'unit_id'], 'subtopic' => ['syllabus_subtopics', 'topic_id']];
        if (!isset($map[$type])) redirect('/admin/syllabus');
        [$table, $parentCol] = $map[$type];
        $row = Database::fetch("SELECT * FROM $table WHERE id = ?", [$id]);
        if (!$row) redirect('/admin/syllabus');

        $sign = $dir === 'up' ? '<' : '>';
        $orderDir = $dir === 'up' ? 'DESC' : 'ASC';
        $parentWhere = $row[$parentCol] !== null ? "$parentCol = " . (int) $row[$parentCol] : "$parentCol IS NULL";
        $swap = Database::fetch(
            "SELECT id FROM $table WHERE $parentWhere AND display_order $sign " . (int) $row['display_order'] . "
             ORDER BY display_order $orderDir, id $orderDir LIMIT 1");
        if ($swap) {
            Database::update($table, ['display_order' => (int) $swap['display_order']], 'id = ?', [$id]);
            Database::update($table, ['display_order' => (int) $row['display_order']], 'id = ?', [$swap['id']]);
        }
        redirect('/admin/syllabus');
    }

    /** Publish / draft toggle. */
    public function toggleStatus(array $params): void
    {
        $type = $params['type'] ?? '';
        $id = (int) ($params['id'] ?? 0);
        $map = ['chapter' => 'chapters', 'unit' => 'units', 'topic' => 'syllabus_topics', 'subtopic' => 'syllabus_subtopics'];
        if (!isset($map[$type])) redirect('/admin/syllabus');
        $row = Database::fetch('SELECT status FROM ' . $map[$type] . ' WHERE id = ?', [$id]);
        if ($row) {
            $new = $row['status'] === 'published' ? 'draft' : 'published';
            Database::update($map[$type], ['status' => $new], 'id = ?', [$id]);
            set_flash('success', ucfirst($type) . ' ' . ($new === 'published' ? 'published' : 'unpublished') . '.');
        }
        redirect('/admin/syllabus');
    }

    /** @return array{0: array, 1: array<string,string>} */
    private function validate(string $type, array $input): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $status = in_array($input['status'] ?? '', ['published', 'draft', 'archived'], true) ? $input['status'] : 'draft';
        $errors = [];
        if ($title === '') $errors['title'] = 'Title is required.';
        if (mb_strlen($title) > 220) $errors['title'] = 'Title is too long.';

        $data = [
            'title' => $title,
            'status' => $status,
            'display_order' => (int) ($input['display_order'] ?? 0),
        ];

        switch ($type) {
            case 'chapter':
                $data['code'] = trim((string) ($input['code'] ?? '')) ?: null;
                $data['description'] = trim((string) ($input['description'] ?? '')) ?: null;
                $data['created_by'] = Auth::id();
                break;
            case 'unit':
                $chapterId = (int) ($input['chapter_id'] ?? 0);
                if (!Database::value('SELECT id FROM chapters WHERE id = ?', [$chapterId])) {
                    $errors['chapter_id'] = 'A valid parent chapter is required.';
                }
                $data['chapter_id'] = $chapterId;
                $data['unit_number'] = trim((string) ($input['unit_number'] ?? '')) ?: null;
                $data['description'] = trim((string) ($input['description'] ?? '')) ?: null;
                break;
            case 'topic':
                $unitId = (int) ($input['unit_id'] ?? 0);
                if (!Database::value('SELECT id FROM units WHERE id = ?', [$unitId])) {
                    $errors['unit_id'] = 'A valid parent unit is required.';
                }
                $data['unit_id'] = $unitId;
                $data['description'] = trim((string) ($input['description'] ?? '')) ?: null;
                break;
            case 'subtopic':
                $topicId = (int) ($input['topic_id'] ?? 0);
                if (!Database::value('SELECT id FROM syllabus_topics WHERE id = ?', [$topicId])) {
                    $errors['topic_id'] = 'A valid parent topic is required.';
                }
                $data['topic_id'] = $topicId;
                break;
        }
        return [$data, $errors];
    }
}
