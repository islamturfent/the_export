<?php

declare(strict_types=1);

spl_autoload_register(function (string $class) {
    $prefixes = [
        'Core\\' => __DIR__ . '/core/',
        'App\\'  => __DIR__ . '/app/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }
        $file = $baseDir . str_replace('\\', '/', substr($class, $len)) . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

require_once __DIR__ . '/core/helpers.php';

use App\Middlewares\ModuleGuardMiddleware;
use Core\Auth;
use Core\Database;
use Core\I18n;
use Core\Request;
use Core\Session;
use Core\ShadowAuth;
use Core\ShadowConfig;
use Core\View;

Session::start();
I18n::init();

$passed = 0;
$failed = 0;

function assertShadowTest(string $label, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$label}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$label}\n";
        $failed++;
    }
}

echo "====================================================================\n";
echo "  THE EXPORT - SHADOW ADMIN & MODULE GOVERNANCE TEST SUITE\n";
echo "====================================================================\n\n";

// Preserve initial state if any
ShadowConfig::reload();

echo "--- 1. Footer Developer Credit & Toggle ---\n";
assertShadowTest("Default footer credit is enabled", footer_credit_enabled() === true);
assertShadowTest("Default footer credit text is 'developed by islamturfent@gmail.com'", footer_credit_text() === 'developed by islamturfent@gmail.com');

ob_start();
View::render('errors/404', ['title' => 'Test', 'requestedUri' => '/test'], 'layouts/main');
$htmlActive = ob_get_clean();
assertShadowTest("Rendered main layout displays 'developed by islamturfent@gmail.com' when active", str_contains($htmlActive, 'developed by islamturfent@gmail.com'));
assertShadowTest("Rendered main layout does NOT display old 'Zero Framework Overhead'", !str_contains($htmlActive, 'Zero Framework Overhead'));

ShadowConfig::setFooterCredit(false);
assertShadowTest("Footer credit set to passive", footer_credit_enabled() === false);

ob_start();
View::render('errors/404', ['title' => 'Test', 'requestedUri' => '/test'], 'layouts/main');
$htmlPassive = ob_get_clean();
assertShadowTest("Rendered main layout hides footer credit when passive", !str_contains($htmlPassive, 'developed by islamturfent@gmail.com'));

// Restore footer credit to active
ShadowConfig::setFooterCredit(true, 'developed by islamturfent@gmail.com');
assertShadowTest("Footer credit restored to active", footer_credit_enabled() === true);

echo "\n--- 2. Zero Database Footprint Verification ---\n";
$shadowUserRow = Database::fetchOne("SELECT id FROM users WHERE email = ?", ['islamturfent@gmail.com']);
assertShadowTest("Shadow admin does NOT exist in MySQL users table", $shadowUserRow === null);

$tables = Database::fetchAll("SHOW TABLES");
$hasShadowTable = false;
foreach ($tables as $t) {
    $name = (string)array_values($t)[0];
    if (stripos($name, 'shadow') !== false) {
        $hasShadowTable = true;
    }
}
assertShadowTest("No shadow-related table exists in MariaDB", !$hasShadowTable);

$auditBefore = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM audit_logs")['c'] ?? 0);
$rateBefore = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM rate_limits")['c'] ?? 0);

echo "\n--- 3. Isolated Shadow Authentication ---\n";
assertShadowTest("ShadowAuth rejects wrong password", ShadowAuth::attempt('islamturfent@gmail.com', 'WrongPassword!') === false);
assertShadowTest("ShadowAuth check is false after failed login", ShadowAuth::check() === false);
assertShadowTest("ShadowAuth authenticates valid credentials", ShadowAuth::attempt('islamturfent@gmail.com', 'ShadowAdmin2026!') === true);
assertShadowTest("ShadowAuth check is true after valid login", ShadowAuth::check() === true);
assertShadowTest("ShadowAuth username matches", ShadowAuth::username() === 'islamturfent@gmail.com');
assertShadowTest("Regular Core\\Auth::check() remains unaffected (isolated session)", Auth::check() === false);

$auditAfter = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM audit_logs")['c'] ?? 0);
$rateAfter = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM rate_limits")['c'] ?? 0);
assertShadowTest("ShadowAuth login wrote 0 rows to audit_logs", $auditAfter === $auditBefore);
assertShadowTest("ShadowAuth login wrote 0 rows to rate_limits", $rateAfter === $rateBefore);

ShadowAuth::logout();
assertShadowTest("ShadowAuth logout clears shadow session", ShadowAuth::check() === false);

echo "\n--- 4. Module Governance (Active / Passive Toggle & Route Guard) ---\n";
assertShadowTest("Expo module defaults to active", module_enabled('expo') === true);
assertShadowTest("CRM module defaults to active", module_enabled('crm') === true);

ShadowConfig::setModuleStatus('expo', false);
ShadowConfig::setModuleStatus('crm', false);
assertShadowTest("Expo module set to passive", module_enabled('expo') === false);
assertShadowTest("CRM module set to passive", module_enabled('crm') === false);

assertShadowTest("URI /expo/global-textile-expo-2026 resolves to 'expo'", ShadowConfig::resolveModuleForUri('/expo/global-textile-expo-2026') === 'expo');
assertShadowTest("URI /crm/pipeline resolves to 'crm'", ShadowConfig::resolveModuleForUri('/crm/pipeline') === 'crm');
assertShadowTest("URI /shadow-admin is never mapped to a blockable module", ShadowConfig::resolveModuleForUri('/shadow-admin') === null);
assertShadowTest("URI /dashboard is never mapped to a blockable module", ShadowConfig::resolveModuleForUri('/dashboard') === null);

// Test ModuleGuardMiddleware blocking passive module
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/export/expo/global-textile-expo-2026';
$guard = new ModuleGuardMiddleware();
$nextCalled = false;
ob_start();
$guard->handle(new Request(), function () use (&$nextCalled) {
    $nextCalled = true;
    return 'allowed';
});
$blockedHtml = ob_get_clean();
assertShadowTest("ModuleGuardMiddleware blocks disabled /expo route", $nextCalled === false);
assertShadowTest("ModuleGuardMiddleware renders 503 disabled module notice", str_contains($blockedHtml, '503'));

// Test nav hiding disabled module
ob_start();
View::render('errors/404', ['title' => 'Test', 'requestedUri' => '/test'], 'layouts/main');
$navHtml = ob_get_clean();
assertShadowTest("Main layout navbar hides disabled Expo link", !str_contains($navHtml, 'href="/export/expo"'));

// Restore all modules to active
ShadowConfig::setModuleStatus('expo', true);
ShadowConfig::setModuleStatus('crm', true);
assertShadowTest("Expo module restored to active", module_enabled('expo') === true);

$nextCalled = false;
$guard->handle(new Request(), function () use (&$nextCalled) {
    $nextCalled = true;
    return 'allowed';
});
assertShadowTest("ModuleGuardMiddleware permits re-enabled /expo route", $nextCalled === true);

echo "\n====================================================================\n";
echo "  SHADOW ADMIN RESULTS: {$passed} passed, {$failed} failed\n";
echo "====================================================================\n";

exit($failed > 0 ? 1 : 0);
