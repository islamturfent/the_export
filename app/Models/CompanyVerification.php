<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class CompanyVerification extends Model
{
    protected string $table = 'company_verifications';

    public function submitApplication(int $companyId, int $userId, string $registryNo, ?string $taxOffice, ?string $documentPath, ?string $notes): int
    {
        // Cancel existing pending applications
        Database::query(
            "DELETE FROM {$this->table} WHERE company_id = ? AND status = 'pending'",
            [$companyId]
        );

        return $this->create([
            'company_id' => $companyId,
            'applicant_user_id' => $userId,
            'trade_registry_no' => $registryNo,
            'tax_office' => $taxOffice,
            'document_path' => $documentPath,
            'notes' => $notes,
            'status' => 'pending',
        ]);
    }

    public function getLatestForCompany(int $companyId): ?array
    {
        return Database::fetchOne(
            "SELECT cv.*, u.first_name, u.last_name
             FROM {$this->table} cv
             LEFT JOIN users u ON u.id = cv.applicant_user_id
             WHERE cv.company_id = ?
             ORDER BY cv.id DESC
             LIMIT 1",
            [$companyId]
        );
    }
}
