<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class ExternalInquiry extends Model
{
    protected string $table = 'external_inquiries';

    public function createInquiry(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (company_id, product_id, source_domain, buyer_name, buyer_email, buyer_phone, buyer_country, quantity, target_price, message, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', ?, ?)";
        $now = date('Y-m-d H:i:s');

        Database::execute($sql, [
            $data['company_id'],
            $data['product_id'] ?? null,
            $data['source_domain'] ?? null,
            $data['buyer_name'],
            $data['buyer_email'],
            $data['buyer_phone'] ?? null,
            $data['buyer_country'] ?? 'DE',
            (int)($data['quantity'] ?? 1),
            isset($data['target_price']) ? (float)$data['target_price'] : null,
            $data['message'],
            $now,
            $now
        ]);

        return (int)Database::getConnection()->lastInsertId();
    }

    public function getByCompany(int $companyId, array $filters = []): array
    {
        $clauses = ["ei.company_id = ?"];
        $params = [$companyId];

        if (!empty($filters['status'])) {
            $clauses[] = "ei.status = ?";
            $params[] = $filters['status'];
        }

        $whereSql = implode(' AND ', $clauses);
        $sql = "SELECT ei.*, p.title as product_title, p.sku as product_sku
                FROM {$this->table} ei
                LEFT JOIN products p ON p.id = ei.product_id
                WHERE {$whereSql}
                ORDER BY ei.id DESC";

        return Database::fetchAll($sql, $params);
    }

    public function findById(int $id, int $companyId): ?array
    {
        $sql = "SELECT ei.*, p.title as product_title, p.sku as product_sku
                FROM {$this->table} ei
                LEFT JOIN products p ON p.id = ei.product_id
                WHERE ei.id = ? AND ei.company_id = ?";

        return Database::fetchOne($sql, [$id, $companyId]);
    }

    public function updateStatus(int $id, int $companyId, string $status): bool
    {
        $valid = ['new', 'contacted', 'converted_to_rfq', 'archived'];
        if (!in_array($status, $valid, true)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        return Database::execute(
            "UPDATE {$this->table} SET status = ?, updated_at = ? WHERE id = ? AND company_id = ?",
            [$status, $now, $id, $companyId]
        );
    }
}
