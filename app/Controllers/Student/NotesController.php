<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Note;

final class NotesController
{
    /** Searchable, filterable resource library (published notes only). */
    public function index(): void
    {
        [$page, $perPage, $offset] = paginate_params(12);
        $search = trim((string) ($_GET['search'] ?? ''));
        $chapterId = (int) ($_GET['chapter_id'] ?? 0);
        $unitId = (int) ($_GET['unit_id'] ?? 0);
        $topicId = (int) ($_GET['topic_id'] ?? 0);
        $type = (string) ($_GET['note_type'] ?? '');
        $sort = ($_GET['sort'] ?? 'newest') === 'title' ? 'title' : 'newest';

        $where = ["n.status = 'published'"];
        $params = [];
        if ($search !== '') { $where[] = '(n.title LIKE ? OR n.description LIKE ?)'; $params[] = '%' . $search . '%'; $params[] = '%' . $search . '%'; }
        if ($chapterId) { $where[] = 'n.chapter_id = ?'; $params[] = $chapterId; }
        if ($unitId) { $where[] = 'n.unit_id = ?'; $params[] = $unitId; }
        if ($topicId) { $where[] = 'n.topic_id = ?'; $params[] = $topicId; }
        if ($type) { $where[] = 'n.note_type = ?'; $params[] = $type; }
        $whereSql = implode(' AND ', $where);
        $order = $sort === 'title' ? 'n.title ASC' : 'n.updated_at DESC';

        $total = (int) Database::value("SELECT COUNT(*) FROM notes n WHERE $whereSql", $params);
        $notes = Database::fetchAll(
            "SELECT n.*, c.title AS chapter_title, u.title AS unit_title,
                    (SELECT COUNT(*) FROM note_attachments na WHERE na.note_id = n.id) AS attachment_count,
                    (SELECT COUNT(*) FROM note_external_links nl WHERE nl.note_id = n.id) AS link_count
             FROM notes n
             LEFT JOIN chapters c ON c.id = n.chapter_id
             LEFT JOIN units u ON u.id = n.unit_id
             WHERE $whereSql ORDER BY $order LIMIT $perPage OFFSET $offset", $params);

        $chapters = \App\Models\Chapter::ordered('published');
        $units = $chapterId ? \App\Models\Unit::byChapter($chapterId, 'published') : [];

        view('student/notes/index', [
            'title' => 'Notes Library', 'notes' => $notes, 'total' => $total,
            'page' => $page, 'perPage' => $perPage, 'search' => $search,
            'chapterId' => $chapterId, 'unitId' => $unitId, 'topicId' => $topicId, 'type' => $type,
            'sort' => $sort, 'chapters' => $chapters, 'units' => $units,
        ], 'layouts/student.php');
    }

    /** Note detail: written content, attachments (PDF/image/word), external links. */
    public function show(array $params): void
    {
        $id = (int) $params['id'];
        $note = Note::withJoins($id);
        if (!$note || $note['status'] !== 'published') { set_flash('error', 'Note not found.'); redirect('/student/notes'); }

        $attachments = Database::fetchAll('SELECT * FROM note_attachments WHERE note_id = ?', [$id]);
        $links = Database::fetchAll('SELECT * FROM note_external_links WHERE note_id = ?', [$id]);
        view('student/notes/show', [
            'title' => $note['title'], 'note' => $note, 'attachments' => $attachments, 'links' => $links,
        ], 'layouts/student.php');
    }
}
