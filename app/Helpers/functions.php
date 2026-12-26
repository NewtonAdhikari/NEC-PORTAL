<?php
declare(strict_types=1);

use App\Core\View;
use App\Core\Router;
use App\Core\Session;

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function view(string $view, array $data = [], ?string $layout = null): void
{
    View::render($view, $data, $layout);
}

function url(string $path = ''): string
{
    $path = '/' . ltrim($path, '/');
    $config = require BASE_PATH . '/config/app.php';
    if (!empty($config['base_url'])) {
        return rtrim($config['base_url'], '/') . $path;
    }
    // Auto-detect: path of the directory containing index.php
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $base = rtrim(str_replace('\\', '', dirname($script)), '/');
    return $base . $path;
}

function asset(string $path): string
{
    return url('/assets/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function csrf_field(): string
{
    return App\Core\Csrf::field();
}

function verify_csrf(): void
{
    if (!App\Core\Csrf::verify()) {
        json_response(['ok' => false, 'error' => 'Invalid or missing CSRF token.'], 419);
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flash(): array
{
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

function old(string $key, mixed $default = ''): mixed
{
    $old = $_SESSION['old'] ?? [];
    return $old[$key] ?? $default;
}

function set_old(array $data): void
{
    $_SESSION['old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

/** Pagination helper: returns [page, perPage, offset]. */
function paginate_params(int $perPage = 20, int $defaultPage = 1): array
{
    $page = max(1, (int) ($_GET['page'] ?? $defaultPage));
    return [$page, $perPage, ($page - 1) * $perPage];
}

function paginate_links(int $total, int $page, int $perPage, string $baseQuery = ''): string
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    if ($pages <= 1) return '';
    $html = '<nav class="pagination"><span class="pagination-info">Page ' . $page . ' of ' . $pages . '</span><div class="pagination-btns">';
    $sep = str_contains($baseQuery, '?') ? '&' : '?';
    if ($page > 1) {
        $html .= '<a class="btn btn-outline btn-sm" href="' . e(url(Router::currentPath())) . $sep . $baseQuery . ($baseQuery ? '&' : '') . 'page=' . ($page - 1) . '">&laquo; Prev</a>';
    }
    if ($page < $pages) {
        $html .= '<a class="btn btn-outline btn-sm" href="' . e(url(Router::currentPath())) . $sep . $baseQuery . ($baseQuery ? '&' : '') . 'page=' . ($page + 1) . '">Next &raquo;</a>';
    }
    $html .= '</div></nav>';
    return $html;
}

function status_badge(string $status): string
{
    $map = [
        'published' => 'success', 'active' => 'success', 'graded' => 'success',
        'draft' => 'secondary', 'scheduled' => 'info', 'in_progress' => 'info',
        'archived' => 'muted', 'inactive' => 'muted', 'closed' => 'muted',
        'submitted' => 'warning', 'auto_finalized' => 'warning', 'pending' => 'warning', 'validated' => 'warning',
        'imported' => 'success', 'failed' => 'danger', 'passed' => 'success', 'easy' => 'success',
        'medium' => 'warning', 'hard' => 'danger', 'failed_attempt' => 'danger',
    ];
    $cls = $map[$status] ?? 'secondary';
    return '<span class="badge badge-' . $cls . '">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

function difficulty_badge(string $d): string
{
    return status_badge($d);
}

/** Human-readable file size. */
function human_size(int $bytes): string
{
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}

function nec_setting(string $key, string $default = ''): string
{
    static $settings = null;
    if ($settings === null) $settings = App\Models\Setting::all();
    return $settings[$key] ?? $default;
}

/** Secure random filename with extension validation. */
function random_filename(string $ext): string
{
    return date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . strtolower(preg_replace('/[^a-z0-9]/i', '', $ext));
}

/** Inline SVG emblem for NEC PREP (original artwork: book + gear + Himalayas). */
function nec_emblem(int $size = 44): string
{
    return <<<SVG
<svg class="emblem" width="{$size}" height="{$size}" viewBox="0 0 64 64" aria-hidden="true">
  <circle cx="32" cy="32" r="30" fill="#FBF3E5" stroke="#D5AA43" stroke-width="2"/>
  <path d="M8 44 L20 26 L28 36 L36 22 L44 32 L52 24 L58 44 Z" fill="#861426" opacity="0.85"/>
  <path d="M12 50 C24 46 40 46 52 50 L52 54 C40 50 24 50 12 54 Z" fill="#D5AA43"/>
  <path d="M18 14 C24 11 28 11 32 14 C36 11 40 11 46 14 L46 28 C40 25 36 25 32 28 C28 25 24 25 18 28 Z" fill="#A51F2D"/>
  <line x1="32" y1="14" x2="32" y2="28" stroke="#FBF3E5" stroke-width="1.6"/>
  <circle cx="32" cy="38" r="7" fill="none" stroke="#D5AA43" stroke-width="2"/>
  <path d="M32 29 v-3 M32 47 v-3 M23 38 h-3 M41 38 h3 M26 32 l-2 -2 M38 44 l2 2 M38 32 l2 -2 M26 44 l-2 2" stroke="#D5AA43" stroke-width="2"/>
</svg>
SVG;
}
