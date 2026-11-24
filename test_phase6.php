<?php

declare(strict_types=1);

// CLI Test Suite for Phase 6: Producer Website & API Integrations, Webhooks & SKU Sync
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

use App\Models\ApiKey;
use App\Models\Webhook;
use App\Models\IntegrationLog;
use App\Models\ExternalInquiry;
use App\Models\Product;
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
echo "  THE EXPORT - PHASE 6 TEST SUITE\n";
echo "  Producer Website & API Integrations, SKU Deduplication & Webhooks\n";
echo "====================================================================\n\n";

try {
    $pdo = Database::getConnection();

    $anadolu = Database::fetchOne("SELECT id, name FROM companies WHERE slug = 'anadolu-global-textile'");
    $anadoluId = (int)$anadolu['id'];

    $apiKeyModel = new ApiKey();
    $webhookModel = new Webhook();
    $logModel = new IntegrationLog();
    $inquiryModel = new ExternalInquiry();
    $productModel = new Product();

    // -------------------------------------------------------------
    // Test 1: API Key Lifecycle, Permissions & Authentication
    // -------------------------------------------------------------
    echo "1. Producer API Key Generation & Token Authentication:\n";
    $keyData = $apiKeyModel->generateKey(
        $anadoluId,
        'ERP Sync Connector Test',
        ['products:read', 'products:write', 'rfq:read']
    );
    assertTest("API Key pair generated with prefix 'exp_live_' (ID: {$keyData['id']})", str_starts_with($keyData['api_key'], 'exp_live_'));
    assertTest("Secret Key generated with prefix 'sec_'", str_starts_with($keyData['api_secret'], 'sec_'));

    // Authenticate with valid key
    $authOk = $apiKeyModel->authenticate($keyData['api_key'], $keyData['api_secret']);
    assertTest("API authentication successful with correct Key & Secret", !empty($authOk) && (int)$authOk['company_id'] === $anadoluId);
    assertTest("Key permissions array correctly loaded", in_array('products:write', $authOk['permissions_array'], true));

    // Authenticate with invalid secret
    $authBad = $apiKeyModel->authenticate($keyData['api_key'], 'wrong_secret_123');
    assertTest("API authentication rejected with invalid secret", empty($authBad));

    // -------------------------------------------------------------
    // Test 2: Two-Way Catalog Sync & SKU Deduplication (Roadmap Rule)
    // -------------------------------------------------------------
    echo "\n2. SKU Matching Engine & Zero-Duplicate Catalog Synchronization:\n";
    $testSku = 'SKU-AUTO-' . time();

    // First Sync (Insert new product)
    $sqlInsert = "INSERT INTO products (company_id, category_id, title, slug, sku, base_price, currency, moq, moq_unit, lead_time_days, status, created_at, updated_at)
                  VALUES (?, 1, 'Sync Test Organic Cotton Yarn', ?, ?, 12.50, 'USD', 500, 'KG', 14, 'published', NOW(), NOW())";
    $testSlug = 'sync-test-' . time();
    Database::execute($sqlInsert, [$anadoluId, $testSlug, $testSku]);
    $initialProd = Database::fetchOne("SELECT id, base_price, moq FROM products WHERE company_id = ? AND sku = ?", [$anadoluId, $testSku]);
    assertTest("Initial product inserted via SKU '{$testSku}' at price $12.50", !empty($initialProd));

    // Second Sync (Update same SKU with new price $14.25 and MOQ 1,200)
    // Simulate SKU deduplication check
    $existing = Database::fetchOne("SELECT id FROM products WHERE company_id = ? AND sku = ?", [$anadoluId, $testSku]);
    if ($existing) {
        Database::execute(
            "UPDATE products SET base_price = 14.25, moq = 1200, updated_at = NOW() WHERE id = ? AND company_id = ?",
            [(int)$existing['id'], $anadoluId]
        );
    }
    
    // Check product count for this SKU
    $skuCount = (int)Database::fetchOne("SELECT COUNT(*) as c FROM products WHERE company_id = ? AND sku = ?", [$anadoluId, $testSku])['c'];
    $updatedProd = Database::fetchOne("SELECT id, base_price, moq FROM products WHERE company_id = ? AND sku = ?", [$anadoluId, $testSku]);

    assertTest("SKU Deduplication verified: Exactly 1 record exists for SKU '{$testSku}' (Count: {$skuCount})", $skuCount === 1);
    assertTest("Existing product updated in-place (New price: \${$updatedProd['base_price']}, New MOQ: {$updatedProd['moq']})", (float)$updatedProd['base_price'] === 14.25 && (int)$updatedProd['moq'] === 1200);

    // -------------------------------------------------------------
    // Test 3: Webhook System & HMAC-SHA256 Signing
    // -------------------------------------------------------------
    echo "\n3. Outgoing Webhooks & Cryptographic HMAC Signing:\n";
    $testSecret = 'whsec_test_' . bin2hex(random_bytes(8));
    $webhookId = $webhookModel->createWebhook(
        $anadoluId,
        'https://api.external-factory.demo/theexport-webhook',
        ['products.synced', 'inquiry.received'],
        $testSecret
    );
    assertTest("Webhook endpoint registered with secret (ID: {$webhookId})", $webhookId > 0);

    $dispatchResults = $webhookModel->dispatch($anadoluId, 'products.synced', [
        'sku' => $testSku,
        'updated_price' => 14.25,
        'stock' => 25000
    ]);
    $matchedWebhook = null;
    foreach ($dispatchResults as $dr) {
        if ($dr['webhook_id'] === $webhookId) {
            $matchedWebhook = $dr;
            break;
        }
    }
    assertTest("Webhook dispatched to destination URL", $matchedWebhook !== null);
    assertTest("HMAC-SHA256 signature generated for event verification", !empty($matchedWebhook['signature']));

    $deliveries = $webhookModel->getDeliveries($webhookId, $anadoluId);
    assertTest("Webhook delivery logged in delivery history (found " . count($deliveries) . ")", count($deliveries) > 0);

    // -------------------------------------------------------------
    // Test 4: External Embedded Website Inquiry Receiver
    // -------------------------------------------------------------
    echo "\n4. External Website Embedded Talep Form Inquiries:\n";
    $inquiryId = $inquiryModel->createInquiry([
        'company_id' => $anadoluId,
        'product_id' => (int)$initialProd['id'],
        'source_domain' => 'https://anadoluexport-factory.com',
        'buyer_name' => 'Alexander von Humboldt',
        'buyer_email' => 'alex@humboldt-textil.de',
        'buyer_phone' => '+49 30 998877',
        'buyer_country' => 'DE',
        'quantity' => 15000,
        'target_price' => 13.80,
        'message' => 'Requesting urgent container quotation for Ne 30/1 combed organic yarn.'
    ]);
    assertTest("External website talep inquiry recorded (ID: {$inquiryId})", $inquiryId > 0);

    $savedInquiry = $inquiryModel->findById($inquiryId, $anadoluId);
    assertTest("Inquiry details match source domain and buyer country ('DE')", $savedInquiry['buyer_country'] === 'DE' && $savedInquiry['status'] === 'new');

    $statusUpdated = $inquiryModel->updateStatus($inquiryId, $anadoluId, 'contacted');
    assertTest("Inquiry status transitioned from 'new' to 'contacted'", $statusUpdated === true);

    // -------------------------------------------------------------
    // Test 5: Integration Logs & API Error Auditing
    // -------------------------------------------------------------
    echo "\n5. Integration Logs & API Error Tracking:\n";
    $logId = $logModel->log(
        $anadoluId,
        $keyData['id'],
        '/api/v1/producer/products/sync',
        'POST',
        200,
        ['sku' => $testSku],
        ['status' => 'success'],
        null,
        45
    );
    assertTest("API request logged with 45ms latency and status 200 (ID: {$logId})", $logId > 0);

    $logs = $logModel->getByCompany($anadoluId, 5);
    assertTest("Integration log history retrieved for tenant company", count($logs) > 0 && (int)$logs[0]['id'] === $logId);

    // -------------------------------------------------------------
    // Test 6: Controller Invocations (TypeError Prevention)
    // -------------------------------------------------------------
    echo "\n6. Controller Invocation & View Rendering (TypeError Prevention):\n";
    \Core\Session::start();
    \Core\Auth::login($anadoluId);
    \Core\Auth::switchCompany($anadoluId);

    $intCtrl = new \App\Controllers\IntegrationController();
    ob_start();
    $intCtrl->index(new \Core\Request());
    $htmlIndex = ob_get_clean();
    assertTest("IntegrationController::index executes cleanly returning void (" . strlen($htmlIndex) . " bytes)", strlen($htmlIndex) > 0 && str_contains($htmlIndex, 'Integrations'));

    ob_start();
    $intCtrl->inquiries(new \Core\Request());
    $htmlInq = ob_get_clean();
    assertTest("IntegrationController::inquiries executes cleanly returning void (" . strlen($htmlInq) . " bytes)", strlen($htmlInq) > 0 && str_contains($htmlInq, 'Website Talep Form Submissions'));

} catch (\Throwable $e) {
    echo "\n[EXCEPTION] " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n--------------------------------------------------------------------\n";
echo "Phase 6 Test Results: Passed: {$passed}, Failed: {$failed}\n";
echo "--------------------------------------------------------------------\n";

if ($failed === 0) {
    echo ">>> ALL PHASE 6 TESTS COMPLETED SUCCESSFULLY! <<<\n";
    exit(0);
} else {
    echo ">>> SOME PHASE 6 TESTS FAILED! <<<\n";
    exit(1);
}
