<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class QualityInspection extends Model
{
    protected string $table = 'quality_inspections';

    public function createInspection(array $data): int
    {
        Database::execute(
            "INSERT INTO {$this->table} (
                order_id, company_id, inspection_type, inspector_type, inspection_standard,
                inspection_date, sample_size, critical_defects, major_defects, minor_defects,
                result, inspector_name, report_file_url, photos, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['order_id'],
                $data['company_id'],
                $data['inspection_type'] ?? 'pre_shipment_psi',
                $data['inspector_type'] ?? 'factory_internal',
                $data['inspection_standard'] ?? 'AQL 2.5 General Level II',
                $data['inspection_date'] ?? date('Y-m-d'),
                $data['sample_size'] ?? 125,
                $data['critical_defects'] ?? 0,
                $data['major_defects'] ?? 0,
                $data['minor_defects'] ?? 0,
                $data['result'] ?? 'passed',
                $data['inspector_name'] ?? null,
                $data['report_file_url'] ?? null,
                isset($data['photos']) ? (is_array($data['photos']) ? json_encode($data['photos']) : $data['photos']) : null,
                $data['notes'] ?? null
            ]
        );

        return (int)Database::lastInsertId();
    }

    public function getByOrder(int $orderId): array
    {
        $rows = Database::fetchAll(
            "SELECT qi.*, c.name as company_name
             FROM {$this->table} qi
             INNER JOIN companies c ON c.id = qi.company_id
             WHERE qi.order_id = ?
             ORDER BY qi.id DESC",
            [$orderId]
        );

        foreach ($rows as &$r) {
            $r['photos'] = !empty($r['photos']) ? json_decode($r['photos'], true) : [];
        }

        return $rows;
    }

    public function findById(int $id): ?array
    {
        $row = Database::fetchOne(
            "SELECT qi.*, c.name as company_name, o.order_number, o.currency
             FROM {$this->table} qi
             INNER JOIN companies c ON c.id = qi.company_id
             INNER JOIN orders o ON o.id = qi.order_id
             WHERE qi.id = ?",
            [$id]
        );

        if ($row && !empty($row['photos'])) {
            $row['photos'] = json_decode($row['photos'], true);
        }

        return $row ?: null;
    }

    public function updateResult(int $id, string $result, int $critical, int $major, int $minor, ?string $notes = null): bool
    {
        return Database::execute(
            "UPDATE {$this->table} 
             SET `result` = ?, `critical_defects` = ?, `major_defects` = ?, `minor_defects` = ?, `notes` = ?
             WHERE id = ?",
            [$result, $critical, $major, $minor, $notes, $id]
        );
    }
}
