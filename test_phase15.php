<?php

declare(strict_types=1);

/**
 * THE EXPORT - PHASE 15 INTEGRATION TEST SUITE
 * Enterprise Security Hardening, Rate Limiting, Audit Trail & GDPR Data Privacy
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
use Core\RateLimiter;
use App\Middlewares\SecurityHeadersMiddleware;
use App\Middlewares\RateLimitMiddleware;
use App\Controllers\PrivacyController;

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
echo "  THE EXPORT - PHASE 15 TEST SUITE\n";
echo "  Enterprise Security, Rate Limiting & GDPR Data Privacy Engine\n";
echo "====================================================================\n\n";

try {
    Session::start();

    // 1. Setup test user and company
    $company = Database::fetchOne("SELECT * FROM companies ORDER BY id ASC LIMIT 1");
    $companyId = (int)$company['id'];

    $testEmail = 'gdpr_tester_' . time() . '@theexport.com';
    $userId = Database::insert('users', [
        'email' => $testEmail,
        'password_hash' => password_hash('SecurePass123!', PASSWORD_BCRYPT),
        'first_name' => 'Hans',
        'last_name' => 'Schmidt',
        'phone' => '+49 170 1234567',
        'status' => 'active'
    ]);

    Database::insert('company_users', [
        'user_id' => $userId,
        'company_id' => $companyId,
        'role' => 'manager',
        'is_primary' => 1,
        'status' => 'active'
    ]);

    $_SESSION['user_id'] = $userId;
    $_SESSION['company_id'] = $companyId;

    echo "--- 1. RateLimiter Engine ---\n";
    $testRateKey = 'rate_test_' . time();
    assertTest("Key starts with no attempts", !RateLimiter::tooManyAttempts($testRateKey, 3));

    RateLimiter::hit($testRateKey, 30);
    RateLimiter::hit($testRateKey, 30);
    assertTest("Key with 2 hits is still allowed under max 3", !RateLimiter::tooManyAttempts($testRateKey, 3));

    RateLimiter::hit($testRateKey, 30);
    assertTest("Key with 3 hits triggers tooManyAttempts", RateLimiter::tooManyAttempts($testRateKey, 3));
    assertTest("availableIn returns positive lockout time", RateLimiter::availableIn($testRateKey) > 0);

    RateLimiter::clear($testRateKey);
    assertTest("RateLimiter::clear unlocks the rate key", !RateLimiter::tooManyAttempts($testRateKey, 3));

    echo "\n--- 2. Enterprise Security Headers Middleware ---\n";
    $secMiddleware = new SecurityHeadersMiddleware();
    $ranNext = false;
    $secMiddleware->handle(new Request(), function ($req) use (&$ranNext) {
        $ranNext = true;
        return 'OK';
    });
    assertTest("SecurityHeadersMiddleware passes request through next closure", $ranNext === true);

    echo "\n--- 3. Rate Limit Middleware ---\n";
    $rateMiddleware = new RateLimitMiddleware();
    $passedReq = false;
    $rateMiddleware->handle(new Request([], [], ['REMOTE_ADDR' => '192.168.1.100']), function ($req) use (&$passedReq) {
        $passedReq = true;
        return 'PASSED';
    });
    assertTest("RateLimitMiddleware permits normal traffic", $passedReq === true);

    echo "\n--- 4. GDPR / KVKK Privacy Controller ---\n";
    $privacy = new PrivacyController();

    // 4a. Cookie consent
    ob_start();
    $privacy->cookieConsent(new Request(['analytics' => true, 'marketing' => false]));
    $consentRaw = ob_get_clean();
    $consentJson = json_decode($consentRaw, true);
    assertTest("cookieConsent returns success", ($consentJson['success'] ?? false) === true);
    assertTest("Session stores cookie consent preferences", isset($_SESSION['cookie_consent']['analytics']));

    // 4b. Data Export (Portability Article 20)
    ob_start();
    $privacy->exportData(new Request());
    $exportRaw = ob_get_clean();
    $exportJson = json_decode($exportRaw, true);
    assertTest("exportData outputs valid JSON", is_array($exportJson));
    assertTest("exportData includes platform title and user profile", ($exportJson['platform'] ?? '') === 'THE EXPORT B2B');
    assertTest("exportData user_profile email matches test email", ($exportJson['user_profile']['email'] ?? '') === $testEmail);
    assertTest("exportData includes associated companies array", !empty($exportJson['associated_companies']));

    // Verify GDPR request logged in DB
    $gdprLog = Database::fetchOne("SELECT * FROM gdpr_requests WHERE user_id = ? AND request_type = 'export_data'", [$userId]);
    assertTest("GDPR export request logged in gdpr_requests table", !empty($gdprLog));
    assertTest("GDPR log marked as completed", $gdprLog['status'] === 'completed');

    // 4c. Delete Account / Right to be Forgotten (Article 17)
    ob_start();
    $privacy->deleteAccount(new Request([], [], ['HTTP_X_REQUESTED_WITH' => 'xmlhttprequest']));
    $delRaw = ob_get_clean();
    $delJson = json_decode($delRaw, true);
    assertTest("deleteAccount returns success via AJAX", ($delJson['success'] ?? false) === true);

    $anonymizedUser = Database::fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
    assertTest("User personal email anonymized", str_contains($anonymizedUser['email'], '@anonymized.theexport.local'));
    assertTest("User first_name anonymized to 'Deleted'", $anonymizedUser['first_name'] === 'Deleted');
    assertTest("User status set to 'suspended'", $anonymizedUser['status'] === 'suspended');

    $erasureLog = Database::fetchOne("SELECT * FROM gdpr_requests WHERE user_id = ? AND request_type = 'erasure_request'", [$userId]);
    assertTest("GDPR erasure request logged in gdpr_requests table", !empty($erasureLog));

    echo "\n--- 5. Europages Error Page Templates ---\n";
    $view403 = __DIR__ . '/views/errors/403.php';
    assertTest("403 error page template exists", file_exists($view403));
    assertTest("403 template contains 'Access Forbidden'", str_contains(file_get_contents($view403), 'Access Forbidden'));

    $view404 = __DIR__ . '/views/errors/404.php';
    assertTest("404 error page template exists", file_exists($view404));
    assertTest("404 template contains 'Page Not Found'", str_contains(file_get_contents($view404), 'Page Not Found'));

    $view500 = __DIR__ . '/views/errors/500.php';
    assertTest("500 error page template exists", file_exists($view500));
    assertTest("500 template contains 'Internal Server Error'", str_contains(file_get_contents($view500), 'Internal Server Error'));

} catch (\Throwable $e) {
    echo "  [EXCEPTION] " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n====================================================================\n";
echo "  PHASE 15 RESULTS: {$passed} passed, {$failed} failed\n";
echo "====================================================================\n";

exit($failed > 0 ? 1 : 0);
