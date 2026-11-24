<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Category extends Model
{
    protected string $table = 'categories';

    public function getMainCategories(): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE parent_id IS NULL AND is_active = 1 ORDER BY sort_order ASC, name ASC"
        );
    }

    public function getSubcategories(int $parentId): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE parent_id = ? AND is_active = 1 ORDER BY sort_order ASC, name ASC",
            [$parentId]
        );
    }

    public function getAllWithHierarchy(): array
    {
        $parents = $this->getMainCategories();
        foreach ($parents as &$parent) {
            $parent['subcategories'] = $this->getSubcategories((int)$parent['id']);
        }
        return $parents;
    }

    public function findBySlug(string $slug): ?array
    {
        return Database::fetchOne("SELECT * FROM {$this->table} WHERE slug = ? AND is_active = 1", [$slug]);
    }
}
