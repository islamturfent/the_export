<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class CrmTask extends Model
{
    protected string $table = 'crm_tasks';

    public function getByCompany(int $companyId, bool $onlyPending = false): array
    {
        $clauses = ["t.company_id = ?"];
        $params = [$companyId];

        if ($onlyPending) {
            $clauses[] = "t.is_completed = 0";
        }

        $whereSql = implode(' AND ', $clauses);
        $sql = "SELECT t.*,
                       u.first_name as assigned_first_name, u.last_name as assigned_last_name,
                       c.customer_name,
                       d.title as deal_title
                FROM {$this->table} t
                INNER JOIN users u ON u.id = t.assigned_user_id
                LEFT JOIN crm_customers c ON c.id = t.customer_id
                LEFT JOIN crm_deals d ON d.id = t.deal_id
                WHERE {$whereSql}
                ORDER BY t.is_completed ASC, t.due_date ASC";

        return Database::fetchAll($sql, $params);
    }

    public function getByCustomer(int $customerId, int $companyId): array
    {
        $sql = "SELECT t.*,
                       u.first_name as assigned_first_name, u.last_name as assigned_last_name
                FROM {$this->table} t
                INNER JOIN users u ON u.id = t.assigned_user_id
                WHERE t.customer_id = ? AND t.company_id = ?
                ORDER BY t.is_completed ASC, t.due_date ASC";

        return Database::fetchAll($sql, [$customerId, $companyId]);
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (company_id, deal_id, customer_id, assigned_user_id, title, description, due_date, is_completed, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?)";
        $now = date('Y-m-d H:i:s');
        Database::execute($sql, [
            $data['company_id'],
            $data['deal_id'] ?? null,
            $data['customer_id'] ?? null,
            $data['assigned_user_id'],
            $data['title'],
            $data['description'] ?? null,
            $data['due_date'],
            $now
        ]);

        return (int)Database::getConnection()->lastInsertId();
    }

    public function toggleCompleted(int $id, int $companyId): bool
    {
        $task = Database::fetchOne("SELECT is_completed FROM {$this->table} WHERE id = ? AND company_id = ?", [$id, $companyId]);
        if (!$task) {
            return false;
        }

        $newStatus = (int)$task['is_completed'] === 1 ? 0 : 1;
        Database::execute("UPDATE {$this->table} SET is_completed = ? WHERE id = ? AND company_id = ?", [$newStatus, $id, $companyId]);

        return true;
    }
}
