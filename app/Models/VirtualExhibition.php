<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;

class VirtualExhibition
{
    /**
     * Get all active or upcoming trade exhibitions
     */
    public function getAllLive(): array
    {
        return Database::fetchAll(
            "SELECT ve.*, 
                    (SELECT COUNT(*) FROM exhibition_halls eh WHERE eh.exhibition_id = ve.id) as total_halls,
                    (SELECT COUNT(*) FROM exhibition_booths eb 
                     INNER JOIN exhibition_halls eh ON eh.id = eb.hall_id 
                     WHERE eh.exhibition_id = ve.id) as total_booths
             FROM virtual_exhibitions ve
             WHERE ve.status = 'live'
             ORDER BY ve.start_date DESC"
        );
    }

    /**
     * Find exhibition by slug
     */
    public function findBySlug(string $slug): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM virtual_exhibitions WHERE slug = ?",
            [trim($slug)]
        );
    }

    /**
     * Get halls belonging to an exhibition
     */
    public function getHalls(int $exhibitionId): array
    {
        return Database::fetchAll(
            "SELECT eh.*, 
                    (SELECT COUNT(*) FROM exhibition_booths eb WHERE eb.hall_id = eh.id) as booth_count
             FROM exhibition_halls eh
             WHERE eh.exhibition_id = ?
             ORDER BY eh.hall_code ASC",
            [$exhibitionId]
        );
    }

    /**
     * Find hall by code
     */
    public function getHallByCode(int $exhibitionId, string $hallCode): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM exhibition_halls WHERE exhibition_id = ? AND hall_code = ?",
            [$exhibitionId, strtoupper(trim($hallCode))]
        );
    }

    /**
     * Get booths inside a hall with exhibiting company details
     */
    public function getBoothsByHall(int $hallId): array
    {
        return Database::fetchAll(
            "SELECT eb.*, c.name as company_name, c.slug as company_slug, c.logo_url, 
                    c.country_code, c.city, c.verification_status, c.company_type
             FROM exhibition_booths eb
             INNER JOIN companies c ON c.id = eb.company_id
             WHERE eb.hall_id = ?
             ORDER BY eb.booth_tier = 'vip_pavilion' DESC, eb.booth_tier = 'premium_gold' DESC, eb.booth_number ASC",
            [$hallId]
        );
    }

    /**
     * Find booth by number inside a hall
     */
    public function getBoothByNumber(int $hallId, string $boothNumber): ?array
    {
        return Database::fetchOne(
            "SELECT eb.*, c.name as company_name, c.slug as company_slug, c.logo_url, 
                    c.country_code, c.city, c.verification_status, c.company_type, c.address, c.website
             FROM exhibition_booths eb
             INNER JOIN companies c ON c.id = eb.company_id
             WHERE eb.hall_id = ? AND eb.booth_number = ?",
            [$hallId, strtoupper(trim($boothNumber))]
        );
    }

    /**
     * Create an exhibition pavilion
     */
    public function createExhibition(array $data): int
    {
        return Database::insert('virtual_exhibitions', [
            'title' => trim((string)$data['title']),
            'slug' => trim((string)$data['slug']),
            'tagline' => $data['tagline'] ?? null,
            'description' => $data['description'] ?? null,
            'banner_image_url' => $data['banner_image_url'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'status' => $data['status'] ?? 'live',
            'featured_sector' => $data['featured_sector'] ?? null
        ]);
    }

    /**
     * Create hall
     */
    public function createHall(array $data): int
    {
        return Database::insert('exhibition_halls', [
            'exhibition_id' => (int)$data['exhibition_id'],
            'name' => trim((string)$data['name']),
            'hall_code' => strtoupper(trim((string)$data['hall_code'])),
            'capacity' => max(1, (int)($data['capacity'] ?? 50))
        ]);
    }

    /**
     * Create booth
     */
    public function createBooth(array $data): int
    {
        $productsJson = !empty($data['featured_product_ids'])
            ? json_encode($data['featured_product_ids'])
            : null;

        return Database::insert('exhibition_booths', [
            'hall_id' => (int)$data['hall_id'],
            'company_id' => (int)$data['company_id'],
            'booth_number' => strtoupper(trim((string)$data['booth_number'])),
            'booth_tier' => $data['booth_tier'] ?? 'standard',
            'custom_banner_url' => $data['custom_banner_url'] ?? null,
            'video_presentation_url' => $data['video_presentation_url'] ?? null,
            'digital_catalog_url' => $data['digital_catalog_url'] ?? null,
            'featured_product_ids' => $productsJson,
            'live_status' => $data['live_status'] ?? 'online'
        ]);
    }

    /**
     * Increment visitor counter
     */
    public function incrementBoothVisitor(int $boothId): void
    {
        Database::execute(
            "UPDATE exhibition_booths SET visitor_count = visitor_count + 1 WHERE id = ?",
            [$boothId]
        );
    }
}
