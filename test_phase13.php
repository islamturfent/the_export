<?php

declare(strict_types=1);

/**
 * THE EXPORT - PHASE 13 INTEGRATION TEST SUITE
 * B2B Market Intelligence & Trade Analytics Engine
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
use App\Models\Analytics;
use App\Controllers\AnalyticsController;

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
echo "  THE EXPORT - PHASE 13 TEST SUITE\n";
echo "  B2B Market Intelligence & Trade Analytics Engine\n";
echo "====================================================================\n\n";

try {
    Session::start();

    // 1. Get or create a test company
    $company = Database::fetchOne("SELECT * FROM companies ORDER BY id ASC LIMIT 1");
    if (!$company) {
        $slug = 'phase-13-test-' . time() . '-' . rand(100, 999);
        $companyId = Database::insert('companies', [
            'name' => 'Phase 13 Analytics Test Co',
            'slug' => $slug,
            'country_code' => 'TR',
            'city' => 'Bursa',
            'status' => 'verified',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $company = Database::fetchOne("SELECT * FROM companies WHERE id = ?", [$companyId]);
    }
    $companyId = (int)$company['id'];

    $user = Database::fetchOne("SELECT * FROM users LIMIT 1");
    if (!$user) {
        $userId = Database::insert('users', [
            'email' => 'analytics_tester@theexport.com',
            'password_hash' => password_hash('Secret123!', PASSWORD_BCRYPT),
            'first_name' => 'Analytics',
            'last_name' => 'Tester',
            'status' => 'active'
        ]);
        $user = Database::fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
    }
    $userId = (int)$user['id'];

    // Setup active session
    $_SESSION['user_id'] = $userId;
    $_SESSION['company_id'] = $companyId;

    $analytics = new Analytics();

    echo "--- 1. Analytics Events Recording ---\n";
    $event1 = $analytics->recordEvent($companyId, Analytics::EVENT_SHOWROOM_VIEW, null, 'DE', ['campaign' => 'spring_expo']);
    assertTest("Recorded showroom view event from DE", $event1 > 0);

    $event2 = $analytics->recordEvent($companyId, Analytics::EVENT_PRODUCT_VIEW, 101, 'FR');
    assertTest("Recorded product view event from FR", $event2 > 0);

    $event3 = $analytics->recordEvent($companyId, Analytics::EVENT_INQUIRY_SENT, null, 'GB');
    assertTest("Recorded inquiry sent event from GB", $event3 > 0);

    $event4 = $analytics->recordEvent($companyId, Analytics::EVENT_RFQ_QUOTED, 202, 'IT');
    assertTest("Recorded RFQ quoted event from IT", $event4 > 0);

    $event5 = $analytics->recordEvent($companyId, Analytics::EVENT_RFQ_WON, 202, 'IT');
    assertTest("Recorded RFQ won event from IT", $event5 > 0);

    echo "\n--- 2. Daily Metrics Aggregation & Upsert Verification ---\n";
    $today = date('Y-m-d');
    $metricRow = Database::fetchOne("SELECT * FROM daily_trade_metrics WHERE company_id = ? AND metric_date = ?", [$companyId, $today]);
    assertTest("Daily trade metric row exists for today", !empty($metricRow));
    assertTest("Showroom views count >= 1", (int)$metricRow['showroom_views'] >= 1);
    assertTest("Product views count >= 1", (int)$metricRow['product_views'] >= 1);
    assertTest("Inquiries received count >= 1", (int)$metricRow['inquiries_received'] >= 1);
    assertTest("RFQs quoted count >= 1", (int)$metricRow['rfqs_quoted'] >= 1);
    assertTest("RFQs won count >= 1", (int)$metricRow['rfqs_won'] >= 1);

    echo "\n--- 3. Metrics Summary & Conversion Calculations ---\n";
    $summary = $analytics->getMetricsSummary($companyId, 30);
    assertTest("Summary total_views is greater than zero", $summary['total_views'] > 0);
    assertTest("Summary inquiries_received is greater than zero", $summary['inquiries_received'] > 0);
    assertTest("Summary win_rate is numeric percentage", is_numeric($summary['win_rate']) && $summary['win_rate'] >= 0);
    assertTest("Summary conversion_rate is calculated properly", is_numeric($summary['conversion_rate']) && $summary['conversion_rate'] >= 0);

    echo "\n--- 4. Time Series 14-Day Trajectory ---\n";
    $timeSeries = $analytics->getTimeSeries($companyId, 14);
    assertTest("Time series returns exactly 14 day entries", count($timeSeries) === 14);
    $lastItem = end($timeSeries);
    assertTest("Latest entry corresponds to today's date", $lastItem['date'] === $today);
    assertTest("Latest entry views count >= 2", $lastItem['views'] >= 2);

    echo "\n--- 5. Top Sourcing Countries & Percentages ---\n";
    $topCountries = $analytics->getTopBuyerCountries($companyId, 5);
    assertTest("Top countries returns an array of records", !empty($topCountries));
    assertTest("First top country has country and percentage", isset($topCountries[0]['country']) && isset($topCountries[0]['pct']));

    echo "\n--- 6. Top Viewed Products Query ---\n";
    // Ensure product exists for reference
    $prod = Database::fetchOne("SELECT id FROM products WHERE company_id = ? LIMIT 1", [$companyId]);
    if ($prod) {
        $analytics->recordEvent($companyId, Analytics::EVENT_PRODUCT_VIEW, (int)$prod['id'], 'DE');
        $topProducts = $analytics->getTopViewedProducts($companyId, 5);
        assertTest("Top products returned non-empty list for company with products", !empty($topProducts));
    } else {
        assertTest("Top products handler executes without syntax error", is_array($analytics->getTopViewedProducts($companyId, 5)));
    }

    echo "\n--- 7. Pure Native SVG Line Chart Generator ---\n";
    $svg = $analytics->generateSvgLineChart($timeSeries, 620, 200);
    assertTest("SVG output contains <svg> opening tag", str_contains($svg, '<svg'));
    assertTest("SVG output contains gradient definition", str_contains($svg, '<linearGradient id="lineGrad"'));
    assertTest("SVG output contains polygon/path area fill", str_contains($svg, 'fill="url(#lineGrad)"'));
    assertTest("SVG output contains orange trend line path", str_contains($svg, 'stroke="#f68b1f"'));
    assertTest("SVG output contains data point circles", str_contains($svg, '<circle'));
    assertTest("SVG output contains closing </svg> tag", str_contains($svg, '</svg>'));

    echo "\n--- 8. CSV Report Export Generator ---\n";
    $csv = $analytics->exportCsv($companyId, 30);
    assertTest("CSV output has proper column headers", str_contains($csv, 'Timestamp,Event Type,Visitor Country,Device Type,Reference ID,Referrer URL'));
    assertTest("CSV contains showroom_view event", str_contains($csv, 'showroom_view'));
    assertTest("CSV contains country code DE", str_contains($csv, 'DE'));

    echo "\n--- 9. Analytics Controller Integration ---\n";
    $controller = new AnalyticsController();

    // Test index action view render
    ob_start();
    $controller->index(new Request([], ['days' => 30]));
    $indexHtml = ob_get_clean();
    assertTest("AnalyticsController::index renders successfully", !empty($indexHtml));
    assertTest("Index page contains 'B2B Market Intelligence & Trade Analytics'", str_contains($indexHtml, 'B2B Market Intelligence & Trade Analytics'));
    assertTest("Index page contains Total Sourcing Views card", str_contains($indexHtml, 'Total Sourcing Views'));
    assertTest("Index page contains Top Sourcing Buyer Countries", str_contains($indexHtml, 'Top Sourcing Buyer Countries'));
    assertTest("Index page contains embedded SVG chart", str_contains($indexHtml, '<svg'));

    // Test exportCsv action
    ob_start();
    $controller->exportCsv(new Request([], ['days' => 14]));
    $csvContent = ob_get_clean();
    assertTest("AnalyticsController::exportCsv outputs CSV content", str_contains($csvContent, 'Timestamp,Event Type'));

} catch (\Throwable $e) {
    echo "  [EXCEPTION] " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n====================================================================\n";
echo "  RESULTS: {$passed} passed, {$failed} failed\n";
echo "====================================================================\n";

exit($failed > 0 ? 1 : 0);
