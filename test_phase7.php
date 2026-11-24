<?php

declare(strict_types=1);

// CLI Test Suite for Phase 7: Batch Catalog Management, Country Collections & Digital PDF Brochure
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

use App\Controllers\BatchCatalogController;
use App\Models\BatchImportLog;
use App\Models\Product;
use App\Models\ProductCollection;
use Core\Auth;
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
echo "  THE EXPORT - PHASE 7 TEST SUITE\n";
echo "  Batch Catalog Management, Bulk CSV, Country Collections & PDF Export\n";
echo "====================================================================\n\n";

try {
    $pdo = Database::getConnection();

    // 1. Get test company
    $company = Database::fetchOne("SELECT id, name, slug FROM companies WHERE slug = 'anadolu-global-textile'");
    if (!$company) {
        $company = Database::fetchOne("SELECT id, name, slug FROM companies ORDER BY id ASC LIMIT 1");
    }
    $companyId = (int)$company['id'];
    echo "Using test company: #{$companyId} - {$company['name']}\n\n";

    // 2. Mock User & Session
    $testUser = Database::fetchOne("SELECT id, email, first_name FROM users WHERE email = 'test@example.com'");
    if (!$testUser) {
        $testUser = Database::fetchOne("SELECT id, email, first_name FROM users ORDER BY id ASC LIMIT 1");
    }
    $_SESSION['user_id'] = (int)$testUser['id'];
    $_SESSION['current_company_id'] = $companyId;

    $productModel = new Product();
    $collectionModel = new ProductCollection();
    $importLogModel = new BatchImportLog();

    // -------------------------------------------------------------------------
    // TEST 1: Product Upsert & Deduplication Engine
    // -------------------------------------------------------------------------
    echo "--- 1. Testing Product Upsert & SKU Deduplication Engine ---\n";
    $testSku = 'BATCH-TEST-' . time();

    // First insert
    $insertResult = $productModel->upsertProduct($companyId, [
        'category_id' => 1,
        'title' => 'Batch Test Organic Yarn',
        'sku' => $testSku,
        'hs_code' => '5205.11',
        'description' => 'Test description for batch import',
        'moq' => 100,
        'moq_unit' => 'kg',
        'lead_time_days' => 10,
        'currency' => 'USD',
        'base_price' => 12.50,
        'status' => 'published'
    ]);

    assertTest("Product initial upsert creates new row", $insertResult['action'] === 'inserted' && $insertResult['id'] > 0);
    $createdProdId = (int)$insertResult['id'];

    // Second upsert with identical SKU (should update existing product, no duplicate row)
    $updateResult = $productModel->upsertProduct($companyId, [
        'category_id' => 1,
        'title' => 'Batch Test Organic Yarn - Revised Spec',
        'sku' => $testSku,
        'hs_code' => '5205.12',
        'description' => 'Updated description via batch sync',
        'moq' => 200,
        'moq_unit' => 'kg',
        'lead_time_days' => 12,
        'currency' => 'USD',
        'base_price' => 15.00,
        'status' => 'published'
    ]);

    assertTest("Product subsequent upsert with identical SKU updates existing row", $updateResult['action'] === 'updated' && $updateResult['id'] === $createdProdId);

    // Verify row was updated in database
    $updatedDbProduct = Database::fetchOne("SELECT * FROM products WHERE id = ?", [$createdProdId]);
    assertTest("Updated product title persisted", $updatedDbProduct['title'] === 'Batch Test Organic Yarn - Revised Spec');
    assertTest("Updated product base price persisted", (float)$updatedDbProduct['base_price'] === 15.00);
    assertTest("Updated product MOQ persisted", (int)$updatedDbProduct['moq'] === 200);

    // -------------------------------------------------------------------------
    // TEST 2: Bulk Operations (Bulk Price Adjustment %, Status, Category)
    // -------------------------------------------------------------------------
    echo "\n--- 2. Testing Bulk Operations (Price, Status, Category) ---\n";

    // Create a 2nd product for multi-item bulk testing
    $testSku2 = 'BATCH-TEST2-' . time();
    $p2Result = $productModel->upsertProduct($companyId, [
        'category_id' => 1,
        'title' => 'Batch Test Second Item',
        'sku' => $testSku2,
        'base_price' => 20.00,
        'status' => 'published'
    ]);
    $p2Id = (int)$p2Result['id'];

    // Apply +10% bulk price change
    $bulkCount = $productModel->bulkUpdatePrices($companyId, [$createdProdId, $p2Id], 'percentage', 10.0);
    assertTest("Bulk price update affected 2 products", $bulkCount === 2);

    $p1After = Database::fetchOne("SELECT base_price FROM products WHERE id = ?", [$createdProdId]);
    $p2After = Database::fetchOne("SELECT base_price FROM products WHERE id = ?", [$p2Id]);

    // 15.00 * 1.10 = 16.50
    assertTest("Product 1 price correctly adjusted by +10% (15.00 -> 16.50)", (float)$p1After['base_price'] === 16.50);
    // 20.00 * 1.10 = 22.00
    assertTest("Product 2 price correctly adjusted by +10% (20.00 -> 22.00)", (float)$p2After['base_price'] === 22.00);

    // Bulk status change to 'draft'
    $statusCount = $productModel->bulkUpdateStatus($companyId, [$createdProdId, $p2Id], 'draft');
    assertTest("Bulk status update affected 2 products", $statusCount === 2);
    $p1Status = Database::fetchOne("SELECT status FROM products WHERE id = ?", [$createdProdId]);
    assertTest("Product status updated to 'draft'", $p1Status['status'] === 'draft');

    // -------------------------------------------------------------------------
    // TEST 3: Batch Import Logs & Audit Trail
    // -------------------------------------------------------------------------
    echo "\n--- 3. Testing Batch Import Audit Logging ---\n";
    $logId = $importLogModel->logImport(
        $companyId,
        'test_wholesale_catalog_2026.csv',
        15,
        12,
        2,
        1,
        [['row' => 8, 'sku' => 'ERR-1', 'errors' => ['Product title is required']]]
    );

    assertTest("Batch import log created successfully", $logId > 0);
    $fetchedLog = $importLogModel->getById($logId, $companyId);
    assertTest("Fetched log matches filename", $fetchedLog['filename'] === 'test_wholesale_catalog_2026.csv');
    assertTest("Fetched log matches counts (12 imported, 2 updated, 1 failed)", (int)$fetchedLog['imported_count'] === 12 && (int)$fetchedLog['updated_count'] === 2 && (int)$fetchedLog['failed_count'] === 1);
    assertTest("Error report JSON parsed correctly", isset($fetchedLog['error_report'][0]['sku']) && $fetchedLog['error_report'][0]['sku'] === 'ERR-1');

    // -------------------------------------------------------------------------
    // TEST 4: Country & Buyer Collections Model
    // -------------------------------------------------------------------------
    echo "\n--- 4. Testing Product Collections & Market Overrides ---\n";

    $collId = $collectionModel->createCollection([
        'company_id' => $companyId,
        'name' => 'German Summer 2026 Export Collection',
        'description' => 'Targeted OEKO-TEX line for DACH region distributors',
        'target_country' => 'DE',
        'access_type' => 'private_link',
        'is_active' => 1
    ]);

    assertTest("Product collection created successfully", $collId > 0);

    $coll = $collectionModel->findById($collId, $companyId);
    assertTest("Collection target country is DE", $coll['target_country'] === 'DE');
    assertTest("Collection has unique access token", !empty($coll['access_token']) && strlen($coll['access_token']) >= 32);

    // Add products with special collection price override
    // Standard base price of $createdProdId is 16.50; in Germany collection we set a special price of 14.20 EUR/USD
    $addSuccess = $collectionModel->addProduct($collId, $createdProdId, 14.20, 1);
    assertTest("Product added to collection with custom price override", $addSuccess);

    $collProducts = $collectionModel->getProducts($collId);
    assertTest("Collection returns 1 product", count($collProducts) === 1);
    assertTest("Collection custom price override is 14.20", (float)$collProducts[0]['custom_price'] === 14.20);
    assertTest("Collection base price intact", (float)$collProducts[0]['base_price'] === 16.50);

    // Sync multiple products
    $collectionModel->syncProducts($collId, [
        ['product_id' => $createdProdId, 'custom_price' => 13.90, 'sort_order' => 1],
        ['product_id' => $p2Id, 'custom_price' => 19.50, 'sort_order' => 2]
    ]);
    $syncedProducts = $collectionModel->getProducts($collId);
    assertTest("Collection syncProducts synced 2 products", count($syncedProducts) === 2);
    assertTest("First product sorted order 1 with 13.90 override", (float)$syncedProducts[0]['custom_price'] === 13.90);

    // Find by token or slug
    $foundByToken = $collectionModel->findBySlugOrToken($coll['access_token']);
    assertTest("findBySlugOrToken successfully finds collection", $foundByToken && (int)$foundByToken['id'] === $collId);

    // -------------------------------------------------------------------------
    // TEST 5: BatchCatalogController Endpoints & Views
    // -------------------------------------------------------------------------
    echo "\n--- 5. Testing BatchCatalogController Invocations ---\n";
    $controller = new BatchCatalogController();

    // Test importForm view rendering
    ob_start();
    $controller->importForm(new Request());
    $importFormHtml = ob_get_clean();
    assertTest("importForm view renders with 'Batch CSV Catalog Import'", strpos($importFormHtml, 'Batch CSV Catalog Import') !== false);
    assertTest("importForm view includes sample CSV guidelines", strpos($importFormHtml, 'SKU Deduplication Engine') !== false);

    // Test collections view rendering
    ob_start();
    $controller->collections(new Request());
    $collectionsHtml = ob_get_clean();
    assertTest("collections view renders with collections list", strpos($collectionsHtml, 'Country & Buyer Product Collections') !== false);
    assertTest("collections view renders created German collection", strpos($collectionsHtml, 'German Summer 2026 Export Collection') !== false);

    // Test publicCollection view rendering
    ob_start();
    $controller->publicCollection(new Request(), $coll['access_token']);
    $publicHtml = ob_get_clean();
    assertTest("publicCollection view renders showcase", strpos($publicHtml, 'German Summer 2026 Export Collection') !== false);
    assertTest("publicCollection displays market special badge", strpos($publicHtml, 'DE Market Special') !== false);

    // Test PDF export brochure view rendering
    $_GET['collection_id'] = (string)$collId;
    ob_start();
    $controller->exportPdf(new Request());
    $pdfHtml = ob_get_clean();
    assertTest("exportPdf renders printable HTML brochure", strpos($pdfHtml, 'B2B Digital Export Catalog Brochure') !== false);
    assertTest("exportPdf includes SVG QR code block", strpos($pdfHtml, 'SCAN FOR LIVE SHOWROOM') !== false);
    assertTest("exportPdf contains print styles (@media print)", strpos($pdfHtml, '@media print') !== false);

    // Clean up test data
    $collectionModel->deleteCollection($collId, $companyId);
    Database::execute("DELETE FROM products WHERE id IN (?, ?)", [$createdProdId, $p2Id]);
    assertTest("Test clean-up executed cleanly", true);

} catch (\Throwable $e) {
    echo "  [ERROR] Exception: " . $e->getMessage() . "\n";
    echo "  Stack trace: " . $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n====================================================================\n";
echo "  PHASE 7 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "====================================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
