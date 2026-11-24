<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class OrderDispute extends Model
{
    protected string $table = 'order_disputes';

    public function createDispute(array $data): int
    {
        Database::execute(
            "INSERT INTO {$this->table} (
                order_id, complainant_company_id, respondent_company_id, dispute_reason,
                claimed_amount, currency, status, description, evidence_files
            ) VALUES (?, ?, ?, ?, ?, ?, 'opened', ?, ?)",
            [
                $data['order_id'],
                $data['complainant_company_id'],
                $data['respondent_company_id'],
                $data['dispute_reason'] ?? 'quality_defect',
                $data['claimed_amount'] ?? 0.00,
                $data['currency'] ?? 'USD',
                $data['description'],
                isset($data['evidence_files']) ? (is_array($data['evidence_files']) ? json_encode($data['evidence_files']) : $data['evidence_files']) : null
            ]
        );

        $disputeId = (int)Database::lastInsertId();

        // Update Escrow status to 'disputed'
        Database::execute(
            "UPDATE escrow_accounts SET `status` = 'disputed' WHERE order_id = ?",
            [$data['order_id']]
        );

        return $disputeId;
    }

    public function getByCompany(int $companyId): array
    {
        $rows = Database::fetchAll(
            "SELECT od.*, o.order_number,
                    comp.name as complainant_name, resp.name as respondent_name
             FROM {$this->table} od
             INNER JOIN orders o ON o.id = od.order_id
             INNER JOIN companies comp ON comp.id = od.complainant_company_id
             INNER JOIN companies resp ON resp.id = od.respondent_company_id
             WHERE od.complainant_company_id = ? OR od.respondent_company_id = ?
             ORDER BY od.id DESC",
            [$companyId, $companyId]
        );

        foreach ($rows as &$r) {
            $r['evidence_files'] = !empty($r['evidence_files']) ? json_decode($r['evidence_files'], true) : [];
        }

        return $rows;
    }

    public function findById(int $id): ?array
    {
        $row = Database::fetchOne(
            "SELECT od.*, o.order_number, o.incoterm,
                    comp.name as complainant_name, resp.name as respondent_name
             FROM {$this->table} od
             INNER JOIN orders o ON o.id = od.order_id
             INNER JOIN companies comp ON comp.id = od.complainant_company_id
             INNER JOIN companies resp ON resp.id = od.respondent_company_id
             WHERE od.id = ?",
            [$id]
        );

        if ($row && !empty($row['evidence_files'])) {
            $row['evidence_files'] = json_decode($row['evidence_files'], true);
        }

        return $row ?: null;
    }

    public function settleDispute(
        int $id,
        string $status,
        float $settlementAmount,
        string $arbitratorNotes,
        int $userId = 1
    ): bool {
        $dispute = $this->findById($id);
        if (!$dispute) return false;

        Database::execute(
            "UPDATE {$this->table} 
             SET `status` = ?, `settlement_amount` = ?, `arbitrator_notes` = ?, `settled_at` = NOW()
             WHERE id = ?",
            [$status, $settlementAmount, $arbitratorNotes, $id]
        );

        // Process Escrow refund if settlement involves buyer compensation
        if (in_array($status, ['settled_full_refund', 'settled_partial_refund'], true) && $settlementAmount > 0) {
            $escrow = Database::fetchOne(
                "SELECT id FROM escrow_accounts WHERE order_id = ?",
                [(int)$dispute['order_id']]
            );
            if ($escrow) {
                $escrowModel = new Escrow();
                $escrowModel->refundBuyer(
                    (int)$escrow['id'],
                    $settlementAmount,
                    $userId,
                    "Dispute #{$id} Arbitration Settlement ({$status})"
                );
            }
        }

        return true;
    }
}
