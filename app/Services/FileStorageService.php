<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Validated, PHP-mediated file storage.
 * Files live in storage/uploads (outside the document root) and are always
 * served through authorized controller endpoints - never direct URLs.
 */
final class FileStorageService
{
    public const MAX_BYTES = 10485760; // practical InfinityFree limit: 10 MB

    /** @return array{ok: bool, error: ?string, path: ?string, mime: ?string, size: ?int} */
    public static function store(array $file, string $subdir, ?int $maxBytes = null): array
    {
        $maxBytes ??= self::MAX_BYTES;
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Upload failed (error code ' . ($file['error'] ?? '-') . ').', 'path' => null, 'mime' => null, 'size' => null];
        }
        if (($file['size'] ?? 0) <= 0) {
            return ['ok' => false, 'error' => 'Empty file.', 'path' => null, 'mime' => null, 'size' => null];
        }
        if ($file['size'] > $maxBytes) {
            return ['ok' => false, 'error' => 'File exceeds the ' . round($maxBytes / 1048576, 1) . ' MB limit. Use an external link for larger documents.', 'path' => null, 'mime' => null, 'size' => null];
        }

        $config = require BASE_PATH . '/config/app.php';
        $originalName = $file['name'] ?? 'upload';
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, $config['allowed_extensions'], true)) {
            return ['ok' => false, 'error' => 'Extension "' . $ext . '" is not allowed.', 'path' => null, 'mime' => null, 'size' => null];
        }

        // MIME validation from actual content
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';
        $allowed = $config['allowed_mimes'][$ext] ?? [];
        if (!in_array($mime, $allowed, true)) {
            return ['ok' => false, 'error' => 'File content (' . $mime . ') does not match its extension.', 'path' => null, 'mime' => null, 'size' => null];
        }

        // Reject embedded PHP in otherwise-valid files
        $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 4096);
        if (stripos($head, '<?php') !== false || stripos($head, '<?=') !== false) {
            return ['ok' => false, 'error' => 'Executable content detected - upload rejected.', 'path' => null, 'mime' => null, 'size' => null];
        }

        $dir = rtrim($config['upload_dir'], '/') . '/' . trim($subdir, '/');
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $name = random_filename($ext);
        $dest = $dir . '/' . $name;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['ok' => false, 'error' => 'Could not save the uploaded file.', 'path' => null, 'mime' => null, 'size' => null];
        }
        @chmod($dest, 0644);

        return ['ok' => true, 'error' => null, 'path' => trim($subdir, '/') . '/' . $name, 'mime' => $mime, 'size' => (int) $file['size'], 'original' => $originalName];
    }

    /** Resolve an upload path inside storage/uploads; blocks directory traversal. */
    public static function absolutePath(string $relativePath): ?string
    {
        $config = require BASE_PATH . '/config/app.php';
        $base = realpath(rtrim($config['upload_dir'], '/'));
        $target = realpath($base . '/' . ltrim($relativePath, '/'));
        if ($base === false || $target === false || !str_starts_with($target, $base)) return null;
        return $target;
    }

    public static function delete(?string $relativePath): void
    {
        if (!$relativePath) return;
        $path = self::absolutePath($relativePath);
        if ($path && is_file($path)) @unlink($path);
    }

    public static function isValidExternalUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
        $scheme = strtolower(parse_url($url, PHP_URL_SCHEME) ?? '');
        return $scheme === 'https';
    }

    public static function detectProvider(string $url): string
    {
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');
        return match (true) {
            str_contains($host, 'drive.google') => 'Google Drive',
            str_contains($host, 'dropbox') => 'Dropbox',
            str_contains($host, 'onedrive') || str_contains($host, '1drv') => 'OneDrive',
            str_contains($host, 'docs.google') => 'Google Docs',
            default => 'External Link',
        };
    }
}
