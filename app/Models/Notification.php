<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Notification extends Model
{
    protected string $table = 'notifications';

    public function getForUser(int $userId, int $limit = 20): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE user_id = ? ORDER BY is_read ASC, created_at DESC LIMIT {$limit}",
            [$userId]
        );
    }

    public function getUnreadCount(int $userId): int
    {
        $res = Database::fetchOne("SELECT COUNT(*) as c FROM {$this->table} WHERE user_id = ? AND is_read = 0", [$userId]);
        return (int)($res['c'] ?? 0);
    }

    public function send(int $userId, ?int $companyId, string $title, string $message, ?string $link = null): int
    {
        return $this->create([
            'user_id' => $userId,
            'company_id' => $companyId,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'is_read' => 0,
        ]);
    }

    public function markAsRead(int $id, int $userId): void
    {
        Database::query("UPDATE {$this->table} SET is_read = 1 WHERE id = ? AND user_id = ?", [$id, $userId]);
    }

    public function markAllAsRead(int $userId): void
    {
        Database::query("UPDATE {$this->table} SET is_read = 1 WHERE user_id = ?", [$userId]);
    }
}
