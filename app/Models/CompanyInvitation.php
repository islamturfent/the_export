<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class CompanyInvitation extends Model
{
    protected string $table = 'company_invitations';

    public function createInvitation(int $companyId, int $inviterId, string $email, string $role): string
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + (7 * 86400)); // 7 days validity

        // Cancel previous pending invites for same company & email
        Database::query(
            "UPDATE {$this->table} SET status = 'cancelled' WHERE company_id = ? AND email = ? AND status = 'pending'",
            [$companyId, $email]
        );

        $this->create([
            'company_id' => $companyId,
            'inviter_id' => $inviterId,
            'email' => strtolower(trim($email)),
            'role' => $role,
            'token' => $token,
            'status' => 'pending',
            'expires_at' => $expiresAt,
        ]);

        return $token;
    }

    public function findPendingByToken(string $token): ?array
    {
        return Database::fetchOne(
            "SELECT ci.*, c.name as company_name, c.company_type, u.first_name as inviter_name
             FROM {$this->table} ci
             INNER JOIN companies c ON c.id = ci.company_id
             INNER JOIN users u ON u.id = ci.inviter_id
             WHERE ci.token = ? AND ci.status = 'pending' AND ci.expires_at > ?",
            [$token, date('Y-m-d H:i:s')]
        );
    }

    public function getPendingForCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT ci.*, u.first_name as inviter_first, u.last_name as inviter_last
             FROM {$this->table} ci
             INNER JOIN users u ON u.id = ci.inviter_id
             WHERE ci.company_id = ? AND ci.status = 'pending' AND ci.expires_at > ?
             ORDER BY ci.created_at DESC",
            [$companyId, date('Y-m-d H:i:s')]
        );
    }

    public function markAccepted(int $id): void
    {
        Database::query("UPDATE {$this->table} SET status = 'accepted' WHERE id = ?", [$id]);
    }

    public function cancel(int $id, int $companyId): void
    {
        Database::query("UPDATE {$this->table} SET status = 'cancelled' WHERE id = ? AND company_id = ?", [$id, $companyId]);
    }
}
