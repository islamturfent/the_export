<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;

class Subscription
{
    /**
     * Get all active subscription tier plans
     */
    public function getPlans(): array
    {
        $plans = Database::fetchAll("SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY monthly_price ASC");
        foreach ($plans as &$p) {
            $p['features_array'] = !empty($p['features']) ? json_decode($p['features'], true) : [];
        }
        return $plans;
    }

    /**
     * Get plan by code
     */
    public function getPlanByCode(string $code): ?array
    {
        $plan = Database::fetchOne("SELECT * FROM subscription_plans WHERE code = ?", [trim($code)]);
        if ($plan) {
            $plan['features_array'] = !empty($plan['features']) ? json_decode($plan['features'], true) : [];
        }
        return $plan;
    }

    /**
     * Get current active subscription for a company (defaults to freemium if none)
     */
    public function getCompanySubscription(int $companyId): array
    {
        $sub = Database::fetchOne(
            "SELECT cs.*, sp.code as plan_code, sp.name as plan_name, sp.product_limit,
                    sp.rfq_monthly_limit, sp.features, sp.monthly_price, sp.annual_price
             FROM company_subscriptions cs
             INNER JOIN subscription_plans sp ON sp.id = cs.plan_id
             WHERE cs.company_id = ?
             LIMIT 1",
            [$companyId]
        );

        if (!$sub) {
            // Auto initialize freemium plan
            $freemiumPlan = $this->getPlanByCode('freemium');
            $planId = $freemiumPlan ? (int)$freemiumPlan['id'] : 1;

            Database::execute("
                INSERT INTO company_subscriptions (company_id, plan_id, billing_cycle, status, started_at, expires_at)
                VALUES (?, ?, 'monthly', 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR))
                ON DUPLICATE KEY UPDATE updated_at = NOW()
            ", [$companyId, $planId]);

            return $this->getCompanySubscription($companyId);
        }

        $sub['features_array'] = !empty($sub['features']) ? json_decode($sub['features'], true) : [];
        return $sub;
    }

    /**
     * Change / Upgrade company subscription tier
     */
    public function changePlan(int $companyId, string $planCode, string $billingCycle = 'monthly', string $paymentMethod = 'bank_wire'): array
    {
        $plan = $this->getPlanByCode($planCode);
        if (!$plan) {
            throw new \InvalidArgumentException("Invalid subscription plan code: {$planCode}");
        }

        $billingCycle = in_array($billingCycle, ['monthly', 'annual'], true) ? $billingCycle : 'monthly';
        $price = $billingCycle === 'annual' ? (float)$plan['annual_price'] : (float)$plan['monthly_price'];
        $durationInterval = $billingCycle === 'annual' ? '1 YEAR' : '1 MONTH';

        // Update company subscription
        Database::execute("
            INSERT INTO company_subscriptions (company_id, plan_id, billing_cycle, status, started_at, expires_at)
            VALUES (?, ?, ?, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL {$durationInterval}))
            ON DUPLICATE KEY UPDATE
                plan_id = VALUES(plan_id),
                billing_cycle = VALUES(billing_cycle),
                status = 'active',
                started_at = CURDATE(),
                expires_at = DATE_ADD(CURDATE(), INTERVAL {$durationInterval}),
                updated_at = NOW()
        ", [$companyId, (int)$plan['id'], $billingCycle]);

        // Generate commercial invoice
        $invoiceNumber = 'INV-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $isFree = $price == 0.00;
        $status = $isFree ? 'paid' : 'pending';
        $paidDate = $isFree ? date('Y-m-d') : null;

        $invoiceId = Database::insert('subscription_invoices', [
            'company_id' => $companyId,
            'invoice_number' => $invoiceNumber,
            'plan_id' => (int)$plan['id'],
            'amount' => $price,
            'tax_amount' => 0.00,
            'total_amount' => $price,
            'currency' => $plan['currency'] ?? 'USD',
            'billing_cycle' => $billingCycle,
            'payment_method' => $paymentMethod,
            'status' => $status,
            'issued_date' => date('Y-m-d'),
            'paid_date' => $paidDate
        ]);

        return [
            'plan' => $plan,
            'invoice_id' => $invoiceId,
            'invoice_number' => $invoiceNumber,
            'price' => $price,
            'status' => $status
        ];
    }

    /**
     * Check resource quota limits for a company (e.g. products)
     */
    public function checkQuota(int $companyId, string $resourceType = 'products'): array
    {
        $sub = $this->getCompanySubscription($companyId);

        if ($resourceType === 'products') {
            $limit = (int)$sub['product_limit']; // -1 means unlimited
            $currentCount = (int)Database::fetchOne(
                "SELECT COUNT(*) as total FROM products WHERE company_id = ? AND status != 'archived'",
                [$companyId]
            )['total'];

            $allowed = ($limit === -1) || ($currentCount < $limit);

            return [
                'resource' => 'products',
                'current' => $currentCount,
                'limit' => $limit,
                'is_unlimited' => ($limit === -1),
                'allowed' => $allowed
            ];
        }

        return ['allowed' => true, 'current' => 0, 'limit' => -1];
    }

    /**
     * Get all invoices for a company
     */
    public function getInvoices(int $companyId): array
    {
        return Database::fetchAll(
            "SELECT si.*, sp.name as plan_name, sp.code as plan_code
             FROM subscription_invoices si
             INNER JOIN subscription_plans sp ON sp.id = si.plan_id
             WHERE si.company_id = ?
             ORDER BY si.id DESC",
            [$companyId]
        );
    }

    /**
     * Get single invoice details
     */
    public function getInvoiceByNumber(string $invoiceNumber, int $companyId): ?array
    {
        return Database::fetchOne(
            "SELECT si.*, sp.name as plan_name, c.name as company_name, c.address as company_address,
                    c.tax_number as company_tax, c.country_code as company_country
             FROM subscription_invoices si
             INNER JOIN subscription_plans sp ON sp.id = si.plan_id
             INNER JOIN companies c ON c.id = si.company_id
             WHERE si.invoice_number = ? AND si.company_id = ?",
            [trim($invoiceNumber), $companyId]
        );
    }

    /**
     * Mark an invoice as paid (settled via wire or enterprise card)
     */
    public function payInvoice(string $invoiceNumber, int $companyId): bool
    {
        return Database::execute(
            "UPDATE subscription_invoices SET status = 'paid', paid_date = CURDATE() WHERE invoice_number = ? AND company_id = ?",
            [trim($invoiceNumber), $companyId]
        );
    }
}
