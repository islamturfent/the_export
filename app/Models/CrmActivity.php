<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class CrmActivity extends Model
{
    protected string $table = 'crm_activities';

    public function getByCustomer(int $customerId, int $companyId): array
    {
        $sql = "SELECT a.*,
                       u.first_name, u.last_name,
                       d.title as deal_title
                FROM {$this->table} a
                INNER JOIN users u ON u.id = a.user_id
                LEFT JOIN crm_deals d ON d.id = a.deal_id
                WHERE a.customer_id = ? AND a.company_id = ?
                ORDER BY a.activity_date DESC";

        return Database::fetchAll($sql, [$customerId, $companyId]);
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (company_id, customer_id, deal_id, user_id, activity_type, summary, details, activity_date, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $now = date('Y-m-d H:i:s');
        Database::execute($sql, [
            $data['company_id'],
            $data['customer_id'],
            $data['deal_id'] ?? null,
            $data['user_id'],
            $data['activity_type'] ?? 'note',
            $data['summary'],
            $data['details'] ?? null,
            $data['activity_date'] ?? $now,
            $now
        ]);

        return (int)Database::getConnection()->lastInsertId();
    }
}
