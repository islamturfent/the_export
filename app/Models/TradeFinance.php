<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class TradeFinance extends Model
{
    protected string $table = 'trade_finance_applications';

    public function submitApplication(array $data): int
    {
        Database::execute(
            "INSERT INTO {$this->table} (
                company_id, order_id, application_type, requested_amount, currency,
                invoice_amount, repayment_term_days, status, funding_partner, documents, notes
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'submitted', ?, ?, ?)",
            [
                $data['company_id'],
                $data['order_id'] ?? null,
                $data['application_type'] ?? 'invoice_factoring',
                $data['requested_amount'],
                $data['currency'] ?? 'USD',
                $data['invoice_amount'],
                $data['repayment_term_days'] ?? 90,
                $data['funding_partner'] ?? 'European Export Credit Fund',
                isset($data['documents']) ? (is_array($data['documents']) ? json_encode($data['documents']) : $data['documents']) : null,
                $data['notes'] ?? null
            ]
        );

        return (int)Database::lastInsertId();
    }

    public function getByCompany(int $companyId): array
    {
        $rows = Database::fetchAll(
            "SELECT tfa.*, o.order_number
             FROM {$this->table} tfa
             LEFT JOIN orders o ON o.id = tfa.order_id
             WHERE tfa.company_id = ?
             ORDER BY tfa.id DESC",
            [$companyId]
        );

        foreach ($rows as &$r) {
            $r['documents'] = !empty($r['documents']) ? json_decode($r['documents'], true) : [];
        }

        return $rows;
    }

    public function findById(int $id): ?array
    {
        $row = Database::fetchOne(
            "SELECT tfa.*, c.name as company_name, c.country_code, o.order_number
             FROM {$this->table} tfa
             INNER JOIN companies c ON c.id = tfa.company_id
             LEFT JOIN orders o ON o.id = tfa.order_id
             WHERE tfa.id = ?",
            [$id]
        );

        if ($row && !empty($row['documents'])) {
            $row['documents'] = json_decode($row['documents'], true);
        }

        return $row ?: null;
    }

    public function updateStatus(
        int $id,
        string $status,
        ?float $approvedAmount = null,
        ?float $interestRate = null,
        ?string $notes = null
    ): bool {
        $fields = ["`status` = ?"];
        $params = [$status];

        if ($approvedAmount !== null) {
            $fields[] = "`approved_amount` = ?";
            $params[] = $approvedAmount;
        }
        if ($interestRate !== null) {
            $fields[] = "`interest_rate_pct` = ?";
            $params[] = $interestRate;
        }
        if ($notes !== null) {
            $fields[] = "`notes` = ?";
            $params[] = $notes;
        }

        $params[] = $id;

        $res = Database::execute(
            "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?",
            $params
        );

        // If funded, credit company wallet automatically!
        if ($status === 'funded' && $approvedAmount !== null && $approvedAmount > 0) {
            $app = $this->findById($id);
            if ($app) {
                $walletModel = new Wallet();
                $ref = 'FIN-DISB-' . $id;
                $walletModel->addFunds(
                    (int)$app['company_id'],
                    $app['currency'],
                    $approvedAmount,
                    'finance_disbursement',
                    $ref,
                    "Disbursement of {$app['application_type']} application #{$id}"
                );
            }
        }

        return $res;
    }
}
