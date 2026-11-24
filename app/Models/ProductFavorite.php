<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class ProductFavorite extends Model
{
    protected string $table = 'product_favorites';

    public function toggle(int $userId, int $productId): bool
    {
        $existing = Database::fetchOne(
            "SELECT id FROM {$this->table} WHERE user_id = ? AND product_id = ?",
            [$userId, $productId]
        );

        if ($existing) {
            Database::query("DELETE FROM {$this->table} WHERE id = ?", [$existing['id']]);
            return false; // Removed from favorites
        }

        $this->create([
            'user_id' => $userId,
            'product_id' => $productId,
        ]);
        return true; // Added to favorites
    }

    public function isFavorite(int $userId, int $productId): bool
    {
        return (bool)Database::fetchOne(
            "SELECT id FROM {$this->table} WHERE user_id = ? AND product_id = ?",
            [$userId, $productId]
        );
    }

    public function getUserFavorites(int $userId): array
    {
        return Database::fetchAll(
            "SELECT p.*, c.name as company_name, c.country_code, c.verification_badge, pf.created_at as saved_at
             FROM {$this->table} pf
             INNER JOIN products p ON p.id = pf.product_id
             INNER JOIN companies c ON c.id = p.company_id
             WHERE pf.user_id = ?
             ORDER BY pf.created_at DESC",
            [$userId]
        );
    }
}
