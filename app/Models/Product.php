<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Product extends Model
{
    protected string $table = 'products';

    public function findBySlugWithDetails(string $slug): ?array
    {
        $product = Database::fetchOne(
            "SELECT p.*, c.name as company_name, c.slug as company_slug, c.country_code, c.city,
                    c.verification_status, c.verification_badge, c.company_type,
                    cat.name as category_name, cat.slug as category_slug, cat.sector
             FROM {$this->table} p
             INNER JOIN companies c ON c.id = p.company_id
             INNER JOIN categories cat ON cat.id = p.category_id
             WHERE p.slug = ? AND p.status = 'published'",
            [$slug]
        );

        if (!$product) {
            return null;
        }

        $product['price_tiers'] = $this->getPriceTiers((int)$product['id']);
        $product['dynamic_attributes'] = $product['dynamic_attributes'] ? json_decode($product['dynamic_attributes'], true) : [];
        return $product;
    }

    public function getPriceTiers(int $productId): array
    {
        return Database::fetchAll(
            "SELECT * FROM product_price_tiers WHERE product_id = ? ORDER BY min_quantity ASC",
            [$productId]
        );
    }

    public function setPriceTiers(int $productId, array $tiers): void
    {
        Database::query("DELETE FROM product_price_tiers WHERE product_id = ?", [$productId]);
        $insert = Database::getConnection()->prepare(
            "INSERT INTO product_price_tiers (product_id, min_quantity, max_quantity, unit_price) VALUES (?, ?, ?, ?)"
        );

        foreach ($tiers as $tier) {
            if (!empty($tier['min_quantity']) && isset($tier['unit_price'])) {
                $max = !empty($tier['max_quantity']) ? (int)$tier['max_quantity'] : null;
                $insert->execute([$productId, (int)$tier['min_quantity'], $max, (float)$tier['unit_price']]);
            }
        }
    }

    public function search(array $filters): array
    {
        $clauses = ["p.status = 'published'"];
        $params = [];

        // Keyword Search
        if (!empty($filters['q'])) {
            $clauses[] = "(p.title LIKE ? OR p.description LIKE ? OR p.sku LIKE ? OR p.hs_code LIKE ? OR c.name LIKE ?)";
            $keyword = '%' . trim($filters['q']) . '%';
            array_push($params, $keyword, $keyword, $keyword, $keyword, $keyword);
        }

        // Category Filter
        if (!empty($filters['category_id'])) {
            $clauses[] = "(p.category_id = ? OR cat.parent_id = ?)";
            array_push($params, (int)$filters['category_id'], (int)$filters['category_id']);
        }

        // Sector Filter
        if (!empty($filters['sector'])) {
            $clauses[] = "cat.sector = ?";
            $params[] = $filters['sector'];
        }

        // Country Filter
        if (!empty($filters['country_code'])) {
            $clauses[] = "c.country_code = ?";
            $params[] = $filters['country_code'];
        }

        // Verified Filter
        if (!empty($filters['verified_only'])) {
            $clauses[] = "c.verification_status = 'verified'";
        }

        // MOQ Filter
        if (!empty($filters['max_moq'])) {
            $clauses[] = "p.moq <= ?";
            $params[] = (int)$filters['max_moq'];
        }

        // Price Filter
        if (!empty($filters['min_price'])) {
            $clauses[] = "p.base_price >= ?";
            $params[] = (float)$filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $clauses[] = "p.base_price <= ?";
            $params[] = (float)$filters['max_price'];
        }

        // Sorting
        $sortOrder = "p.is_featured DESC, p.id DESC";
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'price_asc':
                    $sortOrder = "p.base_price ASC";
                    break;
                case 'price_desc':
                    $sortOrder = "p.base_price DESC";
                    break;
                case 'moq_asc':
                    $sortOrder = "p.moq ASC";
                    break;
                case 'newest':
                    $sortOrder = "p.id DESC";
                    break;
            }
        }

        $whereSql = implode(' AND ', $clauses);
        $sql = "SELECT p.*, c.name as company_name, c.slug as company_slug, c.country_code, c.city,
                       c.verification_status, c.verification_badge, cat.name as category_name, cat.sector
                FROM {$this->table} p
                INNER JOIN companies c ON c.id = p.company_id
                INNER JOIN categories cat ON cat.id = p.category_id
                WHERE {$whereSql}
                ORDER BY {$sortOrder}";

        $results = Database::fetchAll($sql, $params);

        // Parse attributes and attach price tiers preview
        foreach ($results as &$r) {
            $r['dynamic_attributes'] = $r['dynamic_attributes'] ? json_decode($r['dynamic_attributes'], true) : [];
        }

        return $results;
    }

    public function getForCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT p.*, cat.name as category_name
             FROM {$this->table} p
             INNER JOIN categories cat ON cat.id = p.category_id
             WHERE p.company_id = ?
             ORDER BY p.id DESC",
            [$companyId]
        );
    }

    public function createSlug(string $title): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $original = $slug;
        $i = 1;

        while (Database::fetchOne("SELECT id FROM {$this->table} WHERE slug = ?", [$slug])) {
            $slug = "{$original}-{$i}";
            $i++;
        }

        return $slug;
    }
}
