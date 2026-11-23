<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class AuditLog extends Model
{
    protected string $table = 'audit_logs';

    public function record(
        string $action,
        ?int $companyId = null,
        ?int $userId = null,
        ?string $entityType = null,
        ?int $entityId = null,
        array $details = [],
        ?string $ip = null
    ): int {
        return $this->create([
            'action' => $action,
            'company_id' => $companyId,
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => !empty($details) ? json_encode($details) : null,
            'ip_address' => $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
            'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? 'System', 0, 255),
        ]);
    }

    public function getRecentForCompany(int $companyId, int $limit = 10): array
    {
        return Database::fetchAll(
            "SELECT a.*, u.first_name, u.last_name, u.email
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE a.company_id = ?
             ORDER BY a.created_at DESC
             LIMIT {$limit}",
            [$companyId]
        );
    }
}
