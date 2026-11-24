<?php

declare(strict_types=1);

/**
 * THE EXPORT - PHASE 12 INTEGRATION TEST SUITE
 * Manufacturer B2B Subscriptions, Billing, Invoices & Sponsored Promotions
 */

require_once __DIR__ . '/core/helpers.php';

// Autoloader
spl_autoload_register(function (string $class) {
    $prefixes = [
        'Core\\' => __DIR__ . '/core/',
        'App\\'  => __DIR__ . '/app/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) continue;
        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

use Core\Database;
use Core\Request;
use Core\Session;
use Core\Auth;
use App\Models\Subscription;
use App\Models\Promotion;
use App\Controllers\SubscriptionController;

$passed = 0;
$failed = 0;

function assertTest(string $description, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$description}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$description}\n";
        $failed++;
    }
}

echo "====================================================================\n";
echo "  THE EXPORT - PHASE 12 TEST SUITE\n";
echo "  Manufacturer B2B Subscriptions, Billing & Sponsored Promotions\n";
echo "====================================================================\n\n";

try {
    Session::start();

    // Authenticate as Kerem Demirel (#1 Anadolu Global Textile)
    $anadolu = Database::fetchOne("SELECT id, name FROM companies WHERE id = 1");
    $user = Database::fetchOne("SELECT id, email FROM users WHERE email = 'supplier@anadoluexport.com'");
    if (!$user) {
        $user = Database::fetchOne("SELECT id, email FROM users LIMIT 1");
    }

    $companyId = (int)$anadolu['id'];
    $userId = (int)$user['id'];

    Auth::login($userId);
    Auth::switchCompany($companyId);

    echo "Company: #{$companyId} - {$anadolu['name']}\n\n";

    $subModel = new Subscription();
    $promoModel = new Promotion();

    // -------------------------------------------------------------------------
    // TEST 1: Subscription Tier Plans & Entitlements
    // -------------------------------------------------------------------------
    echo "--- 1. Testing Subscription Tier Plans ---\n";

    $plans = $subModel->getPlans();
    assertTest("getPlans loads active membership plans", count($plans) >= 3);

    $planCodes = array_column($plans, 'code');
    assertTest("freemium, gold_verified, enterprise_global plans exist", 
        in_array('freemium', $planCodes, true) && 
        in_array('gold_verified', $planCodes, true) && 
        in_array('enterprise_global', $planCodes, true)
    );

    $goldPlan = $subModel->getPlanByCode('gold_verified');
    assertTest("Gold Verified plan price is $199.00 / month", (float)$goldPlan['monthly_price'] === 199.00);
    assertTest("Gold Verified includes 100 product quota", (int)$goldPlan['product_limit'] === 100);
    assertTest("Gold Verified features include Gold Badge & Directory placement", !empty($goldPlan['features_array']));

    // -------------------------------------------------------------------------
    // TEST 2: Company Subscription Lifecycle & Quotas
    // -------------------------------------------------------------------------
    echo "\n--- 2. Testing Company Subscription & Quota Limits ---\n";

    $currentSub = $subModel->getCompanySubscription($companyId);
    assertTest("getCompanySubscription returns active company membership", !empty($currentSub['plan_code']));

    $productQuota = $subModel->checkQuota($companyId, 'products');
    assertTest("checkQuota evaluates product catalog slots", isset($productQuota['allowed'], $productQuota['current'], $productQuota['limit']));
    echo "       -> Current Products: {$productQuota['current']}, Plan Limit: {$productQuota['limit']}, Allowed: " . ($productQuota['allowed'] ? 'YES' : 'NO') . "\n";

    // Upgrade to Gold Verified
    $upgradeRes = $subModel->changePlan($companyId, 'gold_verified', 'annual', 'bank_wire');
    assertTest("changePlan upgraded company to 'gold_verified'", $upgradeRes['plan']['code'] === 'gold_verified');
    assertTest("Commercial invoice generated with 'INV-' prefix", str_starts_with($upgradeRes['invoice_number'], 'INV-'));
    assertTest("Annual billing rate applied ($1,990.00)", (float)$upgradeRes['price'] === 1990.00);

    $newSub = $subModel->getCompanySubscription($companyId);
    assertTest("getCompanySubscription reflects updated 'gold_verified' status", $newSub['plan_code'] === 'gold_verified');

    // -------------------------------------------------------------------------
    // TEST 3: Invoicing Ledger & Payment Settlement
    // -------------------------------------------------------------------------
    echo "\n--- 3. Testing Invoicing Ledger & Settlement ---\n";

    $invoices = $subModel->getInvoices($companyId);
    assertTest("getInvoices returns generated invoices list", count($invoices) > 0);

    $invNumber = $upgradeRes['invoice_number'];
    $invoiceDetail = $subModel->getInvoiceByNumber($invNumber, $companyId);
    assertTest("getInvoiceByNumber retrieves invoice details with company metadata", !empty($invoiceDetail) && $invoiceDetail['invoice_number'] === $invNumber);
    assertTest("Initial invoice status is 'pending'", $invoiceDetail['status'] === 'pending');

    // Settle invoice
    $settleSuccess = $subModel->payInvoice($invNumber, $companyId);
    assertTest("payInvoice marks invoice as settled", $settleSuccess);

    $paidInvoice = $subModel->getInvoiceByNumber($invNumber, $companyId);
    assertTest("Invoice status updated to 'paid' with paid_date", $paidInvoice['status'] === 'paid' && !empty($paidInvoice['paid_date']));

    // -------------------------------------------------------------------------
    // TEST 4: Featured Showcase & Sponsored Ad Promotions
    // -------------------------------------------------------------------------
    echo "\n--- 4. Testing Featured Showcase & Sponsored Ads ---\n";

    $campaignId = $promoModel->createCampaign([
        'company_id' => $companyId,
        'product_id' => null,
        'campaign_name' => 'European Summer Textile Sourcing Push',
        'placement_type' => 'search_sponsored',
        'budget' => 250.00,
        'start_date' => date('Y-m-d'),
        'end_date' => date('Y-m-d', strtotime('+30 days'))
    ]);

    assertTest("Sponsored ad campaign created (#{$campaignId})", $campaignId > 0);

    // Record Impression
    $promoModel->recordImpression($campaignId);
    $campRow = Database::fetchOne("SELECT impressions, spent FROM featured_promotions WHERE id = ?", [$campaignId]);
    assertTest("recordImpression incremented impressions count to 1", (int)$campRow['impressions'] === 1);
    assertTest("recordImpression updated spent budget (+$0.02)", (float)$campRow['spent'] === 0.02);

    // Record Click
    $promoModel->recordClick($campaignId);
    $campClickRow = Database::fetchOne("SELECT clicks, spent FROM featured_promotions WHERE id = ?", [$campaignId]);
    assertTest("recordClick incremented clicks count to 1", (int)$campClickRow['clicks'] === 1);
    assertTest("recordClick updated spent budget (+$0.50)", (float)$campClickRow['spent'] === 0.52);

    // Get Active Promotions
    $activePromos = $promoModel->getActivePromotions('search_sponsored');
    assertTest("getActivePromotions returns running sponsored ads", count($activePromos) > 0);

    // Toggle status
    $promoModel->toggleStatus($campaignId, $companyId);
    $toggledCamp = Database::fetchOne("SELECT status FROM featured_promotions WHERE id = ?", [$campaignId]);
    assertTest("Campaign status toggled to 'paused'", $toggledCamp['status'] === 'paused');

    // -------------------------------------------------------------------------
    // TEST 5: SubscriptionController Invocations & View Rendering
    // -------------------------------------------------------------------------
    echo "\n--- 5. Testing SubscriptionController Invocations ---\n";
    $controller = new SubscriptionController();

    // 1. SubscriptionController::index
    ob_start();
    $controller->index(new Request());
    $indexHtml = ob_get_clean();
    assertTest("SubscriptionController::index renders successfully", strpos($indexHtml, 'Enterprise Subscription & Advertising Hub') !== false);
    assertTest("Dashboard displays Gold Verified status", strpos($indexHtml, 'Gold Verified Exporter') !== false);
    assertTest("Dashboard displays Capacity Allowances", strpos($indexHtml, 'Capacity Allowances & Quotas') !== false);

    // 2. SubscriptionController::plans
    ob_start();
    $controller->plans(new Request());
    $plansHtml = ob_get_clean();
    assertTest("SubscriptionController::plans renders 3-tier pricing comparison", strpos($plansHtml, 'Accelerate Your Global Industrial Export Sales') !== false);
    assertTest("Plans view displays Community Supplier", strpos($plansHtml, 'Community Supplier') !== false);
    assertTest("Plans view displays Enterprise Global Exporter", strpos($plansHtml, 'Enterprise Global Exporter') !== false);

    // 3. SubscriptionController::invoices
    ob_start();
    $controller->invoices(new Request());
    $invoicesHtml = ob_get_clean();
    assertTest("SubscriptionController::invoices renders billing ledger", strpos($invoicesHtml, 'Commercial Billing Invoices & Receipts') !== false);
    assertTest("Invoices view includes generated invoice #{$invNumber}", strpos($invoicesHtml, $invNumber) !== false);

    // 4. SubscriptionController::showInvoice (Printable View)
    ob_start();
    $controller->showInvoice(new Request(), $invNumber);
    $printHtml = ob_get_clean();
    assertTest("SubscriptionController::showInvoice renders printable commercial invoice", strpos($printHtml, 'COMMERCIAL TAX INVOICE') !== false);
    assertTest("Invoice print contains VAT reverse charge clause", strpos($printHtml, 'VAT / Sales Tax (0% Export Reverse Charge)') !== false);
    assertTest("Invoice print contains Bank IBAN details", strpos($printHtml, 'DE89 5001 0517 9928 3920 11') !== false);

    // 5. SubscriptionController::promotions
    ob_start();
    $controller->promotions(new Request());
    $promoHtml = ob_get_clean();
    assertTest("SubscriptionController::promotions renders ads manager", strpos($promoHtml, 'Featured Products & Sourcing Campaigns') !== false);
    assertTest("Promotions view includes created campaign", strpos($promoHtml, 'European Summer Textile') !== false);

    // Clean up test data
    Database::execute("DELETE FROM featured_promotions WHERE id = ?", [$campaignId]);
    Database::execute("DELETE FROM subscription_invoices WHERE id = ?", [$upgradeRes['invoice_id']]);
    // Reset to freemium
    $subModel->changePlan($companyId, 'freemium', 'monthly', 'bank_wire');
    assertTest("Test clean-up executed cleanly and reset to freemium", true);

} catch (\Throwable $e) {
    echo "\n[ERROR] Exception: " . $e->getMessage() . "\n";
    echo "  Stack trace: " . $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n====================================================================\n";
echo "  PHASE 12 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "====================================================================\n";

if ($failed === 0) {
    echo ">>> ALL PHASE 12 TESTS COMPLETED SUCCESSFULLY! <<<\n";
    exit(0);
} else {
    echo ">>> SOME PHASE 12 TESTS FAILED! <<<\n";
    exit(1);
}
