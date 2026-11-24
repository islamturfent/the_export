<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Quotation extends Model
{
    protected string $table = 'quotations';

    public function getForRfq(int $rfqId): array
    {
        return Database::fetchAll(
            "SELECT q.*, c.name as supplier_company_name, c.slug as supplier_slug, c.country_code, c.city,
                    c.verification_status, c.verification_badge,
                    u.first_name as supplier_contact_first, u.last_name as supplier_contact_last,
                    (SELECT COUNT(*) FROM quotation_revisions qr WHERE qr.quotation_id = q.id) as revision_count
             FROM {$this->table} q
             INNER JOIN companies c ON c.id = q.supplier_company_id
             INNER JOIN users u ON u.id = q.supplier_user_id
             WHERE q.rfq_id = ?
             ORDER BY q.unit_price ASC, q.id ASC",
            [$rfqId]
        );
    }

    public function getForSupplier(int $supplierCompanyId): array
    {
        return Database::fetchAll(
            "SELECT q.*, r.title as rfq_title, r.slug as rfq_slug, r.quantity, r.quantity_unit,
                    r.is_confidential, r.destination_country, r.status as rfq_status,
                    c.name as buyer_company_name
             FROM {$this->table} q
             INNER JOIN rfqs r ON r.id = q.rfq_id
             INNER JOIN companies c ON c.id = r.company_id
             WHERE q.supplier_company_id = ?
             ORDER BY q.id DESC",
            [$supplierCompanyId]
        );
    }

    public function createRevision(int $quotationId, float $unitPrice, float $totalPrice, int $leadTimeDays, ?string $notes): void
    {
        $current = $this->find($quotationId);
        if (!$current) {
            return;
        }

        // 1. Record existing version in quotation_revisions
        Database::query(
            "INSERT INTO quotation_revisions (quotation_id, revision_number, unit_price, total_price, lead_time_days, notes)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$quotationId, (int)$current['version'], (float)$current['unit_price'], (float)$current['total_price'], (int)$current['lead_time_days'], $current['notes']]
        );

        // 2. Update quotation with new version
        $newVersion = (int)$current['version'] + 1;
        Database::query(
            "UPDATE {$this->table}
             SET version = ?, unit_price = ?, total_price = ?, lead_time_days = ?, notes = ?, status = 'revised'
             WHERE id = ?",
            [$newVersion, $unitPrice, $totalPrice, $leadTimeDays, $notes, $quotationId]
        );
    }

    public function acceptQuotation(int $quotationId): void
    {
        $quote = $this->find($quotationId);
        if (!$quote) {
            return;
        }

        Database::beginTransaction();
        try {
            // 1. Mark this quote accepted
            Database::query("UPDATE {$this->table} SET status = 'accepted' WHERE id = ?", [$quotationId]);

            // 2. Mark competing quotes rejected
            Database::query(
                "UPDATE {$this->table} SET status = 'rejected', rejection_reason = 'Another quotation was accepted by the buyer'
                 WHERE rfq_id = ? AND id != ?",
                [$quote['rfq_id'], $quotationId]
            );

            // 3. Mark RFQ awarded
            Database::query("UPDATE rfqs SET status = 'awarded' WHERE id = ?", [$quote['rfq_id']]);

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function rejectQuotation(int $quotationId, ?string $reason): void
    {
        Database::query(
            "UPDATE {$this->table} SET status = 'rejected', rejection_reason = ? WHERE id = ?",
            [$reason ?? 'Quotation did not meet procurement terms', $quotationId]
        );
    }
}
