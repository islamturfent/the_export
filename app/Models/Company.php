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

    public function findByTaxNumber(string $taxNumber): ?array
    {
        return Database::fetchOne("SELECT * FROM {$this->table} WHERE tax_number = ? AND tax_number != ''", [$taxNumber]);
    }

    public function findDuplicates(string $name, ?string $taxNumber = null, ?string $website = null): array
    {
        $clauses = ["name LIKE ?"];
        $params = ['%' . trim($name) . '%'];

        if (!empty($taxNumber)) {
            $clauses[] = "tax_number = ?";
            $params[] = trim($taxNumber);
        }

        if (!empty($website)) {
            $domain = parse_url($website, PHP_URL_HOST) ?: $website;
            $clauses[] = "website LIKE ?";
            $params[] = '%' . trim($domain) . '%';
        }

        $sql = "SELECT id, name, slug, company_type, country_code, city, tax_number, verification_status FROM {$this->table} WHERE (" . implode(' OR ', $clauses) . ")";
        return Database::fetchAll($sql, $params);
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

    public function updateMemberRole(int $companyId, int $userId, string $role): bool
    {
        Database::query(
            "UPDATE company_users SET role = ? WHERE company_id = ? AND user_id = ?",
            [$role, $companyId, $userId]
        );
        return true;
    }

    public function removeMember(int $companyId, int $userId): bool
    {
        Database::query(
            "DELETE FROM company_users WHERE company_id = ? AND user_id = ?",
            [$companyId, $userId]
        );
        return true;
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
