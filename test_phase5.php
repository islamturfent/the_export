<?php

declare(strict_types=1);

// CLI Test Suite for Phase 5: Commercial Representatives, Exclusive Distributors & Partners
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

use App\Models\AgencyAgreement;
use App\Models\RepresentativePayout;
use Core\Database;

$passed = 0;
$failed = 0;

function assertTest(string $description, bool $condition): void {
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
echo "  THE EXPORT - PHASE 5 TEST SUITE\n";
echo "  Commercial Representatives, Distributors & Commission Ledger\n";
echo "====================================================================\n\n";

try {
    $pdo = Database::getConnection();

    // 1. Identify Test Entities
    $anadolu = Database::fetchOne("SELECT id, name FROM companies WHERE slug = 'anadolu-global-textile'");
    $bosphorus = Database::fetchOne("SELECT id, name FROM companies WHERE slug = 'bosphorus-goods'");
    $bavaria = Database::fetchOne("SELECT id, name, company_type FROM companies WHERE slug = 'bavaria-trade-agents'");
    $nordic = Database::fetchOne("SELECT id, name FROM companies WHERE slug = 'nordic-sourcing-gmbh'");

    $anadoluId = (int)$anadolu['id'];
    $bosphorusId = (int)$bosphorus['id'];
    $bavariaId = (int)$bavaria['id'];
    $nordicId = (int)$nordic['id'];

    $agreementModel = new AgencyAgreement();
    $payoutModel = new RepresentativePayout();

    // -------------------------------------------------------------
    // Test 1: Partner Directory Discovery & Typing
    // -------------------------------------------------------------
    echo "1. Commercial Partner Directory & Category Discovery:\n";
    assertTest("Representative company exists with type 'agent_representative'", !empty($bavaria) && $bavaria['company_type'] === 'agent_representative');

    $partnersDe = Database::fetchAll("
        SELECT id, name, country_code FROM companies
        WHERE country_code = 'DE'
          AND (company_type IN ('agent_representative', 'distributor', 'trading_company') OR secondary_types LIKE '%agent_representative%' OR secondary_types LIKE '%distributor%')
    ");
    assertTest("Directory filter finds German commercial partner (found " . count($partnersDe) . ")", count($partnersDe) >= 1);

    // -------------------------------------------------------------
    // Test 2: Exclusive Agency Agreement & Territory Authorization
    // -------------------------------------------------------------
    echo "\n2. Agency Agreement Lifecycle & Territory Exclusivity:\n";
    $agreement = $agreementModel->findActiveAgreement($anadoluId, $bavariaId);
    assertTest("Active representation agreement retrieved between Anadolu (#{$anadoluId}) and Bavaria (#{$bavariaId})", !empty($agreement));
    assertTest("Agreement type is marked 'exclusive'", $agreement['agreement_type'] === 'exclusive');

    // Check territory authorization
    $authGermany = $agreementModel->findActiveAgreement($anadoluId, $bavariaId, 'DE');
    $authJapan = $agreementModel->findActiveAgreement($anadoluId, $bavariaId, 'JP');
    assertTest("Representative Bavaria is authorized for Germany ('DE')", !empty($authGermany));
    assertTest("Representative Bavaria is NOT authorized for Japan ('JP')", empty($authJapan));

    // -------------------------------------------------------------
    // Test 3: Multi-Producer Representation with Strict Isolation
    // -------------------------------------------------------------
    echo "\n3. Multi-Producer Representation with Strict Commercial Data Isolation:\n";
    // Representative Bavaria establishes a 2nd representation agreement with Bosphorus Med Goods
    $agreement2Id = $agreementModel->createAgreement([
        'producer_company_id' => $bosphorusId,
        'representative_company_id' => $bavariaId,
        'agreement_type' => 'non_exclusive',
        'authorized_countries' => ['FR', 'IT', 'ES'],
        'authorized_sectors' => 'olive_oil_food',
        'commission_type' => 'percentage',
        'commission_rate' => 6.50,
        'start_date' => date('Y-m-d'),
        'end_date' => date('Y-m-d', strtotime('+1 year')),
        'status' => 'active',
        'terms_conditions' => 'Mediterranean food distribution in Southern Europe.'
    ]);
    assertTest("Representative successfully established 2nd agreement with Bosphorus (#{$agreement2Id})", $agreement2Id > 0);

    // Verify representative can see both agreements
    $repAgreements = $agreementModel->getByCompany($bavariaId);
    assertTest("Representative portfolio lists both represented producers (total: " . count($repAgreements) . ")", count($repAgreements) >= 2);

    // CRITICAL ROADMAP CHECK: Anadolu CANNOT view or access Bosphorus's representation agreement
    $anadoluSnoopCheck = $agreementModel->findById($agreement2Id, $anadoluId);
    assertTest("Producer Anadolu CANNOT view or access Bosphorus's commercial agreement (Strict producer isolation confirmed)", empty($anadoluSnoopCheck));

    // -------------------------------------------------------------
    // Test 4: Commission Calculation & Settlement Workflow
    // -------------------------------------------------------------
    echo "\n4. Commission Calculation & Settlement Workflow:\n";
    $payoutId = $payoutModel->createPayout([
        'agreement_id' => $agreement2Id,
        'producer_company_id' => $bosphorusId,
        'representative_company_id' => $bavariaId,
        'order_reference' => 'TEST-ORD-PARIS-2026',
        'deal_amount' => 100000.00,
        'commission_amount' => 6500.00, // 6.5% of $100k
        'currency' => 'USD',
        'status' => 'pending',
        'notes' => 'Bulk Organic Extra Virgin Olive Oil shipment to Carrefour Paris.'
    ]);
    assertTest("Commission payout claim logged for $6,500.00 (ID: {$payoutId})", $payoutId > 0);

    // Producer reviews and approves claim
    $approved = $payoutModel->updateStatus($payoutId, $bosphorusId, 'approved');
    assertTest("Producer Bosphorus approved commission payout claim", $approved === true);

    // Producer marks as paid
    $paid = $payoutModel->updateStatus($payoutId, $bosphorusId, 'paid', date('Y-m-d'));
    assertTest("Producer Bosphorus marked commission as paid/settled", $paid === true);

    $finalPayout = $payoutModel->findById($payoutId, $bosphorusId);
    assertTest("Final payout record confirms status = 'paid' and settlement date recorded", $finalPayout['status'] === 'paid' && !empty($finalPayout['payment_date']));

    // -------------------------------------------------------------
    // Test 5: Financial Metrics & Ledger Aggregation
    // -------------------------------------------------------------
    echo "\n5. Representative Financial Ledger Metrics:\n";
    $repMetrics = $payoutModel->calculateMetrics($bavariaId);
    assertTest("Representative metrics calculate total earned >= $22,000 ($15,500 + $6,500)", (float)$repMetrics['total_earned'] >= 22000.00);
    assertTest("Representative metrics calculate paid out >= $6,500", (float)$repMetrics['total_paid'] >= 6500.00);
    // -------------------------------------------------------------
    // Test 6: Representative Controller Invocations
    // -------------------------------------------------------------
    echo "\n6. Controller Invocation & View Rendering (TypeError Prevention):\n";
    \Core\Session::start();
    \Core\Auth::login($anadoluId);
    \Core\Auth::switchCompany($anadoluId);

    $repCtrl = new \App\Controllers\RepresentativeController();
    ob_start();
    $repCtrl->directory(new \Core\Request());
    $dirHtml = ob_get_clean();
    assertTest("RepresentativeController::directory executes cleanly returning void (" . strlen($dirHtml) . " bytes)", strlen($dirHtml) > 0 && str_contains($dirHtml, 'Representative Finder'));

    ob_start();
    $repCtrl->agreements(new \Core\Request());
    $agrHtml = ob_get_clean();
    assertTest("RepresentativeController::agreements executes cleanly returning void (" . strlen($agrHtml) . " bytes)", strlen($agrHtml) > 0 && str_contains($agrHtml, 'Representation Agreements'));

} catch (\Throwable $e) {
    echo "\n[EXCEPTION] " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n--------------------------------------------------------------------\n";
echo "Phase 5 Test Results: Passed: {$passed}, Failed: {$failed}\n";
echo "--------------------------------------------------------------------\n";

if ($failed === 0) {
    echo ">>> ALL PHASE 5 TESTS COMPLETED SUCCESSFULLY! <<<\n";
    exit(0);
} else {
    echo ">>> SOME PHASE 5 TESTS FAILED! <<<\n";
    exit(1);
}
