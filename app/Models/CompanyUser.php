<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class CompanyUser extends Model
{
    protected string $table = 'company_users';

    public function findMembership(int $companyId, int $userId): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE company_id = ? AND user_id = ?",
            [$companyId, $userId]
        );
    }

    public function attachUser(int $companyId, int $userId, string $role = 'member', bool $isPrimary = false): int
    {
        return $this->create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'role' => $role,
            'is_primary' => $isPrimary ? 1 : 0,
            'status' => 'active',
            'permissions' => json_encode(['all' => ($role === 'owner')]),
        ]);
    }
}
