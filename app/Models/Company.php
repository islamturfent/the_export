<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Company extends Model
{
    protected string $table = 'companies';

    public function findBySlug(string $slug): ?array
    {
        return Database::fetchOne("SELECT * FROM {$this->table} WHERE slug = ?", [$slug]);
    }

    public function getMembers(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, cu.role, cu.status, cu.created_at
             FROM users u
             INNER JOIN company_users cu ON cu.user_id = u.id
             WHERE cu.company_id = ?
             ORDER BY cu.role = 'owner' DESC, u.first_name ASC",
            [$companyId]
        );
    }

    public function createSlug(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        $original = $slug;
        $i = 1;

        while ($this->findBySlug($slug)) {
            $slug = "{$original}-{$i}";
            $i++;
        }

        return $slug;
    }
}
