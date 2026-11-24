<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class PasswordReset extends Model
{
    protected string $table = 'password_resets';

    public function createToken(string $email): string
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour validity

        // Invalidate previous tokens for this email
        Database::query("DELETE FROM {$this->table} WHERE email = ?", [$email]);

        $this->create([
            'email' => $email,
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

    public function deleteForEmail(string $email): void
    {
        Database::query("DELETE FROM {$this->table} WHERE email = ?", [$email]);
    }
}
