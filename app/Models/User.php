<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class User extends Model
{
    protected string $table = 'users';

    public function findByEmail(string $email): ?array
    {
        return Database::fetchOne("SELECT * FROM {$this->table} WHERE email = ?", [strtolower(trim($email))]);
    }

    public function createWithPassword(array $data, string $password): int
    {
        $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
        $data['email'] = strtolower(trim($data['email']));
        return $this->create($data);
    }

    public function getCompanies(int $userId): array
    {
        return Database::fetchAll(
            "SELECT c.*, cu.role, cu.is_primary, cu.created_at as joined_at
             FROM companies c
             INNER JOIN company_users cu ON cu.company_id = c.id
             WHERE cu.user_id = ? AND cu.status = 'active' AND c.status = 'active'
             ORDER BY cu.is_primary DESC, c.name ASC",
            [$userId]
        );
    }
}
