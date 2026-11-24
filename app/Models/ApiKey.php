<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class ApiKey extends Model
{
    protected string $table = 'company_api_keys';

    public function generateKey(int $companyId, string $name, array $permissions): array
    {
        $rawKey = 'exp_live_' . bin2hex(random_bytes(16));
        $rawSecret = 'sec_' . bin2hex(random_bytes(24));
        $secretHash = password_hash($rawSecret, PASSWORD_BCRYPT);
        $permissionsJson = json_encode($permissions);
        $now = date('Y-m-d H:i:s');

        $sql = "INSERT INTO {$this->table} (company_id, name, api_key, api_secret_hash, permissions, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, 1, ?)";
        Database::execute($sql, [$companyId, $name, $rawKey, $secretHash, $permissionsJson, $now]);

        $id = (int)Database::getConnection()->lastInsertId();

        return [
            'id' => $id,
            'company_id' => $companyId,
            'name' => $name,
            'api_key' => $rawKey,
            'api_secret' => $rawSecret, // Show once on creation
            'permissions' => $permissions
        ];
    }

    public function getByCompany(int $companyId): array
    {
        $sql = "SELECT id, company_id, name, api_key, permissions, is_active, last_used_at, created_at
                FROM {$this->table}
                WHERE company_id = ?
                ORDER BY id DESC";

        $keys = Database::fetchAll($sql, [$companyId]);
        foreach ($keys as &$k) {
            $k['permissions_array'] = !empty($k['permissions']) ? (array)json_decode((string)$k['permissions'], true) : [];
        }

        return $keys;
    }

    public function authenticate(string $apiKey, ?string $apiSecret = null): ?array
    {
        $sql = "SELECT k.*, c.name as company_name, c.company_type, c.status as company_status
                FROM {$this->table} k
                INNER JOIN companies c ON c.id = k.company_id
                WHERE k.api_key = ? AND k.is_active = 1 AND c.status = 'active'";

        $keyRecord = Database::fetchOne($sql, [$apiKey]);
        if (!$keyRecord) {
            return null;
        }

        if ($apiSecret !== null && !empty($keyRecord['api_secret_hash'])) {
            if (!password_verify($apiSecret, $keyRecord['api_secret_hash'])) {
                return null;
            }
        }

        $this->recordUsage((int)$keyRecord['id']);
        $keyRecord['permissions_array'] = !empty($keyRecord['permissions']) ? (array)json_decode((string)$keyRecord['permissions'], true) : [];

        return $keyRecord;
    }

    public function recordUsage(int $id): void
    {
        $now = date('Y-m-d H:i:s');
        Database::execute("UPDATE {$this->table} SET last_used_at = ? WHERE id = ?", [$now, $id]);
    }

    public function revoke(int $id, int $companyId): bool
    {
        return Database::execute("UPDATE {$this->table} SET is_active = 0 WHERE id = ? AND company_id = ?", [$id, $companyId]);
    }
}
