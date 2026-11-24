<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use Core\Session;

class CurrencyConverter
{
    private static ?array $cachedRates = null;

    /**
     * Get all supported exchange rates from database
     */
    public function getAllCurrencies(): array
    {
        if (self::$cachedRates === null) {
            $rows = Database::fetchAll("SELECT * FROM exchange_rates ORDER BY is_base DESC, currency_code ASC");
            self::$cachedRates = [];
            foreach ($rows as $r) {
                self::$cachedRates[$r['currency_code']] = $r;
            }
        }
        return self::$cachedRates;
    }

    /**
     * Get rate relative to 1 USD
     */
    public function getRate(string $code): float
    {
        $rates = $this->getAllCurrencies();
        $code = strtoupper(trim($code));
        return isset($rates[$code]) ? (float)$rates[$code]['rate_to_usd'] : 1.0;
    }

    /**
     * Get currency symbol
     */
    public function getSymbol(string $code): string
    {
        $rates = $this->getAllCurrencies();
        $code = strtoupper(trim($code));
        return isset($rates[$code]) ? $rates[$code]['symbol'] : '$';
    }

    /**
     * Convert an amount between any two supported currencies
     */
    public function convert(float $amount, string $from, string $to): float
    {
        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));

        if ($from === $to || $amount == 0.0) {
            return $amount;
        }

        $fromRate = $this->getRate($from); // Rate to 1 USD (e.g. EUR = 0.92 means 1 USD = 0.92 EUR)
        $toRate = $this->getRate($to);     // Rate to 1 USD (e.g. TRY = 34.50 means 1 USD = 34.50 TRY)

        // Convert from source to USD base first
        $amountInUsd = $fromRate > 0 ? ($amount / $fromRate) : $amount;

        // Convert from USD to target currency
        return round($amountInUsd * $toRate, 2);
    }

    /**
     * Format amount with currency symbol
     */
    public function format(float $amount, string $currency): string
    {
        $currency = strtoupper(trim($currency));
        $symbol = $this->getSymbol($currency);
        return $symbol . ' ' . number_format($amount, 2);
    }

    /**
     * Store preferred currency in session
     */
    public static function setUserCurrency(string $currency): void
    {
        $currency = strtoupper(trim($currency));
        Session::set('user_currency', $currency);
    }

    /**
     * Retrieve preferred currency from session (defaults to USD)
     */
    public static function getUserCurrency(): string
    {
        return strtoupper((string)Session::get('user_currency', 'USD'));
    }

    /**
     * Update exchange rate
     */
    public function updateRate(string $code, float $rateToUsd): bool
    {
        self::$cachedRates = null;
        return Database::execute(
            "UPDATE exchange_rates SET rate_to_usd = ?, updated_at = NOW() WHERE currency_code = ?",
            [$rateToUsd, strtoupper(trim($code))]
        );
    }
}
