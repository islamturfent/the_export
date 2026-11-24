<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class ProductCollection extends Model
{
    protected string $table = 'product_collections';

    public function getByCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT pc.*, 
                    COUNT(cp.id) as product_count,
                    c.customer_name as customer_name
             FROM {$this->table} pc
             LEFT JOIN collection_products cp ON cp.collection_id = pc.id
             LEFT JOIN crm_customers c ON c.id = pc.target_customer_id
             WHERE pc.company_id = ?
             GROUP BY pc.id
             ORDER BY pc.id DESC",
            [$companyId]
        );
    }

    public function findById(int $id, int $companyId = 0): ?array
    {
        $sql = "SELECT pc.*, comp.name as company_name, comp.slug as company_slug, comp.logo_url as company_logo,
                       comp.country_code as company_country, comp.city as company_city, c.customer_name as customer_name
                FROM {$this->table} pc
                INNER JOIN companies comp ON comp.id = pc.company_id
                LEFT JOIN crm_customers c ON c.id = pc.target_customer_id
                WHERE pc.id = ?";
        $params = [$id];

        if ($companyId > 0) {
            $sql .= " AND pc.company_id = ?";
            $params[] = $companyId;
        }

        return Database::fetchOne($sql, $params);
    }

    public function findBySlugOrToken(string $slugOrToken): ?array
    {
        return Database::fetchOne(
            "SELECT pc.*, comp.name as company_name, comp.slug as company_slug, comp.logo_url as company_logo,
                    comp.country_code as company_country, comp.city as company_city, comp.website as company_website,
                    c.customer_name as customer_name
             FROM {$this->table} pc
             INNER JOIN companies comp ON comp.id = pc.company_id
             LEFT JOIN crm_customers c ON c.id = pc.target_customer_id
             WHERE (pc.slug = ? OR pc.access_token = ?) AND pc.is_active = 1",
            [$slugOrToken, $slugOrToken]
        );
    }

    public function createCollection(array $data): int
    {
        if (empty($data['access_token'])) {
            $data['access_token'] = bin2hex(random_bytes(24));
        }

        if (empty($data['slug'])) {
            $data['slug'] = $this->createSlug($data['name']);
        }

        Database::execute(
            "INSERT INTO {$this->table} (company_id, name, slug, description, target_country, target_customer_id, access_type, access_token, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['company_id'],
                $data['name'],
                $data['slug'],
                $data['description'] ?? null,
                !empty($data['target_country']) ? strtoupper($data['target_country']) : null,
                !empty($data['target_customer_id']) ? (int)$data['target_customer_id'] : null,
                $data['access_type'] ?? 'public',
                $data['access_token'],
                isset($data['is_active']) ? (int)$data['is_active'] : 1
            ]
        );

        return (int)Database::lastInsertId();
    }

    public function updateCollection(int $id, int $companyId, array $data): bool
    {
        $fields = [];
        $params = [];

        foreach (['name', 'slug', 'description', 'target_country', 'target_customer_id', 'access_type', 'is_active'] as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "`{$f}` = ?";
                $params[] = $data[$f];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $params[] = $id;
        $params[] = $companyId;

        return Database::execute(
            "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ? AND company_id = ?",
            $params
        );
    }

    public function deleteCollection(int $id, int $companyId): bool
    {
        return Database::execute("DELETE FROM {$this->table} WHERE id = ? AND company_id = ?", [$id, $companyId]);
    }

    public function getProducts(int $collectionId): array
    {
        return Database::fetchAll(
            "SELECT cp.id as collection_item_id, cp.custom_price, cp.sort_order,
                    p.id, p.title, p.slug, p.sku, p.hs_code, p.description, p.base_price, p.currency, p.moq, p.moq_unit,
                    p.lead_time_days, p.image_url, p.status,
                    cat.name as category_name
             FROM collection_products cp
             INNER JOIN products p ON p.id = cp.product_id
             LEFT JOIN categories cat ON cat.id = p.category_id
             WHERE cp.collection_id = ?
             ORDER BY cp.sort_order ASC, p.id DESC",
            [$collectionId]
        );
    }

    public function addProduct(int $collectionId, int $productId, ?float $customPrice = null, int $sortOrder = 0): bool
    {
        // Check if already in collection
        $exists = Database::fetchOne(
            "SELECT id FROM collection_products WHERE collection_id = ? AND product_id = ?",
            [$collectionId, $productId]
        );

        if ($exists) {
            return Database::execute(
                "UPDATE collection_products SET custom_price = ?, sort_order = ? WHERE id = ?",
                [$customPrice, $sortOrder, $exists['id']]
            );
        }

        return Database::execute(
            "INSERT INTO collection_products (collection_id, product_id, custom_price, sort_order) VALUES (?, ?, ?, ?)",
            [$collectionId, $productId, $customPrice, $sortOrder]
        );
    }

    public function removeProduct(int $collectionId, int $productId): bool
    {
        return Database::execute(
            "DELETE FROM collection_products WHERE collection_id = ? AND product_id = ?",
            [$collectionId, $productId]
        );
    }

    public function syncProducts(int $collectionId, array $items): void
    {
        Database::execute("DELETE FROM collection_products WHERE collection_id = ?", [$collectionId]);

        $stmt = Database::getConnection()->prepare(
            "INSERT INTO collection_products (collection_id, product_id, custom_price, sort_order) VALUES (?, ?, ?, ?)"
        );

        $order = 0;
        foreach ($items as $item) {
            $productId = is_array($item) ? (int)$item['product_id'] : (int)$item;
            $customPrice = is_array($item) && isset($item['custom_price']) && is_numeric($item['custom_price'])
                ? (float)$item['custom_price']
                : null;
            $sortOrder = is_array($item) && isset($item['sort_order']) ? (int)$item['sort_order'] : $order++;

            if ($productId > 0) {
                $stmt->execute([$collectionId, $productId, $customPrice, $sortOrder]);
            }
        }
    }

    public function createSlug(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        $original = $slug;
        $i = 1;

        while (Database::fetchOne("SELECT id FROM {$this->table} WHERE slug = ?", [$slug])) {
            $slug = "{$original}-{$i}";
            $i++;
        }

        return $slug;
    }
}
