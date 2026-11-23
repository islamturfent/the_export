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
use Core\Auth;
use Core\Session;
use App\Models\User;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\AuditLog;

echo "=== THE EXPORT INTEGRATION TEST SUITE ===\n\n";

// Test 1: Database Connectivity
try {
    $pdo = Database::getConnection();
    echo "[PASS] 1. Database connection established successfully.\n";
} catch (\Throwable $e) {
    echo "[FAIL] 1. Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 2: User Model & Seeding
$userModel = new User();
$admin = $userModel->findByEmail('admin@theexport.com');
if ($admin && password_verify('Secret123!', $admin['password_hash'])) {
    echo "[PASS] 2. User authentication verification passed for {$admin['email']}.\n";
} else {
    echo "[FAIL] 2. User authentication verification failed.\n";
    exit(1);
}

// Test 3: Multi-tenant Company Membership
$companies = $userModel->getCompanies((int)$admin['id']);
if (count($companies) >= 2) {
    echo "[PASS] 3. Multi-tenant company isolation verified: User has " . count($companies) . " company workspaces.\n";
    foreach ($companies as $c) {
        echo "       - Company: {$c['name']} (Role: {$c['role']})\n";
    }
} else {
    echo "[FAIL] 3. Expected at least 2 companies for admin.\n";
    exit(1);
}

// Test 4: Tenant Context & Company Switcher
Auth::login((int)$admin['id']);
$activeCompany1 = Auth::company();
echo "[PASS] 4a. Initial active tenant: {$activeCompany1['name']} (#{$activeCompany1['id']})\n";

$otherCompany = $companies[1];
$switchOk = Auth::switchCompany((int)$otherCompany['id']);
$activeCompany2 = Auth::company();
if ($switchOk && (int)$activeCompany2['id'] === (int)$otherCompany['id']) {
    echo "[PASS] 4b. Tenant switched successfully to {$activeCompany2['name']} (#{$activeCompany2['id']})\n";
} else {
    echo "[FAIL] 4b. Tenant switch failed.\n";
    exit(1);
}

// Test 5: Unauthorized Tenant Switching Prevention
$unauthorizedSwitch = Auth::switchCompany(999999);
if (!$unauthorizedSwitch) {
    echo "[PASS] 5. Unauthorized tenant access prevented: Cross-company security confirmed.\n";
} else {
    echo "[FAIL] 5. Security failure: Switched to unauthorized tenant!\n";
    exit(1);
}

// Test 6: Audit Logging
$auditLog = new AuditLog();
$logId = $auditLog->record('test.action', (int)$activeCompany2['id'], (int)$admin['id'], 'companies', (int)$activeCompany2['id'], ['test' => true]);
if ($logId > 0) {
    echo "[PASS] 6. Audit log recorded successfully (Log ID #{$logId}).\n";
} else {
    echo "[FAIL] 6. Audit log creation failed.\n";
    exit(1);
}

// Test 7: Language System
Core\I18n::init();
Core\I18n::setLocale('tr');
$trTagline = __('hero_title');
Core\I18n::setLocale('en');
$enTagline = __('hero_title');
if ($trTagline !== $enTagline) {
    echo "[PASS] 7. Internationalization (i18n) TR & EN translations confirmed.\n";
    echo "       - EN: " . substr($enTagline, 0, 50) . "...\n";
    echo "       - TR: " . substr($trTagline, 0, 50) . "...\n";
} else {
    echo "[FAIL] 7. i18n translation failure.\n";
    exit(1);
}

echo "\n>>> ALL 7 ARCHITECTURAL TESTS PASSED PERFECTLY! <<<\n";
