<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class CompanyClaim extends Model
{
    protected string $table = 'company_claims';

    public function submitClaim(int $companyId, int $userId, string $reason, ?string $proofPath): int
    {
        return $this->create([
            'company_id' => $companyId,
            'claimant_user_id' => $userId,
            'claim_reason' => $reason,
            'proof_document_path' => $proofPath,
            'status' => 'pending',
        ]);
    }

    public function getClaimsForCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT cc.*, u.first_name, u.last_name, u.email
             FROM {$this->table} cc
             INNER JOIN users u ON u.id = cc.claimant_user_id
             WHERE cc.company_id = ?
             ORDER BY cc.created_at DESC",
            [$companyId]
        );
    }
}
