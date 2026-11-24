<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class CrmCustomer extends Model
{
    protected string $table = 'crm_customers';

    public function getByCompany(int $companyId, array $filters = []): array
    {
        $clauses = ["c.company_id = ?"];
        $params = [$companyId];

        if (!empty($filters['status'])) {
            $clauses[] = "c.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['q'])) {
            $clauses[] = "(c.customer_name LIKE ? OR c.contact_person LIKE ? OR c.email LIKE ? OR c.city LIKE ?)";
            $q = '%' . trim($filters['q']) . '%';
            array_push($params, $q, $q, $q, $q);
        }

        $whereSql = implode(' AND ', $clauses);
        $sql = "SELECT c.*,
                       u.first_name as assigned_first_name, u.last_name as assigned_last_name,
                       tc.name as target_company_name, tc.slug as target_company_slug,
                       (SELECT COUNT(*) FROM crm_deals d WHERE d.customer_id = c.id) as deals_count,
                       (SELECT COALESCE(SUM(d.value), 0) FROM crm_deals d WHERE d.customer_id = c.id) as deals_total_value,
                       (SELECT COUNT(*) FROM crm_tasks t WHERE t.customer_id = c.id AND t.is_completed = 0) as pending_tasks_count
                FROM {$this->table} c
                LEFT JOIN users u ON u.id = c.assigned_user_id
                LEFT JOIN companies tc ON tc.id = c.target_company_id
                WHERE {$whereSql}
                ORDER BY c.id DESC";

        return Database::fetchAll($sql, $params);
    }

    public function findById(int $id, int $companyId): ?array
    {
        $sql = "SELECT c.*,
                       u.first_name as assigned_first_name, u.last_name as assigned_last_name,
                       tc.name as target_company_name, tc.slug as target_company_slug
                FROM {$this->table} c
                LEFT JOIN users u ON u.id = c.assigned_user_id
                LEFT JOIN companies tc ON tc.id = c.target_company_id
                WHERE c.id = ? AND c.company_id = ?";

        return Database::fetchOne($sql, [$id, $companyId]);
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (company_id, target_company_id, customer_name, contact_person, email, phone, country_code, city, assigned_user_id, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $now = date('Y-m-d H:i:s');
        Database::execute($sql, [
            $data['company_id'],
            $data['target_company_id'] ?? null,
            $data['customer_name'],
            $data['contact_person'] ?? null,
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['country_code'] ?? 'TR',
            $data['city'] ?? null,
            $data['assigned_user_id'] ?? null,
            $data['status'] ?? 'lead',
            $now,
            $now
        ]);

        return (int)Database::getConnection()->lastInsertId();
    }

    public function updateCustomer(int $id, int $companyId, array $data): bool
    {
        $sql = "UPDATE {$this->table}
                SET target_company_id = ?, customer_name = ?, contact_person = ?, email = ?, phone = ?, country_code = ?, city = ?, assigned_user_id = ?, status = ?, updated_at = ?
                WHERE id = ? AND company_id = ?";
        $now = date('Y-m-d H:i:s');
        Database::execute($sql, [
            $data['target_company_id'] ?? null,
            $data['customer_name'],
            $data['contact_person'] ?? null,
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['country_code'] ?? 'TR',
            $data['city'] ?? null,
            $data['assigned_user_id'] ?? null,
            $data['status'] ?? 'lead',
            $now,
            $id,
            $companyId
        ]);

        return true;
    }
}
