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
use App\Models\CompanyInvitation;
use App\Models\CompanyVerification;
use App\Models\CompanyClaim;
use App\Models\EmailVerification;
use App\Models\PasswordReset;
use App\Models\AuditLog;

echo "====================================================\n";
echo "   THE EXPORT - PHASE 1 INTEGRATION TEST SUITE     \n";
echo "====================================================\n\n";

$userModel = new User();
$companyModel = new Company();
$companyUserModel = new CompanyUser();
$invitationModel = new CompanyInvitation();
$verificationModel = new CompanyVerification();
$claimModel = new CompanyClaim();
$emailVerifModel = new EmailVerification();
$pwdResetModel = new PasswordReset();
$auditLog = new AuditLog();

// TEST 1: Email Verification Flow
echo "[TEST 1] Email Verification Flow: ";
$testEmail = 'verif.test.' . time() . '@example.com';
$testUserId = $userModel->createWithPassword([
    'first_name' => 'Verif',
    'last_name' => 'Tester',
    'email' => $testEmail,
    'status' => 'active',
    'email_verified_at' => null,
], 'SecretPass123!');

$token = $emailVerifModel->createToken($testUserId);
$validToken = $emailVerifModel->findValidToken($token);

if ($validToken && (int)$validToken['user_id'] === $testUserId) {
    Database::query("UPDATE users SET email_verified_at = NOW() WHERE id = ?", [$testUserId]);
    $emailVerifModel->deleteForUser($testUserId);
    $updatedUser = $userModel->find($testUserId);
    if (!empty($updatedUser['email_verified_at'])) {
        echo "PASS (Token created, validated, and user marked verified)\n";
    } else {
        echo "FAIL (User email_verified_at not updated)\n"; exit(1);
    }
} else {
    echo "FAIL (Token lookup failed)\n"; exit(1);
}

