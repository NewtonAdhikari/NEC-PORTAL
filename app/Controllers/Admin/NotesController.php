<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Models\Note;
use App\Services\AuditService;
use App\Services\FileStorageService;

final class NotesController
{
    public function index(): void
    {
        [$page, $perPage, $offset] = paginate_params(20);
        $search = trim((string) ($_GET['search'] ?? ''));
        $chapterId = (int) ($_GET['chapter_id'] ?? 0);
        $status = (string) ($_GET['status'] ?? '');
        $type = (string) ($_GET['note_type'] ?? '');

        $where = ['1=1'];
        $params = [];
        if ($search !== '') { $where[] = 'n.title LIKE ?'; $params[] = '%' . $search . '%'; }
        if ($chapterId) { $where[] = 'n.chapter_id = ?'; $params[] = $chapterId; }
        if ($status) { $where[] = 'n.status = ?'; $params[] = $status; }
        if ($type) { $where[] = 'n.note_type = ?'; $params[] = $type; }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::value("SELECT COUNT(*) FROM notes n WHERE $whereSql", $params);
        $notes = Database::fetchAll(
            "SELECT n.*, c.title AS chapter_title, u.title AS unit_title,
                    (SELECT COUNT(*) FROM note_attachments na WHERE na.note_id = n.id) AS attachment_count,
                    (SELECT COUNT(*) FROM note_external_links nl WHERE nl.note_id = n.id) AS link_count
             FROM notes n
             LEFT JOIN chapters c ON c.id = n.chapter_id
             LEFT JOIN units u ON u.id = n.unit_id
             WHERE $whereSql ORDER BY n.id DESC LIMIT $perPage OFFSET $offset", $params);

        view('admin/notes/index', [
            'title' => 'Notes Management', 'notes' => $notes, 'total' => $total,
            'page' => $page, 'perPage' => $perPage, 'search' => $search,
            'chapters' => \App\Models\Chapter::ordered(), 'chapterId' => $chapterId,
            'status' => $status, 'type' => $type,
        ], 'layouts/admin.php');
    }

    public function showCreate(): void
    {
        $this->renderForm(null, []);
    }

    public function create(): void
    {
        [$note, $errors] = $this->saveFromRequest(null);
        if ($errors) { $this->renderForm($note, $errors); return; }
        set_flash('success', 'Note created.');
        redirect('/admin/notes');
    }

    public function showEdit(array $params): void
    {
        $note = Note::withJoins((int) $params['id']);
        if (!$note) { set_flash('error', 'Note not found.'); redirect('/admin/notes'); }
        $this->renderForm($note, []);
    }

    public function update(array $params): void
    {
        $id = (int) $params['id'];
        $existing = Note::find($id);
        if (!$existing) { set_flash('error', 'Note not found.'); redirect('/admin/notes'); }
        [$note, $errors] = $this->saveFromRequest($existing);
        if ($errors) { $note['id'] = $id; $this->renderForm($note, $errors); return; }
        set_flash('success', 'Note updated.');
        redirect('/admin/notes');
    }

    public function togglePublish(array $params): void
    {
        $id = (int) $params['id'];
        $note = Note::find($id);
        if ($note) {
            $new = $note['status'] === 'published' ? 'draft' : 'published';
            Database::update('notes', [
                'status' => $new,
                'published_at' => $new === 'published' ? now() : $note['published_at'],
            ], 'id = ?', [$id]);
            AuditService::log(Auth::id(), 'note.publish', 'notes', $id, 'New status: ' . $new);
            set_flash('success', 'Note ' . ($new === 'published' ? 'published' : 'unpublished') . '.');
        }
        redirect('/admin/notes');
    }

    public function destroy(array $params): void
    {
        $id = (int) $params['id'];
        foreach (\App\Models\NoteAttachment::all(['note_id' => $id]) as $att) {
            FileStorageService::delete($att['file_path']);
        }
        Database::query('DELETE FROM notes WHERE id = ?', [$id]);
        AuditService::log(Auth::id(), 'note.delete', 'notes', $id, null);
        set_flash('success', 'Note deleted.');
        redirect('/admin/notes');
    }

    /** Upload a file attachment for an existing note. */
    public function uploadAttachment(array $params): void
    {
        $id = (int) $params['id'];
        $note = Note::find($id);
        if (!$note) { set_flash('error', 'Note not found.'); redirect('/admin/notes'); }
        if (empty($_FILES['attachment']['name'])) {
            set_flash('error', 'Choose a file to upload.');
            redirect('/admin/notes/' . $id . '/edit');
        }
        $result = FileStorageService::store($_FILES['attachment'], 'notes');
        if (!$result['ok']) {
            set_flash('error', $result['error']);
            redirect('/admin/notes/' . $id . '/edit');
        }
        Database::insert('note_attachments', [
            'note_id' => $id,
            'file_path' => $result['path'],
            'original_name' => mb_substr($_FILES['attachment']['name'], 0, 200),
            'mime_type' => $result['mime'],
            'file_size' => $result['size'],
        ]);
        // A note that only has files becomes a "file" note if it was empty
        if ($note['note_type'] === 'written' && trim((string) $note['written_content']) === '') {
            Database::update('notes', ['note_type' => 'file'], 'id = ?', [$id]);
        }
        AuditService::log(Auth::id(), 'note.upload', 'note_attachments', $id, $_FILES['attachment']['name']);
        set_flash('success', 'File uploaded.');
        redirect('/admin/notes/' . $id . '/edit');
    }

    public function deleteAttachment(array $params): void
    {
        $att = \App\Models\NoteAttachment::find((int) $params['id']);
        if ($att) {
            FileStorageService::delete($att['file_path']);
            Database::query('DELETE FROM note_attachments WHERE id = ?', [$att['id']]);
            set_flash('success', 'Attachment deleted.');
        }
        redirect('/admin/notes/' . (int) ($params['note_id'] ?? 0) . '/edit');
    }

    /** Add an external HTTPS resource link. */
    public function addLink(array $params): void
    {
        $id = (int) $params['id'];
        $url = trim((string) ($_POST['url'] ?? ''));
        if (!FileStorageService::isValidExternalUrl($url)) {
            set_flash('error', 'A valid HTTPS URL is required.');
            redirect('/admin/notes/' . $id . '/edit');
        }
        Database::insert('note_external_links', [
            'note_id' => $id, 'url' => mb_substr($url, 0, 500),
            'provider' => FileStorageService::detectProvider($url),
        ]);
        if (Note::find($id)['note_type'] === 'written') {
            Database::update('notes', ['note_type' => 'external'], 'id = ?', [$id]);
        }
        set_flash('success', 'External link added.');
        redirect('/admin/notes/' . $id . '/edit');
    }

    public function deleteLink(array $params): void
    {
        Database::query('DELETE FROM note_external_links WHERE id = ?', [(int) $params['id']]);
        set_flash('success', 'Link removed.');
        redirect('/admin/notes/' . (int) ($params['note_id'] ?? 0) . '/edit');
    }

    /** @return array{0: array, 1: array<string,string>} */
    private function saveFromRequest(?array $existing): array
    {
        $data = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')) ?: null,
            'note_type' => in_array($_POST['note_type'] ?? '', ['external', 'file', 'written'], true) ? $_POST['note_type'] : 'written',
            'written_content' => null,
            'chapter_id' => (int) ($_POST['chapter_id'] ?? 0) ?: null,
            'unit_id' => (int) ($_POST['unit_id'] ?? 0) ?: null,
            'topic_id' => (int) ($_POST['topic_id'] ?? 0) ?: null,
            'status' => in_array($_POST['status'] ?? '', ['published', 'draft', 'archived'], true) ? $_POST['status'] : 'draft',
            'display_order' => (int) ($_POST['display_order'] ?? 0),
        ];

        $errors = [];
        if ($data['title'] === '') $errors['title'] = 'Title is required.';

        // Sanitize written HTML (whitelist-based)
        if ($data['note_type'] === 'written') {
            $html = (string) ($_POST['written_content'] ?? '');
            $data['written_content'] = HtmlSanitizer::sanitize($html);
        }

        // Validate syllabus hierarchy consistency
        if ($data['chapter_id']) {
            if ($data['unit_id'] && !Database::value('SELECT id FROM units WHERE id = ? AND chapter_id = ?', [$data['unit_id'], $data['chapter_id']])) {
                $errors['unit_id'] = 'Selected unit does not belong to the selected chapter.';
            }
            if ($data['topic_id']) {
                $ok = Database::value(
                    'SELECT t.id FROM syllabus_topics t JOIN units u ON u.id = t.unit_id
                     WHERE t.id = ? AND u.id = ?', [$data['topic_id'], $data['unit_id']]);
                if (!$ok) $errors['topic_id'] = 'Selected topic does not belong to the selected unit.';
            }
        } elseif ($data['unit_id'] || $data['topic_id']) {
            $errors['chapter_id'] = 'Select a chapter before choosing a unit/topic.';
        }

        if ($errors) return [$data, $errors];

        if ($existing) {
            $data['published_at'] = ($data['status'] === 'published' && $existing['status'] !== 'published') ? now() : $existing['published_at'];
            Database::update('notes', $data, 'id = ?', [$existing['id']]);
            AuditService::log(Auth::id(), 'note.update', 'notes', (int) $existing['id'], $data['title']);
        } else {
            $data['created_by'] = Auth::id();
            $data['published_at'] = $data['status'] === 'published' ? now() : null;
            $data['id'] = Database::insert('notes', $data);
            AuditService::log(Auth::id(), 'note.create', 'notes', (int) $data['id'], $data['title']);
        }
        return [$data, []];
    }

    private function renderForm(?array $note, array $errors): void
    {
        view('admin/notes/form', [
            'title' => $note ? 'Edit Note' : 'Create Note', 'note' => $note, 'errors' => $errors,
            'chapters' => \App\Models\Chapter::ordered(),
            'attachments' => $note ? \App\Models\NoteAttachment::all(['note_id' => $note['id']]) : [],
            'links' => $note ? \App\Models\NoteExternalLink::all(['note_id' => $note['id']]) : [],
        ], 'layouts/admin.php');
    }
}
