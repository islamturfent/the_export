<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Order extends Model
{
    protected string $table = 'orders';

    public function generateOrderNumber(): string
    {
        $year = date('Y');
        $random = strtoupper(bin2hex(random_bytes(3)));
        return "ORD-{$year}-{$random}";
    }

    public function createOrder(array $orderData, array $items = [], array $milestones = []): int
    {
        if (empty($orderData['order_number'])) {
            $orderData['order_number'] = $this->generateOrderNumber();
        }

        Database::execute(
            "INSERT INTO {$this->table} (
                order_number, buyer_company_id, supplier_company_id, created_by,
                rfq_id, quotation_id, total_amount, currency, incoterm, payment_terms,
                production_start_date, target_completion_date, destination_country, destination_port,
                notes, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $orderData['order_number'],
                $orderData['buyer_company_id'],
                $orderData['supplier_company_id'],
                $orderData['created_by'],
                $orderData['rfq_id'] ?? null,
                $orderData['quotation_id'] ?? null,
                $orderData['total_amount'] ?? 0.00,
                $orderData['currency'] ?? 'USD',
                $orderData['incoterm'] ?? 'FOB',
                $orderData['payment_terms'] ?? '30_advance_70_bl',
                $orderData['production_start_date'] ?? null,
                $orderData['target_completion_date'] ?? null,
                strtoupper($orderData['destination_country'] ?? 'GLOBAL'),
                $orderData['destination_port'] ?? null,
                $orderData['notes'] ?? null,
                $orderData['status'] ?? 'confirmed'
            ]
        );

        $orderId = (int)Database::lastInsertId();

        // 1. Insert Order Items
        if (!empty($items)) {
            $stmt = Database::getConnection()->prepare(
                "INSERT INTO order_items (order_id, product_id, title, sku, hs_code, quantity, unit, unit_price, total_price, specifications)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($items as $item) {
                $stmt->execute([
                    $orderId,
                    $item['product_id'] ?? null,
                    $item['title'],
                    $item['sku'] ?? null,
                    $item['hs_code'] ?? null,
                    $item['quantity'] ?? 1,
                    $item['unit'] ?? 'pieces',
                    $item['unit_price'] ?? 0.00,
                    $item['total_price'] ?? 0.00,
                    isset($item['specifications']) ? (is_array($item['specifications']) ? json_encode($item['specifications']) : $item['specifications']) : null
                ]);
            }
        }

        // 2. Default or Custom Milestones
        if (empty($milestones)) {
            // Default 30% Advance Downpayment + 70% Balance before B/L release
            $total = (float)($orderData['total_amount'] ?? 0.00);
            $curr = $orderData['currency'] ?? 'USD';

            $milestones = [
                [
                    'title' => '30% Advance Down Payment (Order Confirmation)',
                    'percentage' => 30.00,
                    'amount' => round($total * 0.30, 2),
                    'currency' => $curr,
                    'status' => 'pending'
                ],
                [
                    'title' => '70% Final Balance Payment (Against Copy of B/L)',
                    'percentage' => 70.00,
                    'amount' => round($total * 0.70, 2),
                    'currency' => $curr,
                    'status' => 'pending'
                ]
            ];
        }

        $mStmt = Database::getConnection()->prepare(
            "INSERT INTO order_milestones (order_id, title, percentage, amount, currency, due_date, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        foreach ($milestones as $m) {
            $mStmt->execute([
                $orderId,
                $m['title'],
                $m['percentage'],
                $m['amount'],
                $m['currency'] ?? $orderData['currency'] ?? 'USD',
                $m['due_date'] ?? null,
                $m['status'] ?? 'pending'
            ]);
        }

        return $orderId;
    }

    public function getByCompany(int $companyId, string $role = 'all'): array
    {
        $sql = "SELECT o.*, 
                       buyer.name as buyer_name, buyer.country_code as buyer_country,
                       supplier.name as supplier_name, supplier.country_code as supplier_country,
                       (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count,
                       (SELECT COUNT(*) FROM shipments WHERE order_id = o.id) as shipment_count,
                       (SELECT COUNT(*) FROM quality_inspections WHERE order_id = o.id) as inspection_count
                FROM {$this->table} o
                INNER JOIN companies buyer ON buyer.id = o.buyer_company_id
                INNER JOIN companies supplier ON supplier.id = o.supplier_company_id";

        if ($role === 'buyer') {
            $sql .= " WHERE o.buyer_company_id = ? ORDER BY o.id DESC";
            return Database::fetchAll($sql, [$companyId]);
        } elseif ($role === 'supplier') {
            $sql .= " WHERE o.supplier_company_id = ? ORDER BY o.id DESC";
            return Database::fetchAll($sql, [$companyId]);
        } else {
            $sql .= " WHERE o.buyer_company_id = ? OR o.supplier_company_id = ? ORDER BY o.id DESC";
            return Database::fetchAll($sql, [$companyId, $companyId]);
        }
    }

    public function findById(int $id, int $companyId = 0): ?array
    {
        $sql = "SELECT o.*, 
                       buyer.name as buyer_name, buyer.slug as buyer_slug, buyer.country_code as buyer_country,
                       buyer.city as buyer_city, buyer.address as buyer_address, buyer.tax_number as buyer_tax,
                       supplier.name as supplier_name, supplier.slug as supplier_slug, supplier.country_code as supplier_country,
                       supplier.city as supplier_city, supplier.address as supplier_address, supplier.tax_number as supplier_tax,
                       supplier.logo_url as supplier_logo,
                       u.first_name, u.last_name, u.email as creator_email
                FROM {$this->table} o
                INNER JOIN companies buyer ON buyer.id = o.buyer_company_id
                INNER JOIN companies supplier ON supplier.id = o.supplier_company_id
                INNER JOIN users u ON u.id = o.created_by
                WHERE o.id = ?";
        $params = [$id];

        if ($companyId > 0) {
            $sql .= " AND (o.buyer_company_id = ? OR o.supplier_company_id = ?)";
            $params[] = $companyId;
            $params[] = $companyId;
        }

        return Database::fetchOne($sql, $params);
    }

    public function getItems(int $orderId): array
    {
        return Database::fetchAll(
            "SELECT oi.*, p.slug as product_slug, p.image_url as product_image
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.id ASC",
            [$orderId]
        );
    }

    public function getMilestones(int $orderId): array
    {
        return Database::fetchAll(
            "SELECT * FROM order_milestones WHERE order_id = ? ORDER BY id ASC",
            [$orderId]
        );
    }

    public function updateStatus(int $id, int $companyId, string $status): bool
    {
        return Database::execute(
            "UPDATE {$this->table} SET `status` = ? WHERE id = ? AND (buyer_company_id = ? OR supplier_company_id = ?)",
            [$status, $id, $companyId, $companyId]
        );
    }

    public function updateMilestoneStatus(int $milestoneId, int $orderId, string $status, ?string $refDoc = null): bool
    {
        $sql = "UPDATE order_milestones SET `status` = ?";
        $params = [$status];

        if ($status === 'paid' || $status === 'verified') {
            $sql .= ", `paid_at` = NOW()";
        }
        if (!empty($refDoc)) {
            $sql .= ", `reference_doc` = ?";
            $params[] = $refDoc;
        }

        $sql .= " WHERE id = ? AND order_id = ?";
        $params[] = $milestoneId;
        $params[] = $orderId;

        return Database::execute($sql, $params);
    }

    public function convertFromQuotation(int $quotationId, int $buyerCompanyId, int $userId): int
    {
        $quote = Database::fetchOne(
            "SELECT q.*, r.title as rfq_title, r.target_country, r.incoterm as rfq_incoterm
             FROM quotations q
             INNER JOIN rfqs r ON r.id = q.rfq_id
             WHERE q.id = ? AND r.company_id = ?",
            [$quotationId, $buyerCompanyId]
        );

        if (!$quote) {
            throw new \RuntimeException("Valid accepted quotation not found for this buyer.");
        }

        $totalAmount = (float)$quote['unit_price'] * (int)$quote['quantity'];

        $orderData = [
            'buyer_company_id' => $buyerCompanyId,
            'supplier_company_id' => (int)$quote['company_id'],
            'created_by' => $userId,
            'rfq_id' => (int)$quote['rfq_id'],
            'quotation_id' => (int)$quote['id'],
            'total_amount' => $totalAmount,
            'currency' => $quote['currency'] ?? 'USD',
            'incoterm' => $quote['incoterm'] ?? $quote['rfq_incoterm'] ?? 'FOB',
            'payment_terms' => $quote['payment_terms'] ?? '30_advance_70_bl',
            'destination_country' => $quote['target_country'] ?? 'GLOBAL',
            'notes' => "Converted from Quotation #{$quote['id']} for RFQ '{$quote['rfq_title']}'",
            'status' => 'confirmed'
        ];

        $items = [
            [
                'title' => $quote['rfq_title'],
                'quantity' => (int)$quote['quantity'],
                'unit' => 'pieces',
                'unit_price' => (float)$quote['unit_price'],
                'total_price' => $totalAmount,
                'specifications' => [
                    'lead_time_days' => $quote['lead_time_days'] ?? 30,
                    'notes' => $quote['notes'] ?? ''
                ]
            ]
        ];

        return $this->createOrder($orderData, $items);
    }
}
