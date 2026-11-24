<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class IntegrationLog extends Model
{
    protected string $table = 'integration_logs';

    public function log(
        int $companyId,
        ?int $apiKeyId,
        string $endpoint,
        string $method,
        int $statusCode,
        ?array $req,
        ?array $res,
        ?string $error = null,
        int $durationMs = 0,
        string $ipAddress = '127.0.0.1'
    ): int {
        $reqJson = $req ? json_encode($req, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
        $resJson = $res ? json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
        $now = date('Y-m-d H:i:s');

        $sql = "INSERT INTO {$this->table} (company_id, api_key_id, endpoint, method, status_code, request_payload, response_payload, error_message, ip_address, duration_ms, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        Database::execute($sql, [
            $companyId,
            $apiKeyId,
            $endpoint,
            $method,
            $statusCode,
            $reqJson,
            $resJson,
            $error,
            $ipAddress,
            $durationMs,
            $now
        ]);

        return (int)Database::getConnection()->lastInsertId();
    }

    public function getByCompany(int $companyId, int $limit = 50): array
    {
        $sql = "SELECT l.*, k.name as key_name, k.api_key
                FROM {$this->table} l
                LEFT JOIN company_api_keys k ON k.id = l.api_key_id
                WHERE l.company_id = ?
                ORDER BY l.id DESC LIMIT {$limit}";

        return Database::fetchAll($sql, [$companyId]);
    }
}
