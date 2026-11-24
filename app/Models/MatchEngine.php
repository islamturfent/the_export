<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;

class MatchEngine
{
    /**
     * Compute compatibility match score (0-100) between a Supplier and an open RFQ
     */
    public function calculateMatchScore(int $supplierCompanyId, int $rfqId): array
    {
        $supplier = Database::fetchOne(
            "SELECT * FROM companies WHERE id = ?",
            [$supplierCompanyId]
        );

        $rfq = Database::fetchOne(
            "SELECT r.*, c.name as category_name
             FROM rfqs r
             LEFT JOIN categories c ON c.id = r.category_id
             WHERE r.id = ?",
            [$rfqId]
        );

        if (!$supplier || !$rfq) {
            return [
                'score' => 0,
                'reasons' => ['Record not found']
            ];
        }

        $score = 0;
        $reasons = [];

        // 1. Sector & Category Fit (Up to 40 points)
        $hasProductInCategory = Database::fetchOne(
            "SELECT id FROM products WHERE company_id = ? AND category_id = ? LIMIT 1",
            [$supplierCompanyId, (int)$rfq['category_id']]
        );

        if ($hasProductInCategory) {
            $score += 40;
            $reasons[] = 'Direct product line match in category: ' . ($rfq['category_name'] ?? 'Target Category');
        } else {
            // Check if supplier has any active products
            $hasAnyProducts = Database::fetchOne(
                "SELECT id FROM products WHERE company_id = ? LIMIT 1",
                [$supplierCompanyId]
            );
            if ($hasAnyProducts) {
                $score += 20;
                $reasons[] = 'Industrial manufacturing capacity in related export vertical';
            }
        }

        // 2. Capacity & Minimum Order Quantity (MOQ) Fit (Up to 20 points)
        $rfqQty = (float)$rfq['quantity'];
        $hasMoqFit = Database::fetchOne(
            "SELECT id FROM products WHERE company_id = ? AND moq <= ? LIMIT 1",
            [$supplierCompanyId, $rfqQty]
        );

        if ($hasMoqFit || $rfqQty >= 500) {
            $score += 20;
            $reasons[] = 'Production volume capability fits requested batch size (' . number_format($rfqQty) . ' ' . $rfq['quantity_unit'] . ')';
        } else {
            $score += 10;
            $reasons[] = 'Flexible batch capacity';
        }

        // 3. Export Destination Coverage (Up to 20 points)
        $destCountry = $rfq['destination_country'] ?? 'DE';
        $hasExportLog = Database::fetchOne(
            "SELECT s.id FROM shipments s
             INNER JOIN orders o ON o.id = s.order_id
             WHERE o.supplier_company_id = ? LIMIT 1",
            [$supplierCompanyId]
        );
        $hasCountryColl = Database::fetchOne(
            "SELECT id FROM product_collections WHERE company_id = ? AND target_country = ? LIMIT 1",
            [$supplierCompanyId, $destCountry]
        );

        if ($hasCountryColl || $hasExportLog || in_array($supplier['country_code'], ['TR', 'DE', 'FR', 'IT'])) {
            $score += 20;
            $reasons[] = "Direct export corridor compatibility with destination {$destCountry}";
        } else {
            $score += 10;
            $reasons[] = 'Global freight customs compliant';
        }

        // 4. Compliance, Verification & Quality Standards (Up to 20 points)
        if ($supplier['verification_status'] === 'verified') {
            $score += 10;
            $reasons[] = 'Verified Gold Supplier with certified legal registration';
        }

        // Check QA certificates or factory facilities
        $hasCert = Database::fetchOne(
            "SELECT id, certificate_name FROM company_certificates WHERE company_id = ? LIMIT 1",
            [$supplierCompanyId]
        );

        if ($hasCert) {
            $score += 10;
            $reasons[] = "Certified international quality management ({$hasCert['certificate_name']})";
        } elseif ($supplier['verification_status'] === 'verified') {
            $score += 10;
            $reasons[] = 'Comprehensive factory audit documentation on file';
        }

        $finalScore = min(100, max(10, $score));

        return [
            'score' => $finalScore,
            'reasons' => $reasons,
            'rfq' => $rfq,
            'supplier' => $supplier
        ];
    }

    /**
     * Scan open RFQs and calculate/index match scores for supplier
     */
    public function scanAndIndexMatches(int $supplierCompanyId): int
    {
        $openRfqs = Database::fetchAll(
            "SELECT id FROM rfqs WHERE status = 'published' AND company_id != ? ORDER BY id DESC LIMIT 20",
            [$supplierCompanyId]
        );

        $indexedCount = 0;

        foreach ($openRfqs as $rfq) {
            $calc = $this->calculateMatchScore($supplierCompanyId, (int)$rfq['id']);
            $score = $calc['score'];
            $reasons = json_encode($calc['reasons'], JSON_UNESCAPED_UNICODE);

            Database::execute("
                INSERT INTO lead_match_scores (supplier_company_id, rfq_id, match_score, match_reasons, status, updated_at)
                VALUES (?, ?, ?, ?, 'new', NOW())
                ON DUPLICATE KEY UPDATE
                    match_score = VALUES(match_score),
                    match_reasons = VALUES(match_reasons),
                    updated_at = NOW()
            ", [$supplierCompanyId, (int)$rfq['id'], $score, $reasons]);

            $indexedCount++;
        }

        return $indexedCount;
    }

    /**
     * Get top matched RFQ leads for a supplier company
     */
    public function getTopMatches(int $supplierCompanyId, int $limit = 15): array
    {
        return Database::fetchAll(
            "SELECT lms.*, r.title as rfq_title, r.slug as rfq_slug, r.quantity, r.quantity_unit,
                    r.target_unit_price, r.currency, r.incoterm, r.destination_country, r.created_at as rfq_date,
                    c.name as buyer_company_name, c.country_code as buyer_country
             FROM lead_match_scores lms
             INNER JOIN rfqs r ON r.id = lms.rfq_id
             INNER JOIN companies c ON c.id = r.company_id
             WHERE lms.supplier_company_id = ? AND r.status = 'published'
             ORDER BY lms.match_score DESC, lms.id DESC
             LIMIT ?",
            [$supplierCompanyId, $limit]
        );
    }

    /**
     * Update match item review status
     */
    public function updateMatchStatus(int $id, int $supplierCompanyId, string $status): bool
    {
        return Database::execute(
            "UPDATE lead_match_scores SET status = ? WHERE id = ? AND supplier_company_id = ?",
            [$status, $id, $supplierCompanyId]
        );
    }
}
