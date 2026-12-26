<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Services\AuditService;

/**
 * PHP-mediated download endpoint for stored uploads.
 * Both admins and students may download; storage paths are never exposed.
 */
final class FileController
{
    public function noteAttachment(array $params): void
    {
        if (!Auth::check()) { redirect('/login/student'); }
        $id = (int) ($params['id'] ?? 0);
        $att = Database::fetch(
            'SELECT na.*, n.status AS note_status FROM note_attachments na
             JOIN notes n ON n.id = na.note_id WHERE na.id = ?', [$id]);
        if (!$att) { http_response_code(404); exit('File not found.'); }

        // Students may only download attachments of published notes
        if (Auth::isStudent() && $att['note_status'] !== 'published') {
            http_response_code(403); exit('Not authorized.');
        }

        $path = \App\Services\FileStorageService::absolutePath($att['file_path']);
        if (!$path || !is_file($path)) { http_response_code(404); exit('File missing on server.'); }

        Database::insert('notifications', [
            'user_id' => Auth::id(), 'title' => 'Download', 'message' => 'Downloaded attachment #' . $id, 'type' => 'info',
        ]);

        header('Content-Type: ' . $att['mime_type']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename($att['original_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    /** Question images (admin + students during exams). */
    public function questionImage(array $params): void
    {
        if (!Auth::check()) { http_response_code(403); exit('Not authorized.'); }
        $relative = (string) ($params['path'] ?? '');
        $path = \App\Services\FileStorageService::absolutePath('questions/' . basename($relative));
        if (!$path || !is_file($path)) { http_response_code(404); exit('Image not found.'); }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
