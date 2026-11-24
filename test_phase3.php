<?php

declare(strict_types=1);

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
use App\Models\Rfq;
use App\Models\Quotation;
use App\Models\Notification;
use App\Models\Company;
use App\Models\User;
use App\Models\Category;

echo "====================================================\n";
echo "   THE EXPORT - PHASE 3 INTEGRATION TEST SUITE     \n";
echo "====================================================\n\n";

$rfqModel = new Rfq();
$quoteModel = new Quotation();
$notifModel = new Notification();
$compModel = new Company();
$userModel = new User();
$catModel = new Category();

// Fetch test entities
$nordic = $compModel->findBySlug('nordic-sourcing-gmbh');
$anadolu = $compModel->findBySlug('anadolu-global-textile');
$bosphorus = $compModel->findBySlug('bosphorus-goods');
$sophia = $userModel->findByEmail('buyer@globaltrade.de');
$kerem = $userModel->findByEmail('supplier@anadoluexport.com');

// TEST 1: RFQ Creation & Confidential Masking
echo "[TEST 1] RFQ Creation & Confidentiality Masking: ";
$confSlug = $rfqModel->createSlug('Automated Test Confidential Inquiry');
$testRfqId = $rfqModel->create([
    'company_id' => (int)$nordic['id'],
    'user_id' => (int)$sophia['id'],
    'category_id' => 1,
    'title' => 'Automated Test Confidential Inquiry',
    'slug' => $confSlug,
    'quantity' => 15000,
    'quantity_unit' => 'meters',
    'target_unit_price' => 5.50,
    'currency' => 'USD',
    'incoterm' => 'FOB',
    'destination_country' => 'DE',
    'destination_city' => 'Hamburg',
    'technical_specifications' => 'Must comply with strict ISO tensile standards.',
    'is_confidential' => 1,
    'access_type' => 'public_pool',
    'status' => 'published',
    'expires_at' => date('Y-m-d', time() + (30 * 86400)),
]);

$fetchedRfq = $rfqModel->findBySlugWithQuotes($confSlug);
if ($fetchedRfq && $fetchedRfq['is_masked'] && str_contains($fetchedRfq['display_company_name'], 'Confidential')) {
    echo "PASS (Created confidential RFQ #{$testRfqId}, buyer company masked as '{$fetchedRfq['display_company_name']}')\n";
} else {
    echo "FAIL (Confidential masking failed)\n"; exit(1);
}

// TEST 2: Open Sourcing Pool Listing & Filters
echo "[TEST 2] Open RFQ Sourcing Pool Filtering: ";
$openRfqs = $rfqModel->getOpenPool(['incoterm' => 'FOB']);
if (count($openRfqs) >= 2) {
    echo "PASS (Retrieved " . count($openRfqs) . " open FOB inquiries from active pool)\n";
} else {
    echo "FAIL (Open pool filtering failed)\n"; exit(1);
}

// TEST 3: Supplier Quotation Submission
echo "[TEST 3] Commercial Quotation Submission: ";
$quoteA_Id = $quoteModel->create([
    'rfq_id' => $testRfqId,
    'supplier_company_id' => (int)$anadolu['id'],
    'supplier_user_id' => (int)$kerem['id'],
    'version' => 1,
    'unit_price' => 5.25,
    'total_price' => 15000 * 5.25,
    'currency' => 'USD',
    'lead_time_days' => 35,
    'incoterm' => 'FOB',
    'payment_terms' => '30% Advance, 70% B/L',
    'validity_date' => date('Y-m-d', time() + (30 * 86400)),
    'notes' => 'Full mill certificate included.',
    'status' => 'submitted',
]);

$compB_User = Database::fetchOne("SELECT id FROM users WHERE email = 'admin@theexport.com'");
$quoteB_Id = $quoteModel->create([
    'rfq_id' => $testRfqId,
    'supplier_company_id' => (int)$bosphorus['id'],
    'supplier_user_id' => (int)$compB_User['id'],
    'version' => 1,
    'unit_price' => 5.40,
    'total_price' => 15000 * 5.40,
    'currency' => 'USD',
    'lead_time_days' => 28,
    'incoterm' => 'FOB',
    'payment_terms' => '100% L/C at sight',
    'validity_date' => date('Y-m-d', time() + (30 * 86400)),
    'notes' => 'Fast delivery line.',
    'status' => 'submitted',
]);

