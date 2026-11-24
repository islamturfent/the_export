<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class EmailVerification extends Model
{
    protected string $table = 'email_verifications';

    public function createToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400); // 24 hours validity

        Database::query("DELETE FROM {$this->table} WHERE user_id = ?", [$userId]);

        $this->create([
            'user_id' => $userId,
            'token' => $token,
            'expires_at' => $expiresAt,
        ]);

        return $token;
    }

    public function findValidToken(string $token): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE token = ? AND expires_at > ? ORDER BY id DESC LIMIT 1",
            [$token, date('Y-m-d H:i:s')]
        );
    }

    public function deleteForUser(int $userId): void
    {
        Database::query("DELETE FROM {$this->table} WHERE user_id = ?", [$userId]);
    }
}
