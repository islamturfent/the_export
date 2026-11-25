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
        
        $images = $this->getImages((int)$product['id']);
        if (empty($images) && !empty($product['image_url'])) {
            $images = [
                ['id' => 0, 'product_id' => (int)$product['id'], 'image_url' => $product['image_url'], 'is_primary' => 1, 'sort_order' => 0]
            ];
        }
        $product['images'] = $images;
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
            "SELECT p.*, cat.name as category_name,
                    (SELECT COUNT(*) FROM product_images WHERE product_id = p.id) as images_count,
                    COALESCE((SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1), p.image_url) as primary_image
             FROM {$this->table} p
             INNER JOIN categories cat ON cat.id = p.category_id
             WHERE p.company_id = ?
             ORDER BY p.id DESC",
            [$companyId]
        );
    }

    public function getImages(int $productId): array
    {
        return Database::fetchAll(
            "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC",
            [$productId]
        );
    }

    public function addImage(int $productId, string $imageUrl, bool $isPrimary = false, int $sortOrder = 0): int
    {
        if ($isPrimary) {
            Database::execute("UPDATE product_images SET is_primary = 0 WHERE product_id = ?", [$productId]);
            Database::execute("UPDATE products SET image_url = ? WHERE id = ?", [$imageUrl, $productId]);
        }
        
        Database::execute(
            "INSERT INTO product_images (product_id, image_url, is_primary, sort_order) VALUES (?, ?, ?, ?)",
            [$productId, $imageUrl, $isPrimary ? 1 : 0, $sortOrder]
        );
        $imageId = (int)Database::lastInsertId();

        // If product has no image_url or this is the only image, sync to products.image_url
        $product = Database::fetchOne("SELECT image_url FROM products WHERE id = ?", [$productId]);
        if (empty($product['image_url'])) {
            Database::execute("UPDATE products SET image_url = ? WHERE id = ?", [$imageUrl, $productId]);
            Database::execute("UPDATE product_images SET is_primary = 1 WHERE id = ?", [$imageId]);
        }

        return $imageId;
    }

    public function deleteImage(int $imageId, int $companyId): bool
    {
        $image = Database::fetchOne(
            "SELECT pi.*, p.company_id FROM product_images pi
             INNER JOIN products p ON p.id = pi.product_id
             WHERE pi.id = ? AND p.company_id = ?",
            [$imageId, $companyId]
        );
        if (!$image) {
            return false;
        }

        Database::execute("DELETE FROM product_images WHERE id = ?", [$imageId]);

        $url = $image['image_url'];
        if (str_starts_with($url, '/uploads/') || str_starts_with($url, 'uploads/')) {
            $relativePath = ltrim($url, '/');
            $fullPath = dirname(__DIR__, 2) . '/public/' . $relativePath;
            if (file_exists($fullPath) && is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        // If it was primary, promote next available image
        if (!empty($image['is_primary'])) {
            $next = Database::fetchOne(
                "SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1",
                [(int)$image['product_id']]
            );
            if ($next) {
                Database::execute("UPDATE product_images SET is_primary = 1 WHERE id = ?", [(int)$next['id']]);
                Database::execute("UPDATE products SET image_url = ? WHERE id = ?", [$next['image_url'], (int)$image['product_id']]);
            } else {
                Database::execute("UPDATE products SET image_url = NULL WHERE id = ?", [(int)$image['product_id']]);
            }
        }

        return true;
    }

    public function setPrimaryImage(int $imageId, int $productId, int $companyId): bool
    {
        $image = Database::fetchOne(
            "SELECT pi.* FROM product_images pi
             INNER JOIN products p ON p.id = pi.product_id
             WHERE pi.id = ? AND pi.product_id = ? AND p.company_id = ?",
            [$imageId, $productId, $companyId]
        );
        if (!$image) {
            return false;
        }

        Database::execute("UPDATE product_images SET is_primary = 0 WHERE product_id = ?", [$productId]);
        Database::execute("UPDATE product_images SET is_primary = 1 WHERE id = ?", [$imageId]);
        Database::execute("UPDATE products SET image_url = ? WHERE id = ?", [$image['image_url'], $productId]);

        return true;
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

    public function upsertProduct(int $companyId, array $data): array
    {
        $sku = !empty($data['sku']) ? trim((string)$data['sku']) : null;
        $existing = null;

        if ($sku) {
            $existing = Database::fetchOne(
                "SELECT id, slug, sku FROM {$this->table} WHERE company_id = ? AND sku = ?",
                [$companyId, $sku]
            );
        }

        if ($existing) {
            $productId = (int)$existing['id'];
            $updateFields = [
                'category_id' => $data['category_id'] ?? 1,
                'title' => $data['title'],
                'hs_code' => $data['hs_code'] ?? null,
                'description' => $data['description'] ?? null,
                'moq' => $data['moq'] ?? 1,
                'moq_unit' => $data['moq_unit'] ?? 'pieces',
                'lead_time_days' => $data['lead_time_days'] ?? 14,
                'currency' => $data['currency'] ?? 'USD',
                'base_price' => $data['base_price'] ?? 0.00,
                'status' => $data['status'] ?? 'published'
            ];

            if (!empty($data['image_url'])) {
                $updateFields['image_url'] = $data['image_url'];
            }
            if (isset($data['dynamic_attributes'])) {
                $updateFields['dynamic_attributes'] = is_array($data['dynamic_attributes']) ? json_encode($data['dynamic_attributes']) : $data['dynamic_attributes'];
            }

            $setParts = [];
            $params = [];
            foreach ($updateFields as $col => $val) {
                $setParts[] = "`{$col}` = ?";
                $params[] = $val;
            }
            $params[] = $productId;
            $params[] = $companyId;

            Database::execute(
                "UPDATE {$this->table} SET " . implode(', ', $setParts) . " WHERE id = ? AND company_id = ?",
                $params
            );

            return ['action' => 'updated', 'id' => $productId, 'sku' => $sku];
        } else {
            $slug = $this->createSlug($data['title']);
            $insertFields = [
                'company_id' => $companyId,
                'category_id' => $data['category_id'] ?? 1,
                'title' => $data['title'],
                'slug' => $slug,
                'sku' => $sku,
                'hs_code' => $data['hs_code'] ?? null,
                'description' => $data['description'] ?? null,
                'moq' => $data['moq'] ?? 1,
                'moq_unit' => $data['moq_unit'] ?? 'pieces',
                'lead_time_days' => $data['lead_time_days'] ?? 14,
                'currency' => $data['currency'] ?? 'USD',
                'base_price' => $data['base_price'] ?? 0.00,
                'image_url' => $data['image_url'] ?? null,
                'dynamic_attributes' => isset($data['dynamic_attributes']) ? (is_array($data['dynamic_attributes']) ? json_encode($data['dynamic_attributes']) : $data['dynamic_attributes']) : null,
                'status' => $data['status'] ?? 'published'
            ];

            $cols = array_keys($insertFields);
            $placeholders = array_fill(0, count($cols), '?');

            Database::execute(
                "INSERT INTO {$this->table} (`" . implode('`, `', $cols) . "`) VALUES (" . implode(', ', $placeholders) . ")",
                array_values($insertFields)
            );

            $newId = (int)Database::lastInsertId();
            return ['action' => 'inserted', 'id' => $newId, 'sku' => $sku];
        }
    }

    public function bulkUpdatePrices(int $companyId, array $productIds, string $type, float $value): int
    {
        if (empty($productIds)) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $params = [];

        if ($type === 'percentage') {
            // value e.g. 10.0 for +10% or -5.0 for -5%
            $multiplier = 1.0 + ($value / 100.0);
            $sql = "UPDATE {$this->table} SET base_price = GREATEST(0.01, ROUND(base_price * ?, 2)) WHERE company_id = ? AND id IN ({$placeholders})";
            $params = array_merge([$multiplier, $companyId], $productIds);
        } else {
            // fixed amount e.g. 2.50 or -1.50
            $sql = "UPDATE {$this->table} SET base_price = GREATEST(0.01, ROUND(base_price + ?, 2)) WHERE company_id = ? AND id IN ({$placeholders})";
            $params = array_merge([$value, $companyId], $productIds);
        }

        Database::execute($sql, $params);
        return count($productIds);
    }

    public function bulkUpdateStatus(int $companyId, array $productIds, string $status): int
    {
        if (empty($productIds) || !in_array($status, ['published', 'draft', 'archived'], true)) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $sql = "UPDATE {$this->table} SET status = ? WHERE company_id = ? AND id IN ({$placeholders})";
        $params = array_merge([$status, $companyId], $productIds);

        Database::execute($sql, $params);
        return count($productIds);
    }

    public function bulkUpdateCategory(int $companyId, array $productIds, int $categoryId): int
    {
        if (empty($productIds) || $categoryId <= 0) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $sql = "UPDATE {$this->table} SET category_id = ? WHERE company_id = ? AND id IN ({$placeholders})";
        $params = array_merge([$categoryId, $companyId], $productIds);

        Database::execute($sql, $params);
        return count($productIds);
    }
}
