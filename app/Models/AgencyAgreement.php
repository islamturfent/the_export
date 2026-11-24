<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class AgencyAgreement extends Model
{
    protected string $table = 'agency_agreements';

    public function getByCompany(int $companyId): array
    {
        $sql = "SELECT a.*,
                       p.name as producer_name, p.slug as producer_slug, p.country_code as producer_country, p.verification_badge as producer_badge,
                       r.name as representative_name, r.slug as representative_slug, r.country_code as representative_country, r.verification_badge as representative_badge,
                       (SELECT COUNT(*) FROM representative_payouts rp WHERE rp.agreement_id = a.id) as payouts_count,
                       (SELECT COALESCE(SUM(rp.commission_amount), 0) FROM representative_payouts rp WHERE rp.agreement_id = a.id AND rp.status IN ('approved', 'paid')) as total_commission_earned
                FROM {$this->table} a
                INNER JOIN companies p ON p.id = a.producer_company_id
                INNER JOIN companies r ON r.id = a.representative_company_id
                WHERE a.producer_company_id = ? OR a.representative_company_id = ?
                ORDER BY a.id DESC";

        $agreements = Database::fetchAll($sql, [$companyId, $companyId]);
        foreach ($agreements as &$ag) {
            $ag['authorized_countries_array'] = !empty($ag['authorized_countries']) ? (array)json_decode((string)$ag['authorized_countries'], true) : [];
            $ag['is_producer'] = ((int)$ag['producer_company_id'] === $companyId);
        }

        return $agreements;
    }

    public function findById(int $id, ?int $companyId = null): ?array
    {
        $sql = "SELECT a.*,
                       p.name as producer_name, p.slug as producer_slug, p.country_code as producer_country, p.verification_badge as producer_badge,
                       r.name as representative_name, r.slug as representative_slug, r.country_code as representative_country, r.verification_badge as representative_badge
                FROM {$this->table} a
                INNER JOIN companies p ON p.id = a.producer_company_id
                INNER JOIN companies r ON r.id = a.representative_company_id
                WHERE a.id = ?";

        $params = [$id];
        if ($companyId !== null) {
            $sql .= " AND (a.producer_company_id = ? OR a.representative_company_id = ?)";
            $params[] = $companyId;
            $params[] = $companyId;
        }

        $ag = Database::fetchOne($sql, $params);
        if (!$ag) {
            return null;
        }

        $ag['authorized_countries_array'] = !empty($ag['authorized_countries']) ? (array)json_decode((string)$ag['authorized_countries'], true) : [];
        if ($companyId !== null) {
            $ag['is_producer'] = ((int)$ag['producer_company_id'] === $companyId);
        }

        return $ag;
    }

    public function createAgreement(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (
                    producer_company_id, representative_company_id, agreement_type,
                    authorized_countries, authorized_sectors, commission_type, commission_rate,
                    start_date, end_date, status, contract_document_url, terms_conditions, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $countriesJson = is_array($data['authorized_countries']) ? json_encode($data['authorized_countries']) : (string)$data['authorized_countries'];
        $now = date('Y-m-d H:i:s');

        Database::execute($sql, [
            $data['producer_company_id'],
            $data['representative_company_id'],
            $data['agreement_type'] ?? 'non_exclusive',
            $countriesJson,
            $data['authorized_sectors'] ?? null,
            $data['commission_type'] ?? 'percentage',
            (float)($data['commission_rate'] ?? 5.00),
            $data['start_date'],
            $data['end_date'],
            $data['status'] ?? 'pending',
            $data['contract_document_url'] ?? null,
            $data['terms_conditions'] ?? null,
            $now
        ]);

        return (int)Database::getConnection()->lastInsertId();
    }

    public function updateStatus(int $id, int $companyId, string $status): bool
    {
        $validStatuses = ['pending', 'active', 'terminated', 'expired'];
        if (!in_array($status, $validStatuses, true)) {
            return false;
        }

        // Verify company is a party to the agreement
        $sql = "UPDATE {$this->table} SET status = ?, updated_at = ?
                WHERE id = ? AND (producer_company_id = ? OR representative_company_id = ?)";
        $now = date('Y-m-d H:i:s');

        Database::execute($sql, [$status, $now, $id, $companyId, $companyId]);
        return true;
    }

    public function findActiveAgreement(int $producerCompanyId, int $repCompanyId, ?string $countryCode = null): ?array
    {
        $today = date('Y-m-d');
        $sql = "SELECT * FROM {$this->table}
                WHERE producer_company_id = ?
                  AND representative_company_id = ?
                  AND status = 'active'
                  AND start_date <= ? AND end_date >= ?
                LIMIT 1";

        $ag = Database::fetchOne($sql, [$producerCompanyId, $repCompanyId, $today, $today]);
        if (!$ag) {
            return null;
        }

        if ($countryCode !== null) {
            $countries = !empty($ag['authorized_countries']) ? (array)json_decode((string)$ag['authorized_countries'], true) : [];
            if (!in_array(strtoupper($countryCode), array_map('strtoupper', $countries), true)) {
                return null;
            }
        }

        return $ag;
    }
}
