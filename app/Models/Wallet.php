<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Model;

class Wallet extends Model
{
    protected string $table = 'wallets';

    public function getOrCreate(int $companyId): array
    {
        $existing = Database::fetchOne(
            "SELECT * FROM {$this->table} WHERE company_id = ?",
            [$companyId]
        );

        if ($existing) {
            return $existing;
        }

        Database::execute(
            "INSERT INTO {$this->table} (company_id, balance_usd, balance_eur, balance_gbp, balance_try, status)
             VALUES (?, 0.00, 0.00, 0.00, 0.00, 'active')",
            [$companyId]
        );

        $id = (int)Database::lastInsertId();
        return Database::fetchOne("SELECT * FROM {$this->table} WHERE id = ?", [$id]);
    }

    public function addFunds(
        int $companyId,
        string $currency,
        float $amount,
        string $type,
        string $reference,
        ?string $notes = null
    ): bool {
        $wallet = $this->getOrCreate($companyId);
        $col = $this->getBalanceColumn($currency);

        $currentBalance = (float)$wallet[$col];
        $newBalance = round($currentBalance + $amount, 2);

        Database::execute(
            "UPDATE {$this->table} SET `{$col}` = ? WHERE id = ?",
            [$newBalance, $wallet['id']]
        );

        Database::execute(
            "INSERT INTO wallet_transactions (wallet_id, company_id, type, amount, currency, balance_after, reference, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', ?)",
            [
                $wallet['id'],
                $companyId,
                $type,
                $amount,
                strtoupper($currency),
                $newBalance,
                $reference,
                $notes
            ]
        );

        return true;
    }

    public function deductFunds(
        int $companyId,
        string $currency,
        float $amount,
        string $type,
        string $reference,
        ?string $notes = null
    ): bool {
        $wallet = $this->getOrCreate($companyId);
        $col = $this->getBalanceColumn($currency);

        $currentBalance = (float)$wallet[$col];
        if ($currentBalance < $amount) {
            throw new \RuntimeException("Insufficient {$currency} balance in enterprise wallet.");
        }

        $newBalance = round($currentBalance - $amount, 2);

        Database::execute(
            "UPDATE {$this->table} SET `{$col}` = ? WHERE id = ?",
            [$newBalance, $wallet['id']]
        );

        Database::execute(
            "INSERT INTO wallet_transactions (wallet_id, company_id, type, amount, currency, balance_after, reference, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', ?)",
            [
                $wallet['id'],
                $companyId,
                $type,
                -$amount,
                strtoupper($currency),
                $newBalance,
                $reference,
                $notes
            ]
        );

        return true;
    }

    public function getTransactions(int $companyId, int $limit = 30): array
    {
        return Database::fetchAll(
            "SELECT * FROM wallet_transactions WHERE company_id = ? ORDER BY id DESC LIMIT ?",
            [$companyId, $limit]
        );
    }

    private function getBalanceColumn(string $currency): string
    {
        return match (strtoupper($currency)) {
            'EUR' => 'balance_eur',
            'GBP' => 'balance_gbp',
            'TRY' => 'balance_try',
            default => 'balance_usd',
        };
    }
}