$quotes = $quoteModel->getForRfq($testRfqId);
if (count($quotes) === 2 && (float)$quotes[0]['unit_price'] === 5.25) {
    echo "PASS (Submitted 2 competitive bids: $5.25 and $5.40)\n";
} else {
    echo "FAIL (Quotation submission failed)\n"; exit(1);
}

// TEST 4: Quotation Revision Workflow
echo "[TEST 4] Quotation Revision & History Tracking: ";
$quoteModel->createRevision($quoteA_Id, 5.15, 15000 * 5.15, 30, 'Discounted price for volume cooperation.');
$revisedQuote = $quoteModel->find($quoteA_Id);
$revisionsHistory = Database::fetchAll("SELECT * FROM quotation_revisions WHERE quotation_id = ?", [$quoteA_Id]);

if ($revisedQuote['version'] === 2 && (float)$revisedQuote['unit_price'] === 5.15 && count($revisionsHistory) === 1) {
    echo "PASS (Quotation version promoted to v2, initial version v1 archived in quotation_revisions)\n";
} else {
    echo "FAIL (Revision workflow failed)\n"; exit(1);
}

// TEST 5: Side-by-Side Quotation Comparison Data
echo "[TEST 5] Side-by-Side Quotation Comparison Integrity: ";
$rfqWithQuotes = $rfqModel->findBySlugWithQuotes($confSlug);
if (count($rfqWithQuotes['quotations']) === 2) {
    $first = $rfqWithQuotes['quotations'][0];
    $second = $rfqWithQuotes['quotations'][1];
    if ($first['unit_price'] < $second['unit_price']) {
        echo "PASS (Quotes sorted by competitiveness: $5.15 vs $5.40)\n";
    } else {
        echo "FAIL (Quote ordering failed)\n"; exit(1);
    }
} else {
    echo "FAIL (Comparison quotes retrieval failed)\n"; exit(1);
}

// TEST 6: Quotation Acceptance & RFQ Awarding
echo "[TEST 6] Quotation Acceptance & RFQ Contract Awarding: ";
$quoteModel->acceptQuotation($quoteA_Id);

$acceptedQuote = $quoteModel->find($quoteA_Id);
$rejectedQuote = $quoteModel->find($quoteB_Id);
$awardedRfq = $rfqModel->find($testRfqId);

if ($acceptedQuote['status'] === 'accepted' && $rejectedQuote['status'] === 'rejected' && $awardedRfq['status'] === 'awarded') {
    echo "PASS (Quote A accepted, Quote B rejected, RFQ status moved to 'awarded')\n";
} else {
    echo "FAIL (Acceptance workflow failed)\n"; exit(1);
}

// TEST 7: Notification Dispatching
echo "[TEST 7] In-App Notification System: ";
$notifId = $notifModel->send(
    (int)$sophia['id'],
    (int)$nordic['id'],
    'Test Trade Alert',
    'Contract awarded to Anadolu Global Textile.',
    '/rfq/' . $confSlug
);
$unread = $notifModel->getUnreadCount((int)$sophia['id']);
$notifModel->markAsRead($notifId, (int)$sophia['id']);
$unreadAfter = $notifModel->getUnreadCount((int)$sophia['id']);

if ($notifId > 0 && $unread > $unreadAfter) {
    echo "PASS (Notification dispatched, count updated, marked read)\n";
} else {
    echo "FAIL (Notification test failed)\n"; exit(1);
}

// Clean up test RFQ and associated quotes
Database::query("DELETE FROM rfqs WHERE id = ?", [$testRfqId]);
Database::query("DELETE FROM notifications WHERE id = ?", [$notifId]);

echo "\n>>> ALL 7 PHASE 3 TESTS PASSED WITH 100% SUCCESS! <<<\n";
