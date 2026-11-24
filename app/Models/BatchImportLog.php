<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class BatchImportLog extends Model
{
    protected string $table = 'batch_import_logs';

    public function logImport(
        int $companyId,
        string $filename,
        int $totalRows,
        int $importedCount,
        int $updatedCount,
        int $failedCount,
        ?array $errorReport = null
    ): int {
        Database::execute(
            "INSERT INTO {$this->table} (company_id, filename, total_rows, imported_count, updated_count, failed_count, error_report)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [
                $companyId,
                $filename,
                $totalRows,
                $importedCount,
                $updatedCount,
                $failedCount,
                $errorReport ? json_encode($errorReport, JSON_UNESCAPED_UNICODE) : null
            ]
        );

        return (int)Database::lastInsertId();
    }

    public function getByCompany(int $companyId, int $limit = 20): array
    {
        $rows = Database::fetchAll(
            "SELECT * FROM {$this->table} WHERE company_id = ? ORDER BY id DESC LIMIT ?",
            [$companyId, $limit]
        );

        foreach ($rows as &$r) {
            $r['error_report'] = !empty($r['error_report']) ? json_decode($r['error_report'], true) : [];
        }

        return $rows;
    }

    public function getById(int $id, int $companyId): ?array
    {
        $row = Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE id = ? AND company_id = ?",
            [$id, $companyId]
        );

        if ($row && !empty($row['error_report'])) {
            $row['error_report'] = json_decode($row['error_report'], true);
        }

        return $row ?: null;
    }
}
