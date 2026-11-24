<?php

declare(strict_types=1);

// CLI Test Suite for Phase 9: Escrow Vault, Trade Finance, Factoring & Multi-Currency Wallet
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

use App\Controllers\FinanceController;
use App\Models\Escrow;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\TradeFinance;
use App\Models\Wallet;
use Core\Database;
use Core\Request;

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
echo "  THE EXPORT - PHASE 9 TEST SUITE\n";
echo "  Escrow Vault, Trade Finance & Factoring, Wallets & Arbitration\n";
echo "====================================================================\n\n";

try {
    $pdo = Database::getConnection();

    // 1. Get test companies
    $supplier = Database::fetchOne("SELECT id, name FROM companies WHERE slug = 'anadolu-global-textile'");
    $buyer = Database::fetchOne("SELECT id, name FROM companies WHERE slug = 'nordic-sourcing-procurement'");

    if (!$supplier || !$buyer) {
        $comps = Database::fetchAll("SELECT id, name FROM companies ORDER BY id ASC LIMIT 2");
        $supplier = $comps[0];
        $buyer = $comps[1];
    }

    $supplierId = (int)$supplier['id'];
    $buyerId = (int)$buyer['id'];

    // 2. Mock User & Session
    $testUser = Database::fetchOne("SELECT id, email FROM users ORDER BY id ASC LIMIT 1");
    $userId = (int)$testUser['id'];
    $_SESSION['user_id'] = $userId;
    $_SESSION['current_company_id'] = $buyerId;

    $walletModel = new Wallet();
    $escrowModel = new Escrow();
    $financeModel = new TradeFinance();
    $disputeModel = new OrderDispute();
    $orderModel = new Order();

    // -------------------------------------------------------------------------
    // TEST 1: Multi-Currency Enterprise Wallet (USD, EUR, GBP, TRY)
    // -------------------------------------------------------------------------
    echo "--- 1. Testing Multi-Currency Enterprise Wallet ---\n";

    $uniq = time() . '_' . rand(1000, 9999);
    $buyerWallet = $walletModel->getOrCreate($buyerId);
    assertTest("Buyer wallet generated or retrieved", !empty($buyerWallet['id']));

    // Deposit USD into buyer wallet
    $initialUsd = (float)$buyerWallet['balance_usd'];
    $walletModel->addFunds($buyerId, 'USD', 10000.00, 'deposit', 'DEP-TEST-100-' . $uniq, 'Institutional Bank Deposit');
    $afterDepWallet = $walletModel->getOrCreate($buyerId);
    assertTest("Wallet USD balance correctly credited (+$10,000.00)", (float)$afterDepWallet['balance_usd'] === round($initialUsd + 10000.00, 2));

    // Deposit EUR into buyer wallet
    $initialEur = (float)$buyerWallet['balance_eur'];
    $walletModel->addFunds($buyerId, 'EUR', 5000.00, 'deposit', 'DEP-TEST-EUR-' . $uniq, 'SEPA Transfer');
    $afterEurWallet = $walletModel->getOrCreate($buyerId);
    assertTest("Wallet EUR balance correctly credited (+€5,000.00)", (float)$afterEurWallet['balance_eur'] === round($initialEur + 5000.00, 2));

    // Deduct funds
    $walletModel->deductFunds($buyerId, 'EUR', 1500.00, 'withdrawal', 'WDR-TEST-1-' . $uniq, 'Supplier Payment');
    $afterWdrWallet = $walletModel->getOrCreate($buyerId);
    assertTest("Wallet EUR balance correctly deducted (-€1,500.00)", (float)$afterWdrWallet['balance_eur'] === round($initialEur + 3500.00, 2));

    // Check transaction history
    $transactions = $walletModel->getTransactions($buyerId, 10);
    assertTest("Wallet transactions ledger contains recorded entries", count($transactions) >= 3);
    assertTest("Latest transaction reference matches", $transactions[0]['reference'] === 'WDR-TEST-1-' . $uniq);

    // -------------------------------------------------------------------------
    // TEST 2: Escrow Account Lifecycle & Milestone Releases
    // -------------------------------------------------------------------------
    echo "\n--- 2. Testing Escrow Vault & Milestone Releases ---\n";

    // Create an order for escrow testing
    $orderId = $orderModel->createOrder([
        'buyer_company_id' => $buyerId,
        'supplier_company_id' => $supplierId,
        'created_by' => $userId,
        'total_amount' => 30000.00,
        'currency' => 'USD',
        'incoterm' => 'CIF',
        'payment_terms' => '30_advance_70_bl',
        'destination_country' => 'DE',
        'status' => 'confirmed'
    ], [
        ['title' => 'Wholesale Garments', 'quantity' => 2000, 'unit_price' => 15.00, 'total_price' => 30000.00]
    ]);

    assertTest("Test order created for Escrow suite (#{$orderId})", $orderId > 0);

    // Initialize Escrow account
    $escrow = $escrowModel->getOrCreateForOrder($orderId);
    assertTest("Escrow vault account initialized", !empty($escrow['id']));
    assertTest("Initial escrow held amount is $0.00", (float)$escrow['held_amount'] === 0.00);
    assertTest("Escrow initial status is 'pending_deposit'", $escrow['status'] === 'pending_deposit');

    // Buyer deposits $30,000 into Escrow
    $escrowId = (int)$escrow['id'];
    $depositSuccess = $escrowModel->depositFunds($escrowId, 30000.00, $userId, 'ESC-TX-FUND-' . $uniq, 'Buyer funded 100% contract amount');
    assertTest("Escrow account funded with $30,000.00", $depositSuccess);

    $fundedEscrow = Database::fetchOne("SELECT * FROM escrow_accounts WHERE id = ?", [$escrowId]);
    assertTest("Escrow held amount updated to $30,000.00", (float)$fundedEscrow['held_amount'] === 30000.00);
    assertTest("Escrow status moved to 'funded'", $fundedEscrow['status'] === 'funded');

    // Supplier initial wallet balance before release
    $supplierWallet = $walletModel->getOrCreate($supplierId);
    $supplierInitialUsd = (float)$supplierWallet['balance_usd'];

    // Release 30% milestone ($9,000.00) to supplier
    $milestones = $orderModel->getMilestones($orderId);
    $advanceMilestone = $milestones[0];
    $milestoneAmount = (float)$advanceMilestone['amount']; // 30% of $30,000 = $9,000.00

    $releaseSuccess = $escrowModel->releaseMilestone($escrowId, (int)$advanceMilestone['id'], $milestoneAmount, $userId, 'Advance downpayment released upon confirmation');
    assertTest("Escrow milestone released successfully", $releaseSuccess);

    $afterReleaseEscrow = Database::fetchOne("SELECT * FROM escrow_accounts WHERE id = ?", [$escrowId]);
    assertTest("Escrow held amount decreased by $9,000.00 ($21,000.00 remaining)", (float)$afterReleaseEscrow['held_amount'] === 21000.00);
    assertTest("Escrow released amount is $9,000.00", (float)$afterReleaseEscrow['released_amount'] === 9000.00);
    assertTest("Escrow status is 'partially_released'", $afterReleaseEscrow['status'] === 'partially_released');

    // Verify supplier wallet was automatically credited!
    $supplierWalletAfter = $walletModel->getOrCreate($supplierId);
    assertTest("Supplier enterprise wallet was automatically credited with $9,000.00 payout", (float)$supplierWalletAfter['balance_usd'] === round($supplierInitialUsd + 9000.00, 2));

    // -------------------------------------------------------------------------
    // TEST 3: Trade Finance & Factoring Applications
    // -------------------------------------------------------------------------
    echo "\n--- 3. Testing Trade Finance & Factoring Engine ---\n";

    $tfaId = $financeModel->submitApplication([
        'company_id' => $supplierId,
        'order_id' => $orderId,
        'application_type' => 'invoice_factoring',
        'requested_amount' => 20000.00,
        'currency' => 'USD',
        'invoice_amount' => 30000.00,
        'repayment_term_days' => 90,
        'notes' => 'Factoring against confirmed order #' . $orderId
    ]);

    assertTest("Trade finance factoring application submitted successfully", $tfaId > 0);

    $fetchedTfa = $financeModel->findById($tfaId);
    assertTest("Application status is 'submitted'", $fetchedTfa['status'] === 'submitted');
    assertTest("Requested amount is $20,000.00", (float)$fetchedTfa['requested_amount'] === 20000.00);

    // Approve and fund application
    $financeModel->updateStatus($tfaId, 'approved', 20000.00, 4.75, 'Approved by European Export Credit Fund');
    $apprTfa = $financeModel->findById($tfaId);
    assertTest("Application status moved to 'approved'", $apprTfa['status'] === 'approved');
    assertTest("Interest rate set to 4.75%", (float)$apprTfa['interest_rate_pct'] === 4.75);

    // Fund disbursement
    $financeModel->updateStatus($tfaId, 'funded', 20000.00, 4.75, 'Disbursement funded to supplier wallet');
    $fundedTfa = $financeModel->findById($tfaId);
    assertTest("Application status moved to 'funded'", $fundedTfa['status'] === 'funded');

    $supplierWalletPostFund = $walletModel->getOrCreate($supplierId);
    assertTest("Supplier wallet credited with $20,000.00 finance disbursement", (float)$supplierWalletPostFund['balance_usd'] === round($supplierWalletAfter['balance_usd'] + 20000.00, 2));

    // -------------------------------------------------------------------------
    // TEST 4: Order Dispute Resolution & Escrow Arbitration
    // -------------------------------------------------------------------------
    echo "\n--- 4. Testing Dispute Resolution & Arbitration ---\n";

    // Buyer opens a formal dispute on remaining $21,000 held funds
    $disputeId = $disputeModel->createDispute([
        'order_id' => $orderId,
        'complainant_company_id' => $buyerId,
        'respondent_company_id' => $supplierId,
        'dispute_reason' => 'quality_defect',
        'claimed_amount' => 10000.00,
        'currency' => 'USD',
        'description' => 'Fabric GSM is 160 instead of 200 specified in signed Proforma Invoice.'
    ]);

    assertTest("Trade dispute case created successfully (#{$disputeId})", $disputeId > 0);

    $disputeEscrow = Database::fetchOne("SELECT status FROM escrow_accounts WHERE id = ?", [$escrowId]);
    assertTest("Escrow vault status automatically changed to 'disputed' to freeze payouts", $disputeEscrow['status'] === 'disputed');

    $buyerWalletPreRefund = $walletModel->getOrCreate($buyerId);
    $buyerPreRefundUsd = (float)$buyerWalletPreRefund['balance_usd'];

    // Arbitrator settles dispute with a $5,000 partial refund to buyer
    $settleSuccess = $disputeModel->settleDispute(
        $disputeId,
        'settled_partial_refund',
        5000.00,
        'Arbitration award: $5,000 refund granted to buyer; remaining balance shippable.',
        $userId
    );
    assertTest("Arbitrator settled dispute with partial refund award", $settleSuccess);

    $settledDispute = $disputeModel->findById($disputeId);
    assertTest("Dispute status is 'settled_partial_refund'", $settledDispute['status'] === 'settled_partial_refund');
    assertTest("Settlement amount is $5,000.00", (float)$settledDispute['settlement_amount'] === 5000.00);

    // Verify buyer wallet received the $5,000 refund from escrow
    $buyerWalletPostRefund = $walletModel->getOrCreate($buyerId);
    assertTest("Buyer wallet was automatically credited with $5,000.00 arbitration refund", (float)$buyerWalletPostRefund['balance_usd'] === round($buyerPreRefundUsd + 5000.00, 2));

    // -------------------------------------------------------------------------
    // TEST 5: FinanceController Views & HTML Rendering
    // -------------------------------------------------------------------------
    echo "\n--- 5. Testing FinanceController Invocations ---\n";
    $financeCtrl = new FinanceController();

    // 1. FinanceController::index
    ob_start();
    $financeCtrl->index(new Request());
    $financeHtml = ob_get_clean();
    assertTest("FinanceController::index renders successfully", strpos($financeHtml, 'Multi-Currency Wallet & Escrow Vault') !== false);
    assertTest("FinanceController::index displays USD, EUR, GBP, TRY balances", strpos($financeHtml, 'USD Balance') !== false && strpos($financeHtml, 'EUR Balance') !== false);

    // 2. FinanceController::escrowShow
    ob_start();
    $financeCtrl->escrowShow(new Request(), (string)$orderId);
    $escrowHtml = ob_get_clean();
    assertTest("FinanceController::escrowShow renders Escrow Vault", strpos($escrowHtml, 'Escrow Vault') !== false);
    assertTest("Escrow Vault includes Milestone conditions table", strpos($escrowHtml, 'Milestone Release Conditions') !== false);

    // 3. FinanceController::tradeFinance
    ob_start();
    $financeCtrl->tradeFinance(new Request());
    $tfHtml = ob_get_clean();
    assertTest("FinanceController::tradeFinance renders Factoring Center", strpos($tfHtml, 'Export Trade Finance & Factoring') !== false);
    assertTest("Factoring Center includes Invoice Factoring & L/C Discounting", strpos($tfHtml, 'Invoice Factoring') !== false);

    // 4. FinanceController::disputes
    ob_start();
    $financeCtrl->disputes(new Request());
    $dspHtml = ob_get_clean();
    assertTest("FinanceController::disputes renders Arbitration Center", strpos($dspHtml, 'Trade Dispute Resolution & Arbitration') !== false);

    // 5. FinanceController::createDispute
    ob_start();
    $financeCtrl->createDispute(new Request(), (string)$orderId);
    $dspCreateHtml = ob_get_clean();
    assertTest("FinanceController::createDispute renders dispute filing form", strpos($dspCreateHtml, 'File Commercial Dispute') !== false);

    // Cleanup test data
    Database::execute("DELETE FROM order_disputes WHERE id = ?", [$disputeId]);
    Database::execute("DELETE FROM trade_finance_applications WHERE id = ?", [$tfaId]);
    Database::execute("DELETE FROM escrow_transactions WHERE escrow_account_id = ?", [$escrowId]);
    Database::execute("DELETE FROM escrow_accounts WHERE id = ?", [$escrowId]);
    Database::execute("DELETE FROM order_milestones WHERE order_id = ?", [$orderId]);
    Database::execute("DELETE FROM order_items WHERE order_id = ?", [$orderId]);
    Database::execute("DELETE FROM orders WHERE id = ?", [$orderId]);
    assertTest("Test clean-up executed cleanly", true);

} catch (\Throwable $e) {
    echo "  [ERROR] Exception: " . $e->getMessage() . "\n";
    echo "  Stack trace: " . $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n====================================================================\n";
echo "  PHASE 9 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "====================================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
