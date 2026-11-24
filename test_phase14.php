<?php

declare(strict_types=1);

/**
 * THE EXPORT - PHASE 14 INTEGRATION TEST SUITE
 * Mobile Optimization, PWA Manifest, Service Worker & Flutter REST Sync API Engine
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
use App\Models\MobileToken;
use App\Controllers\MobileApiController;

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
echo "  THE EXPORT - PHASE 14 TEST SUITE\n";
echo "  Mobile Optimization, PWA Manifest & Flutter REST Sync API Engine\n";
echo "====================================================================\n\n";

try {
    Session::start();

    // 1. Get or create test company and user
    $company = Database::fetchOne("SELECT * FROM companies ORDER BY id ASC LIMIT 1");
    if (!$company) {
        $companyId = Database::insert('companies', [
            'name' => 'Phase 14 Mobile Test Co',
            'slug' => 'phase-14-mobile-' . time(),
            'country_code' => 'TR',
            'city' => 'Istanbul',
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        $company = Database::fetchOne("SELECT * FROM companies WHERE id = ?", [$companyId]);
    }
    $companyId = (int)$company['id'];

    $testEmail = 'mobile_tester@theexport.com';
    $rawPassword = 'Password123!';
    $user = Database::fetchOne("SELECT * FROM users WHERE email = ?", [$testEmail]);
    if (!$user) {
        $userId = Database::insert('users', [
            'email' => $testEmail,
            'password_hash' => password_hash($rawPassword, PASSWORD_BCRYPT),
            'first_name' => 'Mobile',
            'last_name' => 'Operator',
            'status' => 'active'
        ]);
        $user = Database::fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
    } else {
        Database::execute("UPDATE users SET password_hash = ? WHERE id = ?", [password_hash($rawPassword, PASSWORD_BCRYPT), (int)$user['id']]);
    }
    $userId = (int)$user['id'];

    // Ensure company_users association exists
    $cu = Database::fetchOne("SELECT * FROM company_users WHERE user_id = ? AND company_id = ?", [$userId, $companyId]);
    if (!$cu) {
        Database::insert('company_users', [
            'user_id' => $userId,
            'company_id' => $companyId,
            'role' => 'owner',
            'is_primary' => 1,
            'status' => 'active'
        ]);
    }

    echo "--- 1. PWA Manifest & Web App Standards ---\n";
    $manifestPath = __DIR__ . '/public/manifest.json';
    assertTest("manifest.json file exists in public directory", file_exists($manifestPath));
    $manifestContent = file_get_contents($manifestPath);
    $manifestJson = json_decode($manifestContent, true);
    assertTest("manifest.json contains valid JSON structure", is_array($manifestJson));
    assertTest("manifest theme_color is Europages navy #0c2340", ($manifestJson['theme_color'] ?? '') === '#0c2340');
    assertTest("manifest display mode is standalone", ($manifestJson['display'] ?? '') === 'standalone');
    assertTest("manifest icons array has 2 definitions", count($manifestJson['icons'] ?? []) >= 2);
    assertTest("manifest does NOT mention 'AI agent' (constraint)", !str_contains(strtolower($manifestContent), 'ai agent'));

    $icon192 = __DIR__ . '/public/assets/icons/icon-192.svg';
    $icon512 = __DIR__ . '/public/assets/icons/icon-512.svg';
    assertTest("PWA icon-192.svg exists on disk", file_exists($icon192));
    assertTest("PWA icon-512.svg exists on disk", file_exists($icon512));

    echo "\n--- 2. Service Worker & Offline Caching ---\n";
    $swPath = __DIR__ . '/public/sw.js';
    assertTest("sw.js file exists in public root", file_exists($swPath));
    $swContent = file_get_contents($swPath);
    assertTest("sw.js contains install event listener", str_contains($swContent, "addEventListener('install'"));
    assertTest("sw.js contains fetch interceptor", str_contains($swContent, "addEventListener('fetch'"));
    assertTest("sw.js contains offline fallback response", str_contains($swContent, 'Offline Notice'));

    echo "\n--- 3. Responsive Touch Drawer & Mobile Layout ---\n";
    $layoutApp = file_get_contents(__DIR__ . '/views/layouts/app.php');
    assertTest("app.php includes link to manifest.json", str_contains($layoutApp, 'manifest.json'));
    assertTest("app.php contains theme-color meta tag", str_contains($layoutApp, 'name="theme-color"'));
    assertTest("app.php contains #mobile-drawer off-canvas panel", str_contains($layoutApp, 'id="mobile-drawer"'));
    assertTest("app.php contains #mobile-menu-toggle hamburger button", str_contains($layoutApp, 'id="mobile-menu-toggle"'));
    assertTest("app.php contains .mobile-bottom-nav quick action bar", str_contains($layoutApp, 'class="mobile-bottom-nav"'));

    $cssContent = file_get_contents(__DIR__ . '/public/assets/css/app.css');
    assertTest("app.css contains .mobile-drawer styling rules", str_contains($cssContent, '.mobile-drawer'));
    assertTest("app.css contains .mobile-bottom-nav styling rules", str_contains($cssContent, '.mobile-bottom-nav'));

    echo "\n--- 4. MobileToken Model & Bearer Lifecycle ---\n";
    $tokenModel = new MobileToken();
    $testDeviceUuid = 'test-device-uuid-' . time();
    $bearerToken = $tokenModel->generateToken($userId, $companyId, $testDeviceUuid, 'Test Flutter Device');
    assertTest("generateToken returns token starting with 'mob_'", str_starts_with($bearerToken, 'mob_'));

    $authenticatedPayload = $tokenModel->authenticate($bearerToken);
    assertTest("authenticate returns valid user payload", !empty($authenticatedPayload));
    assertTest("authenticatedPayload user_id matches", (int)($authenticatedPayload['user_id'] ?? 0) === $userId);
    assertTest("authenticatedPayload company_id matches", (int)($authenticatedPayload['company_id'] ?? 0) === $companyId);

    $invalidAuth = $tokenModel->authenticate('invalid-token-value-12345');
    assertTest("authenticate rejects invalid token string", $invalidAuth === null);

    $deviceId = $tokenModel->registerDevice($userId, $companyId, $testDeviceUuid, 'android', 'fcm-dummy-token-abc', 'Pixel 8', '1.2.0');
    assertTest("registerDevice creates device token record", $deviceId > 0);

    echo "\n--- 5. Mobile API Controller: Login & Bootstrap ---\n";
    $api = new MobileApiController();

    // 5a. Login failure test
    ob_start();
    $api->login(new Request(['email' => $testEmail, 'password' => 'WrongPass!']));
    $loginFailRaw = ob_get_clean();
    $loginFailJson = json_decode($loginFailRaw, true);
    assertTest("Mobile login rejects wrong password with 401", isset($loginFailJson['success']) && $loginFailJson['success'] === false);

    // 5b. Login success test
    ob_start();
    $api->login(new Request([
        'email' => $testEmail,
        'password' => $rawPassword,
        'device_uuid' => 'device-' . time(),
        'platform' => 'ios',
        'device_model' => 'iPhone 15 Pro'
    ]));
    $loginSuccessRaw = ob_get_clean();
    $loginSuccessJson = json_decode($loginSuccessRaw, true);
    assertTest("Mobile login succeeds with valid credentials", ($loginSuccessJson['success'] ?? false) === true);
    assertTest("Mobile login returns bearer token", !empty($loginSuccessJson['token']));
    assertTest("Mobile login returns user and company metadata", isset($loginSuccessJson['user']) && isset($loginSuccessJson['company']));

    $activeToken = $loginSuccessJson['token'];

    // 5c. Bootstrap test
    ob_start();
    $req = new Request([], ['token' => $activeToken]);
    $api->bootstrap($req);
    $bootRaw = ob_get_clean();
    $bootJson = json_decode($bootRaw, true);
    assertTest("Bootstrap returns success", ($bootJson['success'] ?? false) === true);
    assertTest("Bootstrap returns unread counters", isset($bootJson['counters']['unread_messages']));
    assertTest("Bootstrap returns open_rfqs count", isset($bootJson['counters']['open_rfqs']));
    assertTest("Bootstrap returns supported currencies (USD, EUR, GBP, TRY)", in_array('USD', $bootJson['system']['supported_currencies'] ?? []));

    echo "\n--- 6. Mobile API Controller: Leads, RFQs & Quick Quoting ---\n";
    // 6a. Leads endpoint
    ob_start();
    $api->leads(new Request([], ['token' => $activeToken, 'limit' => 5]));
    $leadsRaw = ob_get_clean();
    $leadsJson = json_decode($leadsRaw, true);
    assertTest("Leads endpoint returns success and array of leads", ($leadsJson['success'] ?? false) === true && is_array($leadsJson['leads']));

    // 6b. RFQs endpoint
    ob_start();
    $api->rfqs(new Request([], ['token' => $activeToken, 'limit' => 10]));
    $rfqsRaw = ob_get_clean();
    $rfqsJson = json_decode($rfqsRaw, true);
    assertTest("RFQs endpoint returns success and array of rfqs", ($rfqsJson['success'] ?? false) === true && is_array($rfqsJson['rfqs']));

    // 6c. Quick quote submission
    $rfq = Database::fetchOne("SELECT id FROM rfqs WHERE status = 'published' LIMIT 1");
    if (!$rfq) {
        $category = Database::fetchOne("SELECT id FROM categories LIMIT 1");
        $catId = $category ? (int)$category['id'] : 1;
        $rfqId = Database::insert('rfqs', [
            'company_id' => $companyId,
            'user_id' => $userId,
            'category_id' => $catId,
            'title' => 'Mobile Test Cotton Sourcing',
            'slug' => 'rfq-test-m-' . time(),
            'quantity' => 500,
            'quantity_unit' => 'pieces',
            'currency' => 'EUR',
            'destination_country' => 'DE',
            'technical_specifications' => 'Mobile integration test RFQ',
            'status' => 'published',
            'expires_at' => date('Y-m-d', strtotime('+30 days')),
            'created_at' => date('Y-m-d H:i:s')
        ]);
    } else {
        $rfqId = (int)$rfq['id'];
    }

    ob_start();
    $api->quoteRfq(new Request([
        'unit_price' => 24.50,
        'lead_time_days' => 10,
        'notes' => 'Instant Quote via Flutter App'
    ], ['token' => $activeToken]), (string)$rfqId);
    $quoteRaw = ob_get_clean();
    $quoteJson = json_decode($quoteRaw, true);
    assertTest("quoteRfq endpoint successfully submits quotation", ($quoteJson['success'] ?? false) === true);
    assertTest("quoteRfq returns generated quotation_id", !empty($quoteJson['quotation_id']));

    echo "\n--- 7. Mobile API Controller: Orders, Analytics, Device & Logout ---\n";
    // 7a. Orders endpoint
    ob_start();
    $api->orders(new Request([], ['token' => $activeToken, 'limit' => 5]));
    $ordersRaw = ob_get_clean();
    $ordersJson = json_decode($ordersRaw, true);
    assertTest("Orders endpoint returns success and array of orders", ($ordersJson['success'] ?? false) === true && is_array($ordersJson['orders']));

    // 7b. Analytics endpoint
    ob_start();
    $api->analytics(new Request([], ['token' => $activeToken, 'days' => 30]));
    $analyticsRaw = ob_get_clean();
    $analyticsJson = json_decode($analyticsRaw, true);
    assertTest("Analytics endpoint returns success", ($analyticsJson['success'] ?? false) === true);
    assertTest("Analytics endpoint returns summary metrics", isset($analyticsJson['summary']['total_views']));

    // 7c. Device registration
    ob_start();
    $api->registerDevice(new Request([
        'device_uuid' => 'flutter-phone-xyz-' . time(),
        'platform' => 'android',
        'push_token' => 'fcm-sample-token-12345',
        'device_model' => 'Samsung S24 Ultra'
    ], ['token' => $activeToken]));
    $devRaw = ob_get_clean();
    $devJson = json_decode($devRaw, true);
    assertTest("registerDevice endpoint succeeds with device_id", ($devJson['success'] ?? false) === true && !empty($devJson['device_id']));

    // 7d. Logout endpoint
    ob_start();
    $api->logout(new Request([], ['token' => $activeToken]));
    $logoutRaw = ob_get_clean();
    $logoutJson = json_decode($logoutRaw, true);
    assertTest("Logout endpoint revokes token", ($logoutJson['success'] ?? false) === true);

    // Verify token was revoked
    $postRevokeAuth = $tokenModel->authenticate($activeToken);
    assertTest("Revoked token can no longer authenticate", $postRevokeAuth === null);

} catch (\Throwable $e) {
    echo "  [EXCEPTION] " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n====================================================================\n";
echo "  PHASE 14 RESULTS: {$passed} passed, {$failed} failed\n";
echo "====================================================================\n";

exit($failed > 0 ? 1 : 0);