// TEST 2: Password Reset Flow
echo "[TEST 2] Password Reset Flow: ";
$resetToken = $pwdResetModel->createToken($testEmail);
$validReset = $pwdResetModel->findValidToken($resetToken);
if ($validReset && $validReset['email'] === $testEmail) {
    $newHash = password_hash('NewSecret321!', PASSWORD_BCRYPT);
    Database::query("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $testUserId]);
    $pwdResetModel->deleteForEmail($testEmail);
    $refreshedUser = $userModel->find($testUserId);
    if (password_verify('NewSecret321!', $refreshedUser['password_hash'])) {
        echo "PASS (Reset token verified, password updated, token revoked)\n";
    } else {
        echo "FAIL (Password verification with new password failed)\n"; exit(1);
    }
} else {
    echo "FAIL (Password reset token lookup failed)\n"; exit(1);
}

// TEST 3: Company Creation with Secondary Types
echo "[TEST 3] Company Creation with Secondary Types: ";
$compSlug = $companyModel->createSlug('Alpha Industrial Export');
$secondary = ['supplier', 'logistics_company', 'trading_company'];
$testCompId = $companyModel->create([
    'name' => 'Alpha Industrial Export',
    'slug' => $compSlug,
    'company_type' => 'manufacturer',
    'secondary_types' => json_encode($secondary),
    'country_code' => 'TR',
    'city' => 'Bursa',
    'tax_number' => 'TR-9988776655',
    'website' => 'https://alphaindustrial.demo',
    'verification_status' => 'unverified',
    'status' => 'active',
]);

$createdComp = $companyModel->find($testCompId);
$storedSecondary = json_decode($createdComp['secondary_types'], true);
if ($createdComp['company_type'] === 'manufacturer' && count($storedSecondary) === 3) {
    echo "PASS (Created company #{$testCompId} with multi-type operation support)\n";
} else {
    echo "FAIL (Failed to verify secondary types)\n"; exit(1);
}

// TEST 4: Duplicate Detection by Tax ID & Name
echo "[TEST 4] Duplicate Record Detection: ";
$duplicatesByTax = $companyModel->findDuplicates('Random Name', 'TR-9988776655', null);
$duplicatesByName = $companyModel->findDuplicates('Alpha Industrial', null, null);
if (count($duplicatesByTax) > 0 && count($duplicatesByName) > 0) {
    echo "PASS (Found matching duplicate by Tax ID and Name)\n";
} else {
    echo "FAIL (Duplicate detection failed)\n"; exit(1);
}

// TEST 5: Company Ownership Claim
echo "[TEST 5] Company Ownership Claim: ";
$claimId = $claimModel->submitClaim($testCompId, $testUserId, 'I am the legal managing director of Alpha Industrial.', null);
$claims = $claimModel->getClaimsForCompany($testCompId);
if ($claimId > 0 && count($claims) > 0) {
    echo "PASS (Claim #{$claimId} recorded successfully)\n";
} else {
    echo "FAIL (Claim recording failed)\n"; exit(1);
}

// TEST 6: Team Member Invitation & Acceptance Flow
echo "[TEST 6] Company Invitation & Acceptance Flow: ";
$inviteeEmail = 'colleague.' . time() . '@example.com';
$inviteToken = $invitationModel->createInvitation($testCompId, $testUserId, $inviteeEmail, 'sales');
$pendingInvite = $invitationModel->findPendingByToken($inviteToken);

if ($pendingInvite && $pendingInvite['email'] === $inviteeEmail && $pendingInvite['role'] === 'sales') {
    // Create invitee user and accept
    $inviteeUserId = $userModel->createWithPassword([
        'first_name' => 'Colleague',
        'last_name' => 'Sales',
        'email' => $inviteeEmail,
        'status' => 'active',
    ], 'Secret123!');

    $companyUserModel->attachUser($testCompId, $inviteeUserId, 'sales', false);
    $invitationModel->markAccepted((int)$pendingInvite['id']);

    $membership = $companyUserModel->findMembership($testCompId, $inviteeUserId);
    if ($membership && $membership['role'] === 'sales') {
        echo "PASS (Invitation issued, redeemed, member attached with role 'sales')\n";
    } else {
        echo "FAIL (Membership attachment failed)\n"; exit(1);
    }
} else {
    echo "FAIL (Invitation token validation failed)\n"; exit(1);
}

// TEST 7: Role Update & Member Removal (RBAC)
echo "[TEST 7] RBAC Role Modification & Member Removal: ";
$companyModel->updateMemberRole($testCompId, $inviteeUserId, 'procurement');
$updatedMem = $companyUserModel->findMembership($testCompId, $inviteeUserId);
if ($updatedMem['role'] !== 'procurement') {
    echo "FAIL (Role update failed)\n"; exit(1);
}

$companyModel->removeMember($testCompId, $inviteeUserId);
$removedMem = $companyUserModel->findMembership($testCompId, $inviteeUserId);
if ($removedMem === null) {
    echo "PASS (Role promoted to 'procurement' and subsequently cleanly removed)\n";
} else {
    echo "FAIL (Member removal failed)\n"; exit(1);
}

// TEST 8: Company Verification Application
echo "[TEST 8] Company Verification Application: ";
$verifAppId = $verificationModel->submitApplication(
    $testCompId,
    $testUserId,
    'REG-2026-99881',
    'Bursa Industrial Tax Directorate',
    null,
    'Export license and ISO 9001:2015 certified manufacturer'
);
$companyModel->update($testCompId, ['verification_status' => 'pending']);
$latestApp = $verificationModel->getLatestForCompany($testCompId);

if ($verifAppId > 0 && $latestApp && $latestApp['status'] === 'pending') {
    echo "PASS (Verification application submitted, status moved to 'pending')\n";
} else {
    echo "FAIL (Verification application failed)\n"; exit(1);
}

// Cleanup test user and company
Database::query("DELETE FROM users WHERE id = ?", [$testUserId]);
Database::query("DELETE FROM users WHERE id = ?", [$inviteeUserId]);
Database::query("DELETE FROM companies WHERE id = ?", [$testCompId]);

echo "\n>>> ALL 8 PHASE 1 TESTS PASSED WITH 100% SUCCESS! <<<\n";
