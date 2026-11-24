<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Certificate extends Model
{
    protected string $table = 'company_certificates';

    public function getForCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE company_id = ? ORDER BY id ASC",
            [$companyId]
        );
    }
}
