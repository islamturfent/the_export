<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class RepresentativePayout extends Model
{
    protected string $table = 'representative_payouts';

    public function getByCompany(int $companyId): array
    {
        $sql = "SELECT rp.*,
                       p.name as producer_name, p.slug as producer_slug,
                       r.name as representative_name, r.slug as representative_slug,
                       ag.commission_rate, ag.commission_type, ag.agreement_type,
                       d.title as deal_title
                FROM {$this->table} rp
                INNER JOIN companies p ON p.id = rp.producer_company_id
                INNER JOIN companies r ON r.id = rp.representative_company_id
                INNER JOIN agency_agreements ag ON ag.id = rp.agreement_id
                LEFT JOIN crm_deals d ON d.id = rp.deal_id
                WHERE rp.producer_company_id = ? OR rp.representative_company_id = ?
                ORDER BY rp.id DESC";

        $payouts = Database::fetchAll($sql, [$companyId, $companyId]);
        foreach ($payouts as &$p) {
            $p['is_producer'] = ((int)$p['producer_company_id'] === $companyId);
        }

        return $payouts;
    }

    public function findById(int $id, int $companyId): ?array
    {
        $sql = "SELECT rp.*,
                       p.name as producer_name, p.slug as producer_slug,
                       r.name as representative_name, r.slug as representative_slug,
                       ag.commission_rate, ag.commission_type, ag.agreement_type,
                       d.title as deal_title
                FROM {$this->table} rp
                INNER JOIN companies p ON p.id = rp.producer_company_id
                INNER JOIN companies r ON r.id = rp.representative_company_id
                INNER JOIN agency_agreements ag ON ag.id = rp.agreement_id
                LEFT JOIN crm_deals d ON d.id = rp.deal_id
                WHERE rp.id = ? AND (rp.producer_company_id = ? OR rp.representative_company_id = ?)";

        $payout = Database::fetchOne($sql, [$id, $companyId, $companyId]);
        if (!$payout) {
            return null;
        }

        $payout['is_producer'] = ((int)$payout['producer_company_id'] === $companyId);
        return $payout;
    }

    public function createPayout(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (
                    agreement_id, producer_company_id, representative_company_id, deal_id,
                    order_reference, deal_amount, commission_amount, currency, status, payment_date, notes, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $now = date('Y-m-d H:i:s');

        Database::execute($sql, [
            $data['agreement_id'],
            $data['producer_company_id'],
            $data['representative_company_id'],
            $data['deal_id'] ?? null,
            $data['order_reference'],
            (float)($data['deal_amount'] ?? 0),
            (float)($data['commission_amount'] ?? 0),
            $data['currency'] ?? 'USD',
            $data['status'] ?? 'pending',
            $data['payment_date'] ?? null,
            $data['notes'] ?? null,
            $now
        ]);

        return (int)Database::getConnection()->lastInsertId();
    }

    public function updateStatus(int $id, int $companyId, string $status, ?string $paymentDate = null): bool
    {
        $validStatuses = ['pending', 'approved', 'paid', 'disputed'];
        if (!in_array($status, $validStatuses, true)) {
            return false;
        }

        $sql = "UPDATE {$this->table} SET status = ?, payment_date = COALESCE(?, payment_date), updated_at = ?
                WHERE id = ? AND (producer_company_id = ? OR representative_company_id = ?)";
        $now = date('Y-m-d H:i:s');

        Database::execute($sql, [$status, $paymentDate, $now, $id, $companyId, $companyId]);
        return true;
    }

    public function calculateMetrics(int $companyId): array
    {
        $payouts = $this->getByCompany($companyId);

        $totalEarned = 0.0;
        $totalPaid = 0.0;
        $totalPending = 0.0;
        $totalDealVolume = 0.0;

        foreach ($payouts as $p) {
            $amount = (float)$p['commission_amount'];
            $totalDealVolume += (float)$p['deal_amount'];

            if ($p['status'] === 'paid') {
                $totalPaid += $amount;
                $totalEarned += $amount;
            } elseif ($p['status'] === 'approved') {
                $totalEarned += $amount;
                $totalPending += $amount;
            } elseif ($p['status'] === 'pending') {
                $totalPending += $amount;
            }
        }

        return [
            'total_earned' => $totalEarned,
            'total_paid' => $totalPaid,
            'total_pending' => $totalPending,
            'total_deal_volume' => $totalDealVolume,
            'total_claims' => count($payouts)
        ];
    }
}
