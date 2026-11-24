<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class CrmDeal extends Model
{
    protected string $table = 'crm_deals';

    public const STAGES = [
        'lead' => 'New Lead',
        'contacted' => 'Initial Contact',
        'interested' => 'Interested Buyer',
        'meeting' => 'Meeting / Discovery',
        'quotation' => 'Quotation Sent',
        'negotiation' => 'Commercial Negotiation',
        'won' => 'Contract Won 🎉',
        'lost' => 'Lost / Disqualified'
    ];

    public function getPipelineByStages(int $companyId): array
    {
        $sql = "SELECT d.*,
                       c.customer_name, c.contact_person, c.country_code as customer_country,
                       u.first_name as assigned_first_name, u.last_name as assigned_last_name
                FROM {$this->table} d
                INNER JOIN crm_customers c ON c.id = d.customer_id
                LEFT JOIN users u ON u.id = d.assigned_user_id
                WHERE d.company_id = ?
                ORDER BY d.id DESC";

        $deals = Database::fetchAll($sql, [$companyId]);

        $pipeline = [];
        foreach (array_keys(self::STAGES) as $stageKey) {
            $pipeline[$stageKey] = [
                'label' => self::STAGES[$stageKey],
                'deals' => [],
                'total_value' => 0.0,
                'count' => 0
            ];
        }

        foreach ($deals as $deal) {
            $stage = $deal['stage'];
            if (!isset($pipeline[$stage])) {
                $pipeline[$stage] = [
                    'label' => ucfirst($stage),
                    'deals' => [],
                    'total_value' => 0.0,
                    'count' => 0
                ];
            }
            $pipeline[$stage]['deals'][] = $deal;
            $pipeline[$stage]['total_value'] += (float)$deal['value'];
            $pipeline[$stage]['count']++;
        }

        return $pipeline;
    }

    public function getByCustomer(int $customerId, int $companyId): array
    {
        $sql = "SELECT d.*,
                       u.first_name as assigned_first_name, u.last_name as assigned_last_name
                FROM {$this->table} d
                LEFT JOIN users u ON u.id = d.assigned_user_id
                WHERE d.customer_id = ? AND d.company_id = ?
                ORDER BY d.id DESC";

        return Database::fetchAll($sql, [$customerId, $companyId]);
    }

    public function findById(int $id, int $companyId): ?array
    {
        $sql = "SELECT d.*,
                       c.customer_name, c.contact_person, c.country_code as customer_country,
                       u.first_name as assigned_first_name, u.last_name as assigned_last_name
                FROM {$this->table} d
                INNER JOIN crm_customers c ON c.id = d.customer_id
                LEFT JOIN users u ON u.id = d.assigned_user_id
                WHERE d.id = ? AND d.company_id = ?";

        return Database::fetchOne($sql, [$id, $companyId]);
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (company_id, customer_id, assigned_user_id, title, value, currency, stage, expected_close_date, win_probability, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $now = date('Y-m-d H:i:s');
        Database::execute($sql, [
            $data['company_id'],
            $data['customer_id'],
            $data['assigned_user_id'] ?? null,
            $data['title'],
            (float)($data['value'] ?? 0),
            $data['currency'] ?? 'USD',
            $data['stage'] ?? 'lead',
            $data['expected_close_date'] ?? null,
            (int)($data['win_probability'] ?? 20),
            $now,
            $now
        ]);

        return (int)Database::getConnection()->lastInsertId();
    }

    public function updateStage(int $id, int $companyId, string $stage, ?string $lostReason = null): bool
    {
        if (!array_key_exists($stage, self::STAGES)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $sql = "UPDATE {$this->table}
                SET stage = ?, lost_reason = ?, updated_at = ?
                WHERE id = ? AND company_id = ?";

        Database::execute($sql, [$stage, $lostReason, $now, $id, $companyId]);
        return true;
    }
}
