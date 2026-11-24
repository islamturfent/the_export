<?php

declare(strict_types=1);

// CLI Test Suite for Phase 8: Orders, Sample Requests, Quality Inspection & Logistics Tracking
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

use App\Controllers\LogisticsController;
use App\Controllers\OrderController;
use App\Controllers\SampleController;
use App\Models\Order;
use App\Models\QualityInspection;
use App\Models\SampleRequest;
use App\Models\Shipment;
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
echo "  THE EXPORT - PHASE 8 TEST SUITE\n";
echo "  Orders, Sample Requests, Quality Inspections & Logistics Tracking\n";
echo "====================================================================\n\n";

try {
    $pdo = Database::getConnection();

    // 1. Get test companies (Supplier: Anadolu #1, Buyer: Nordic Sourcing #2)
    $supplier = Database::fetchOne("SELECT id, name, slug FROM companies WHERE slug = 'anadolu-global-textile'");
    $buyer = Database::fetchOne("SELECT id, name, slug FROM companies WHERE slug = 'nordic-sourcing-procurement'");

    if (!$supplier || !$buyer) {
        $comps = Database::fetchAll("SELECT id, name, slug FROM companies ORDER BY id ASC LIMIT 2");
        $supplier = $comps[0];
        $buyer = $comps[1];
    }

    $supplierId = (int)$supplier['id'];
    $buyerId = (int)$buyer['id'];

    echo "Supplier: #{$supplierId} - {$supplier['name']}\n";
    echo "Buyer: #{$buyerId} - {$buyer['name']}\n\n";

    // 2. Get test product
    $product = Database::fetchOne("SELECT id, title, slug, sku, currency, base_price FROM products WHERE company_id = ? LIMIT 1", [$supplierId]);
    if (!$product) {
        $product = Database::fetchOne("SELECT id, title, slug, sku, currency, base_price FROM products LIMIT 1");
    }
    $productId = (int)$product['id'];

    // 3. Mock User & Session
    $testUser = Database::fetchOne("SELECT id, email FROM users ORDER BY id ASC LIMIT 1");
    $userId = (int)$testUser['id'];
    $_SESSION['user_id'] = $userId;
    $_SESSION['current_company_id'] = $buyerId;

    $sampleModel = new SampleRequest();
    $orderModel = new Order();
    $inspectionModel = new QualityInspection();
    $shipmentModel = new Shipment();

    // -------------------------------------------------------------------------
    // TEST 1: Sample Request Lifecycle & Material Evaluation
    // -------------------------------------------------------------------------
    echo "--- 1. Testing Sample Request Lifecycle & Material Evaluation ---\n";

    $sampleId = $sampleModel->createSampleRequest([
        'buyer_company_id' => $buyerId,
        'supplier_company_id' => $supplierId,
        'product_id' => $productId,
        'requested_by' => $userId,
        'quantity' => 2,
        'unit' => 'pieces',
        'custom_specifications' => 'Pantone 19-4052 Classic Blue, 200 GSM organic combed jersey',
        'shipping_address' => 'Nordic Sourcing HQ, Hafenstrasse 45, Hamburg, Germany',
        'country_code' => 'DE',
        'cost_type' => 'buyer_pays_courier',
        'sample_fee' => 0.00,
        'currency' => 'USD',
        'status' => 'requested'
    ]);

    assertTest("Sample request created successfully", $sampleId > 0);

    $fetchedSample = $sampleModel->findById($sampleId, $buyerId);
    assertTest("Sample has generated sample_number starting with 'SMP-'", str_starts_with($fetchedSample['sample_number'], 'SMP-'));
    assertTest("Sample buyer correctly matched", (int)$fetchedSample['buyer_company_id'] === $buyerId);
    assertTest("Sample supplier correctly matched", (int)$fetchedSample['supplier_company_id'] === $supplierId);

    // Supplier marks sample as approved and prepares for dispatch
    $appr = $sampleModel->updateStatus($sampleId, $supplierId, 'preparing');
    assertTest("Supplier successfully updated sample to 'preparing'", $appr);

    // Supplier dispatches sample via DHL Express with tracking code
    $trackingCode = 'DHL-EXP-992837461';
    $shipRes = $sampleModel->updateStatus($sampleId, $supplierId, 'shipped', [
        'courier_name' => 'DHL Express Global',
        'tracking_number' => $trackingCode
    ]);
    assertTest("Supplier dispatched sample with courier tracking", $shipRes);

    $shippedSample = $sampleModel->findById($sampleId, $supplierId);
    assertTest("Tracking number persisted in sample record", $shippedSample['tracking_number'] === $trackingCode);
    assertTest("Shipped_at timestamp recorded", !empty($shippedSample['shipped_at']));

    // Buyer receives and submits technical evaluation (Accepted for bulk order)
    $evalRes = $sampleModel->evaluateSample(
        $sampleId,
        $buyerId,
        'accepted_for_bulk',
        'Color shade matches Pantone 19-4052 accurately. Fabric hand-feel and rub-fastness tests passed AQL standards.'
    );
    assertTest("Buyer evaluated sample with 'accepted_for_bulk'", $evalRes);

    $evalSample = $sampleModel->findById($sampleId, $buyerId);
    assertTest("Sample status moved to 'evaluated'", $evalSample['status'] === 'evaluated');
    assertTest("Evaluation result recorded", $evalSample['evaluation_result'] === 'accepted_for_bulk');

    // -------------------------------------------------------------------------
    // TEST 2: Commercial Export Order & Milestones Lifecycle
    // -------------------------------------------------------------------------
    echo "\n--- 2. Testing Commercial Export Order & Milestones Lifecycle ---\n";

    $orderItems = [
        [
            'product_id' => $productId,
            'title' => $product['title'],
            'sku' => $product['sku'],
            'hs_code' => '6109.10',
            'quantity' => 5000,
            'unit' => 'pieces',
            'unit_price' => 4.50,
            'total_price' => 22500.00
        ],
        [
            'title' => 'Custom Woven Brand Labels & Hangtags',
            'quantity' => 5000,
            'unit' => 'pieces',
            'unit_price' => 0.15,
            'total_price' => 750.00
        ]
    ];
    $orderTotal = 23250.00;

    $orderId = $orderModel->createOrder([
        'buyer_company_id' => $buyerId,
        'supplier_company_id' => $supplierId,
        'created_by' => $userId,
        'total_amount' => $orderTotal,
        'currency' => 'USD',
        'incoterm' => 'FOB',
        'payment_terms' => '30_advance_70_bl',
        'destination_country' => 'DE',
        'destination_port' => 'Port of Hamburg',
        'notes' => 'Bulk contract following approved sample ' . $fetchedSample['sample_number'],
        'status' => 'confirmed'
    ], $orderItems);

    assertTest("Commercial order created successfully", $orderId > 0);

    $fetchedOrder = $orderModel->findById($orderId, $buyerId);
    assertTest("Order number generated with 'ORD-' prefix", str_starts_with($fetchedOrder['order_number'], 'ORD-'));
    assertTest("Order total amount matches contract ($23,250.00)", (float)$fetchedOrder['total_amount'] === 23250.00);
    assertTest("Order incoterm is FOB", $fetchedOrder['incoterm'] === 'FOB');

    // Verify order items
    $dbItems = $orderModel->getItems($orderId);
    assertTest("Order has 2 line items", count($dbItems) === 2);
    assertTest("First item title matches", $dbItems[0]['title'] === $product['title']);

    // Verify automatically created milestones (30% advance, 70% B/L balance)
    $dbMilestones = $orderModel->getMilestones($orderId);
    assertTest("Order has 2 milestone payments", count($dbMilestones) === 2);
    assertTest("First milestone is 30% advance ($6,975.00)", (float)$dbMilestones[0]['percentage'] === 30.00 && (float)$dbMilestones[0]['amount'] === 6975.00);
    assertTest("Second milestone is 70% balance ($16,275.00)", (float)$dbMilestones[1]['percentage'] === 70.00 && (float)$dbMilestones[1]['amount'] === 16275.00);

    // Settle 30% advance milestone
    $advanceMilestoneId = (int)$dbMilestones[0]['id'];
    $payAdvance = $orderModel->updateMilestoneStatus($advanceMilestoneId, $orderId, 'paid', 'SWIFT-MT103-ADV-9921');
    assertTest("30% Advance milestone marked as 'paid'", $payAdvance);

    // Advance order to in_production
    $orderModel->updateStatus($orderId, $supplierId, 'in_production');
    $inProdOrder = $orderModel->findById($orderId, $supplierId);
    assertTest("Order status transitioned to 'in_production'", $inProdOrder['status'] === 'in_production');

    // -------------------------------------------------------------------------
    // TEST 3: Quality Inspections & Pre-Shipment Audit (AQL 2.5)
    // -------------------------------------------------------------------------
    echo "\n--- 3. Testing Quality Inspection & Pre-Shipment Audit (AQL 2.5) ---\n";

    $inspectionId = $inspectionModel->createInspection([
        'order_id' => $orderId,
        'company_id' => $supplierId,
        'inspection_type' => 'pre_shipment_psi',
        'inspector_type' => 'third_party_sgs',
        'inspection_standard' => 'AQL 2.5 General Level II',
        'inspection_date' => date('Y-m-d'),
        'sample_size' => 200,
        'critical_defects' => 0,
        'major_defects' => 2,
        'minor_defects' => 5,
        'result' => 'passed',
        'inspector_name' => 'SGS Textile Auditing Europe',
        'notes' => 'Pre-shipment inspection passed with 0 critical defects. Approved for export container loading.'
    ]);

    assertTest("Quality inspection recorded successfully", $inspectionId > 0);

    $orderInspections = $inspectionModel->getByOrder($orderId);
    assertTest("Order inspections list contains recorded audit", count($orderInspections) === 1);
    assertTest("Inspection result is 'passed'", $orderInspections[0]['result'] === 'passed');
    assertTest("Inspector organization correctly identified", $orderInspections[0]['inspector_name'] === 'SGS Textile Auditing Europe');

    // -------------------------------------------------------------------------
    // TEST 4: Freight Logistics & Container Tracking
    // -------------------------------------------------------------------------
    echo "\n--- 4. Testing Freight Logistics & Container Tracking ---\n";

    $testContainer = 'MSKU' . rand(1000000, 9999999);
    $testBL = 'MEDU' . rand(10000000, 99999999);

    $shipmentId = $shipmentModel->createShipment([
        'order_id' => $orderId,
        'transport_mode' => 'sea_fcl',
        'carrier_name' => 'Maersk Line',
        'vessel_name' => 'Maersk Mc-Kinney Moller',
        'voyage_number' => '2604W',
        'container_number' => $testContainer,
        'seal_number' => 'SL-9921',
        'port_of_loading' => 'Port of Izmir (TR)',
        'port_of_discharge' => 'Port of Hamburg (DE)',
        'departure_date' => date('Y-m-d', strtotime('+3 days')),
        'arrival_date' => date('Y-m-d', strtotime('+17 days')),
        'bill_of_lading_number' => $testBL,
        'status' => 'booking_confirmed',
        'notes' => '1x40ft High Cube Container loaded with 5000 pcs garments'
    ]);

    assertTest("Shipment created successfully", $shipmentId > 0);

    $orderShipments = $shipmentModel->getByOrder($orderId);
    assertTest("Order shipments list contains created container shipment", count($orderShipments) === 1);
    assertTest("Container number matches", $orderShipments[0]['container_number'] === $testContainer);
    assertTest("Bill of Lading number matches", $orderShipments[0]['bill_of_lading_number'] === $testBL);

    // Advance shipment status to in_transit
    $shipmentModel->updateStatus($shipmentId, 'in_transit');
    $transitShipment = $shipmentModel->findById($shipmentId);
    assertTest("Shipment status updated to 'in_transit'", $transitShipment['status'] === 'in_transit');

    // Public Container / B/L Lookup
    $lookedUpByContainer = $shipmentModel->findByContainerOrBl($testContainer);
    assertTest("findByContainerOrBl finds freight via container number", $lookedUpByContainer && (int)$lookedUpByContainer['id'] === $shipmentId);

    $lookedUpByBl = $shipmentModel->findByContainerOrBl($testBL);
    assertTest("findByContainerOrBl finds freight via Bill of Lading (B/L)", $lookedUpByBl && (int)$lookedUpByBl['id'] === $shipmentId);

    // -------------------------------------------------------------------------
    // TEST 5: Controller Invocations & View Renderings
    // -------------------------------------------------------------------------
    echo "\n--- 5. Testing Controller Invocations & HTML Rendering ---\n";

    $sampleCtrl = new SampleController();
    $orderCtrl = new OrderController();
    $logisticsCtrl = new LogisticsController();

    // 1. SampleController::index
    ob_start();
    $sampleCtrl->index(new Request());
    $samplesHtml = ob_get_clean();
    assertTest("SampleController::index renders successfully", strpos($samplesHtml, 'Sample Requests & Material Evaluations') !== false);

    // 2. SampleController::show
    ob_start();
    $sampleCtrl->show(new Request(), (string)$sampleId);
    $sampleDetailHtml = ob_get_clean();
    assertTest("SampleController::show renders sample detail", strpos($sampleDetailHtml, 'Sample Specifications & Terms') !== false);
    assertTest("SampleController::show displays courier tracking", strpos($sampleDetailHtml, $trackingCode) !== false);

    // 3. OrderController::index
    ob_start();
    $orderCtrl->index(new Request());
    $ordersHtml = ob_get_clean();
    assertTest("OrderController::index renders orders list", strpos($ordersHtml, 'Commercial Orders & Export Contracts') !== false);

    // 4. OrderController::show
    ob_start();
    $orderCtrl->show(new Request(), (string)$orderId);
    $orderDetailHtml = ob_get_clean();
    assertTest("OrderController::show renders order hub", strpos($orderDetailHtml, 'Escrow & Milestone Payment Schedule') !== false);
    assertTest("OrderController::show includes QA audit section", strpos($orderDetailHtml, 'Quality Inspections & AQL 2.5 Audits') !== false);
    assertTest("OrderController::show includes Container logistics section", strpos($orderDetailHtml, $testContainer) !== false);

    // 5. OrderController::proforma (Printable PDF View)
    ob_start();
    $orderCtrl->proforma(new Request(), (string)$orderId);
    $proformaHtml = ob_get_clean();
    assertTest("OrderController::proforma renders printable proforma invoice", strpos($proformaHtml, 'PROFORMA INVOICE') !== false);
    assertTest("Proforma invoice includes Incoterms 2020", strpos($proformaHtml, 'FOB') !== false);
    assertTest("Proforma invoice includes banking wire instructions", strpos($proformaHtml, 'Beneficiary Banking Wire Details') !== false);

    // 6. LogisticsController::index
    ob_start();
    $logisticsCtrl->index(new Request());
    $logisticsHtml = ob_get_clean();
    assertTest("LogisticsController::index renders logistics center", strpos($logisticsHtml, 'Active Container & Cargo Shipments') !== false);

    // 7. LogisticsController::track (Public container tracker)
    $_GET['q'] = $testContainer;
    ob_start();
    $logisticsCtrl->track(new Request());
    $trackHtml = ob_get_clean();
    assertTest("LogisticsController::track renders tracking result for container", strpos($trackHtml, $testContainer) !== false);
    assertTest("LogisticsController::track displays carrier Maersk Line", strpos($trackHtml, 'Maersk Line') !== false);

    // Cleanup test records
    Database::execute("DELETE FROM shipments WHERE id = ?", [$shipmentId]);
    Database::execute("DELETE FROM quality_inspections WHERE id = ?", [$inspectionId]);
    Database::execute("DELETE FROM order_milestones WHERE order_id = ?", [$orderId]);
    Database::execute("DELETE FROM order_items WHERE order_id = ?", [$orderId]);
    Database::execute("DELETE FROM orders WHERE id = ?", [$orderId]);
    Database::execute("DELETE FROM sample_requests WHERE id = ?", [$sampleId]);
    assertTest("Test clean-up executed cleanly", true);

} catch (\Throwable $e) {
    echo "  [ERROR] Exception: " . $e->getMessage() . "\n";
    echo "  Stack trace: " . $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n====================================================================\n";
echo "  PHASE 8 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "====================================================================\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
