<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Facility extends Model
{
    protected string $table = 'company_facilities';

    public function getForCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE company_id = ? ORDER BY id ASC",
            [$companyId]
        );
    }
}
