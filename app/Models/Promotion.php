<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;

class Promotion
{
    /**
     * Get all promotion campaigns for a company
     */
    public function getByCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT fp.*, p.title as product_title, p.slug as product_slug, p.image_url
             FROM featured_promotions fp
             LEFT JOIN products p ON p.id = fp.product_id
             WHERE fp.company_id = ?
             ORDER BY fp.id DESC",
            [$companyId]
        );
    }

    /**
     * Create a new sponsored campaign
     */
    public function createCampaign(array $data): int
    {
        return Database::insert('featured_promotions', [
            'company_id' => (int)$data['company_id'],
            'product_id' => !empty($data['product_id']) ? (int)$data['product_id'] : null,
            'campaign_name' => trim((string)$data['campaign_name']),
            'placement_type' => $data['placement_type'] ?? 'search_sponsored',
            'budget' => max(10.0, (float)($data['budget'] ?? 100.0)),
            'spent' => 0.00,
            'impressions' => 0,
            'clicks' => 0,
            'start_date' => $data['start_date'] ?? date('Y-m-d'),
            'end_date' => $data['end_date'] ?? date('Y-m-d', strtotime('+30 days')),
            'status' => 'active'
        ]);
    }

    /**
     * Record impression and update budget spent incrementally
     */
    public function recordImpression(int $promotionId): void
    {
        Database::execute(
            "UPDATE featured_promotions 
             SET impressions = impressions + 1, spent = LEAST(budget, spent + 0.02)
             WHERE id = ? AND status = 'active'",
            [$promotionId]
        );
    }

    /**
     * Record click
     */
    public function recordClick(int $promotionId): void
    {
        Database::execute(
            "UPDATE featured_promotions 
             SET clicks = clicks + 1, spent = LEAST(budget, spent + 0.50)
             WHERE id = ? AND status = 'active'",
            [$promotionId]
        );
    }

    /**
     * Get active campaigns for a specific placement
     */
    public function getActivePromotions(string $placementType): array
    {
        return Database::fetchAll(
            "SELECT fp.*, p.title as product_title, p.slug as product_slug, p.image_url,
                    p.base_price, p.currency, c.name as company_name, c.country_code
             FROM featured_promotions fp
             INNER JOIN companies c ON c.id = fp.company_id
             LEFT JOIN products p ON p.id = fp.product_id
             WHERE fp.placement_type = ? AND fp.status = 'active'
               AND fp.spent < fp.budget
               AND CURDATE() BETWEEN fp.start_date AND fp.end_date
             ORDER BY RAND()
             LIMIT 6",
            [$placementType]
        );
    }

    /**
     * Toggle campaign active/paused
     */
    public function toggleStatus(int $promotionId, int $companyId): bool
    {
        $current = Database::fetchOne(
            "SELECT status FROM featured_promotions WHERE id = ? AND company_id = ?",
            [$promotionId, $companyId]
        );
        if (!$current) {
            return false;
        }

        $newStatus = ($current['status'] === 'active') ? 'paused' : 'active';
        return Database::execute(
            "UPDATE featured_promotions SET status = ? WHERE id = ? AND company_id = ?",
            [$newStatus, $promotionId, $companyId]
        );
    }
}
