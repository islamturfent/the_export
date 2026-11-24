<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class SampleRequest extends Model
{
    protected string $table = 'sample_requests';

    public function generateSampleNumber(): string
    {
        $year = date('Y');
        $random = strtoupper(bin2hex(random_bytes(3)));
        return "SMP-{$year}-{$random}";
    }

    public function createSampleRequest(array $data): int
    {
        if (empty($data['sample_number'])) {
            $data['sample_number'] = $this->generateSampleNumber();
        }

        Database::execute(
            "INSERT INTO {$this->table} (
                sample_number, buyer_company_id, supplier_company_id, product_id, requested_by,
                quantity, unit, custom_specifications, shipping_address, country_code,
                cost_type, sample_fee, currency, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['sample_number'],
                $data['buyer_company_id'],
                $data['supplier_company_id'],
                $data['product_id'],
                $data['requested_by'],
                $data['quantity'] ?? 1,
                $data['unit'] ?? 'pieces',
                $data['custom_specifications'] ?? null,
                $data['shipping_address'],
                strtoupper($data['country_code'] ?? 'GLOBAL'),
                $data['cost_type'] ?? 'buyer_pays_courier',
                $data['sample_fee'] ?? 0.00,
                $data['currency'] ?? 'USD',
                $data['status'] ?? 'requested'
            ]
        );

        return (int)Database::lastInsertId();
    }

    public function getByCompany(int $companyId, string $role = 'all'): array
    {
        $sql = "SELECT sr.*, 
                       p.title as product_title, p.slug as product_slug, p.sku as product_sku, p.image_url as product_image,
                       buyer.name as buyer_name, buyer.country_code as buyer_country,
                       supplier.name as supplier_name, supplier.country_code as supplier_country
                FROM {$this->table} sr
                INNER JOIN products p ON p.id = sr.product_id
                INNER JOIN companies buyer ON buyer.id = sr.buyer_company_id
                INNER JOIN companies supplier ON supplier.id = sr.supplier_company_id";

        if ($role === 'buyer') {
            $sql .= " WHERE sr.buyer_company_id = ? ORDER BY sr.id DESC";
            return Database::fetchAll($sql, [$companyId]);
        } elseif ($role === 'supplier') {
            $sql .= " WHERE sr.supplier_company_id = ? ORDER BY sr.id DESC";
            return Database::fetchAll($sql, [$companyId]);
        } else {
            $sql .= " WHERE sr.buyer_company_id = ? OR sr.supplier_company_id = ? ORDER BY sr.id DESC";
            return Database::fetchAll($sql, [$companyId, $companyId]);
        }
    }

    public function findById(int $id, int $companyId = 0): ?array
    {
        $sql = "SELECT sr.*, 
                       p.title as product_title, p.slug as product_slug, p.sku as product_sku, p.image_url as product_image,
                       p.base_price, p.currency as product_currency,
                       buyer.name as buyer_name, buyer.slug as buyer_slug, buyer.country_code as buyer_country,
                       supplier.name as supplier_name, supplier.slug as supplier_slug, supplier.country_code as supplier_country,
                       u.first_name, u.last_name, u.email as requester_email
                FROM {$this->table} sr
                INNER JOIN products p ON p.id = sr.product_id
                INNER JOIN companies buyer ON buyer.id = sr.buyer_company_id
                INNER JOIN companies supplier ON supplier.id = sr.supplier_company_id
                INNER JOIN users u ON u.id = sr.requested_by
                WHERE sr.id = ?";
        $params = [$id];

        if ($companyId > 0) {
            $sql .= " AND (sr.buyer_company_id = ? OR sr.supplier_company_id = ?)";
            $params[] = $companyId;
            $params[] = $companyId;
        }

        return Database::fetchOne($sql, $params);
    }

    public function updateStatus(int $id, int $companyId, string $status, array $extra = []): bool
    {
        $fields = ["`status` = ?"];
        $params = [$status];

        if (!empty($extra['courier_name'])) {
            $fields[] = "`courier_name` = ?";
            $params[] = $extra['courier_name'];
        }
        if (!empty($extra['tracking_number'])) {
            $fields[] = "`tracking_number` = ?";
            $params[] = $extra['tracking_number'];
        }
        if ($status === 'shipped') {
            $fields[] = "`shipped_at` = NOW()";
        } elseif ($status === 'delivered') {
            $fields[] = "`delivered_at` = NOW()";
        }

        $params[] = $id;
        $params[] = $companyId;
        $params[] = $companyId;

        return Database::execute(
            "UPDATE {$this->table} SET " . implode(', ', $fields) . " 
             WHERE id = ? AND (supplier_company_id = ? OR buyer_company_id = ?)",
            $params
        );
    }

    public function evaluateSample(int $id, int $buyerCompanyId, string $result, string $feedback): bool
    {
        return Database::execute(
            "UPDATE {$this->table} 
             SET `status` = 'evaluated', `evaluation_result` = ?, `evaluation_feedback` = ?, `evaluated_at` = NOW()
             WHERE id = ? AND buyer_company_id = ?",
            [$result, $feedback, $id, $buyerCompanyId]
        );
    }
}
