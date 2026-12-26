<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class AuditService
{
    public static function log(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
    {
        try {
            Database::insert('audit_logs', [
                'user_id'     => $userId,
                'action'      => mb_substr($action, 0, 120),
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'details'     => $details !== null ? mb_substr($details, 0, 5000) : null,
                'ip_address'  => client_ip(),
            ]);
        } catch (\Throwable $e) {
            // Never let audit failures break the request; log to file instead.
            error_log('[audit] ' . $e->getMessage());
        }
    }
}
