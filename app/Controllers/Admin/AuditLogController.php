<?php
declare(strict_types=1);

namespace App\Controllers\Admin;
use App\Core\Database;

final class AuditLogController
{
    public function index(): void
    {
        [$page, $perPage, $offset] = paginate_params(30);
        $action = trim((string) ($_GET['action'] ?? ''));
        $where = '1=1';
        $params = [];
        if ($action !== '') { $where .= ' AND action LIKE ?'; $params[] = $action . '%'; }
        $total = (int) Database::value("SELECT COUNT(*) FROM audit_logs WHERE $where", $params);
        $logs = Database::fetchAll(
            "SELECT l.*, u.username FROM audit_logs l
             LEFT JOIN users u ON u.id = l.user_id
             WHERE $where ORDER BY l.id DESC LIMIT $perPage OFFSET $offset", $params);
        view('admin/audit/index', [
            'title' => 'Audit Logs', 'logs' => $logs, 'total' => $total,
            'page' => $page, 'perPage' => $perPage, 'action' => $action,
        ], 'layouts/admin.php');
    }
}
