<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/helpers.php';

// Autoloader
spl_autoload_register(function (string $class) {
    $prefixes = [
        'Core\\' => __DIR__ . '/../core/',
        'App\\'  => __DIR__ . '/../app/',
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

try {
    $pdo = Database::getConnection();

    // 1. Create or Find Representative Partner Company
    $repCompany = Database::fetchOne("SELECT id FROM companies WHERE slug = 'bavaria-trade-agents'");
    if (!$repCompany) {
        $insertCompany = $pdo->prepare("
            INSERT INTO companies (name, slug, company_type, tax_number, country_code, city, address, website, status, verification_status, verification_badge, created_at)
            VALUES (?, ?, 'agent_representative', ?, 'DE', 'Munich', 'Maximilianstrasse 88, 80539 Munich', 'https://bavariatrade.demo', 'active', 'verified', 'Verified Commercial Agent', NOW())
        ");
        $insertCompany->execute([
            'Bavaria Global Trade Agents GmbH',
            'bavaria-trade-agents',
            'DE998877665'
        ]);
        $repCompanyId = (int)$pdo->lastInsertId();

        // Update secondary_types
        $pdo->prepare("UPDATE companies SET secondary_types = ? WHERE id = ?")->execute([json_encode(['distributor']), $repCompanyId]);

        echo "✓ Representative Partner Company seeded (ID: {$repCompanyId}).\n";
    } else {
        $repCompanyId = (int)$repCompany['id'];
        echo "✓ Representative Company exists (ID: {$repCompanyId}).\n";
    }

    // 2. Create Representative User
    $repUser = Database::fetchOne("SELECT id FROM users WHERE email = 'agent@bavariatrade.demo'");
    if (!$repUser) {
        $insertUser = $pdo->prepare("
            INSERT INTO users (first_name, last_name, email, password_hash, phone, status, email_verified_at, created_at)
            VALUES (?, ?, ?, ?, ?, 'active', NOW(), NOW())
        ");
        $insertUser->execute([
            'Thomas',
            'Müller',
            'agent@bavariatrade.demo',
            password_hash('Secret123!', PASSWORD_BCRYPT),
            '+49 89 77665545'
        ]);
        $repUserId = (int)$pdo->lastInsertId();

        $pdo->prepare("INSERT INTO company_users (company_id, user_id, role, status, is_primary, created_at) VALUES (?, ?, 'owner', 'active', 1, NOW())")
            ->execute([$repCompanyId, $repUserId]);

        echo "✓ Representative User created and linked as owner (ID: {$repUserId}).\n";
    } else {
        $repUserId = (int)$repUser['id'];
    }

    // 3. Seed Agency Representation Agreement
    $anadolu = Database::fetchOne("SELECT id FROM companies WHERE slug = 'anadolu-global-textile'");
    $anadoluId = $anadolu ? (int)$anadolu['id'] : 1;

    $existingAgreement = Database::fetchOne("
        SELECT id FROM agency_agreements
        WHERE producer_company_id = ? AND representative_company_id = ?
    ", [$anadoluId, $repCompanyId]);

    if (!$existingAgreement) {
        $insertAgreement = $pdo->prepare("
            INSERT INTO agency_agreements (
                producer_company_id, representative_company_id, agreement_type,
                authorized_countries, authorized_sectors, commission_type, commission_rate,
                start_date, end_date, status, contract_document_url, terms_conditions, created_at
            ) VALUES (?, ?, 'exclusive', ?, 'textile_apparel', 'percentage', 5.00, '2026-01-01', '2027-12-31', 'active', ?, ?, NOW())
        ");

        $insertAgreement->execute([
            $anadoluId,
            $repCompanyId,
            json_encode(['DE', 'AT', 'CH']),
            'https://theexport.local/contracts/AGENCY-ANADOLU-BAVARIA-2026.pdf',
            'Exclusive commercial representation for DACH region (Germany, Austria, Switzerland) covering OEKO-TEX and GOTS certified organic yarns and fabrics.'
        ]);
        $agreementId = (int)$pdo->lastInsertId();
        echo "✓ Exclusive agency representation agreement established (ID: {$agreementId}).\n";

        // 4. Seed Representative Commission Payout Record
        $deal = Database::fetchOne("SELECT id FROM crm_deals WHERE company_id = ? LIMIT 1", [$anadoluId]);
        $dealId = $deal ? (int)$deal['id'] : null;

        $insertPayout = $pdo->prepare("
            INSERT INTO representative_payouts (
                agreement_id, producer_company_id, representative_company_id, deal_id,
                order_reference, deal_amount, commission_amount, currency, status, payment_date, notes, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'USD', 'approved', '2026-12-15', ?, NOW())
        ");

        $insertPayout->execute([
            $agreementId,
            $anadoluId,
            $repCompanyId,
            $dealId,
            'ORD-DACH-2026-88',
            310000.00,
            15500.00,
            'Approved 5% commission on Nordic Sourcing Munich bulk delivery milestone.'
        ]);
        echo "✓ Representative commission payout record seeded ($15,500.00 approved commission).\n";
    } else {
        echo "✓ Agency agreement already exists.\n";
    }

    echo "=== Phase 5 Data Seed Completed! ===\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
