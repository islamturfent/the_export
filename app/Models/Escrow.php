<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Escrow extends Model
{
    protected string $table = 'escrow_accounts';

    public function getOrCreateForOrder(int $orderId): array
    {
        $existing = Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE order_id = ?",
            [$orderId]
        );

        if ($existing) {
            return $existing;
        }

        $order = Database::fetchOne(
            "SELECT id, buyer_company_id, supplier_company_id, total_amount, currency
             FROM orders WHERE id = ?",
            [$orderId]
        );

        if (!$order) {
            throw new \RuntimeException("Order not found.");
        }

        Database::execute(
            "INSERT INTO {$this->table} (order_id, buyer_company_id, supplier_company_id, total_amount, held_amount, currency, status)
             VALUES (?, ?, ?, ?, 0.00, ?, 'pending_deposit')",
            [
                $orderId,
                $order['buyer_company_id'],
                $order['supplier_company_id'],
                $order['total_amount'],
                $order['currency'] ?? 'USD'
            ]
        );

        $id = (int)Database::lastInsertId();
        return Database::fetchOne("SELECT * FROM {$this->table} WHERE id = ?", [$id]);
    }

    public function depositFunds(int $escrowId, float $amount, int $userId, string $refCode, ?string $notes = null): bool
    {
        $escrow = Database::fetchOne("SELECT * FROM {$this->table} WHERE id = ?", [$escrowId]);
        if (!$escrow) return false;

        $newHeld = (float)$escrow['held_amount'] + $amount;
        $status = $newHeld >= (float)$escrow['total_amount'] ? 'funded' : 'pending_deposit';

        Database::execute(
            "UPDATE {$this->table} SET `held_amount` = ?, `status` = ? WHERE id = ?",
            [$newHeld, $status, $escrowId]
        );

        // Record transaction ledger
        Database::execute(
            "INSERT INTO escrow_transactions (escrow_account_id, transaction_type, amount, currency, reference_code, initiated_by, status, notes)
             VALUES (?, 'deposit', ?, ?, ?, ?, 'completed', ?)",
            [
                $escrowId,
                $amount,
                $escrow['currency'],
                $refCode,
                $userId,
                $notes
            ]
        );

        return true;
    }

    public function releaseMilestone(int $escrowId, int $milestoneId, float $amount, int $userId, ?string $notes = null): bool
    {
        $escrow = Database::fetchOne("SELECT * FROM {$this->table} WHERE id = ?", [$escrowId]);
        if (!$escrow) return false;

        if ((float)$escrow['held_amount'] < $amount) {
            throw new \RuntimeException("Insufficient held escrow funds to release milestone.");
        }

        $newHeld = max(0.0, (float)$escrow['held_amount'] - $amount);
        $newReleased = (float)$escrow['released_amount'] + $amount;
        $status = $newHeld == 0.0 ? 'fully_released' : 'partially_released';

        Database::execute(
            "UPDATE {$this->table} SET `held_amount` = ?, `released_amount` = ?, `status` = ? WHERE id = ?",
            [$newHeld, $newReleased, $status, $escrowId]
        );

        // Record transaction
        $refCode = 'ESC-REL-' . bin2hex(random_bytes(6));
        Database::execute(
            "INSERT INTO escrow_transactions (escrow_account_id, order_milestone_id, transaction_type, amount, currency, reference_code, initiated_by, status, notes)
             VALUES (?, ?, 'milestone_release', ?, ?, ?, ?, 'completed', ?)",
            [
                $escrowId,
                $milestoneId,
                $amount,
                $escrow['currency'],
                $refCode,
                $userId,
                $notes
            ]
        );

        // Credit supplier wallet automatically!
        $walletModel = new Wallet();
        $walletModel->addFunds(
            (int)$escrow['supplier_company_id'],
            $escrow['currency'],
            $amount,
            'escrow_payout',
            $refCode,
            "Escrow Milestone Payout for Order #{$escrow['order_id']}"
        );

        return true;
    }

    public function refundBuyer(int $escrowId, float $amount, int $userId, string $notes): bool
    {
        $escrow = Database::fetchOne("SELECT * FROM {$this->table} WHERE id = ?", [$escrowId]);
        if (!$escrow) return false;

        $newHeld = max(0.0, (float)$escrow['held_amount'] - $amount);
        $newRefunded = (float)$escrow['refunded_amount'] + $amount;
        $status = 'refunded';

        Database::execute(
            "UPDATE {$this->table} SET `held_amount` = ?, `refunded_amount` = ?, `status` = ? WHERE id = ?",
            [$newHeld, $newRefunded, $status, $escrowId]
        );

        $refCode = 'ESC-REF-' . bin2hex(random_bytes(6));
        Database::execute(
            "INSERT INTO escrow_transactions (escrow_account_id, transaction_type, amount, currency, reference_code, initiated_by, status, notes)
             VALUES (?, 'refund', ?, ?, ?, ?, 'completed', ?)",
            [
                $escrowId,
                $amount,
                $escrow['currency'],
                $refCode,
                $userId,
                $notes
            ]
        );

        // Credit buyer wallet
        $walletModel = new Wallet();
        $walletModel->addFunds(
            (int)$escrow['buyer_company_id'],
            $escrow['currency'],
            $amount,
            'refund',
            $refCode,
            "Escrow Dispute Refund for Order #{$escrow['order_id']}: {$notes}"
        );

        return true;
    }

    public function getByCompany(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT ea.*, o.order_number, o.incoterm,
                    buyer.name as buyer_name, supplier.name as supplier_name
             FROM {$this->table} ea
             INNER JOIN orders o ON o.id = ea.order_id
             INNER JOIN companies buyer ON buyer.id = ea.buyer_company_id
             INNER JOIN companies supplier ON supplier.id = ea.supplier_company_id
             WHERE ea.buyer_company_id = ? OR ea.supplier_company_id = ?
             ORDER BY ea.id DESC",
            [$companyId, $companyId]
        );
    }

    public function getTransactions(int $escrowId): array
    {
        return Database::fetchAll(
            "SELECT etx.*, u.first_name, u.last_name
             FROM escrow_transactions etx
             INNER JOIN users u ON u.id = etx.initiated_by
             WHERE etx.escrow_account_id = ?
             ORDER BY etx.id DESC",
            [$escrowId]
        );
    }
}
