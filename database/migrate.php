<?php

/**
 * Migration & Seed Runner for The Export
 * Run via CLI: php database/migrate.php
 */

declare(strict_types=1);

$config = require __DIR__ . '/../config/database.php';

try {
    // 1. Connect without database to ensure DB creation
    $dsnNoDb = sprintf('mysql:host=%s;port=%d;charset=%s', $config['host'], $config['port'], $config['charset']);
    $pdoNoDb = new PDO($dsnNoDb, $config['username'], $config['password'], $config['options']);
    $pdoNoDb->exec(sprintf('CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', $config['database']));
    echo "✓ Database `{$config['database']}` verified or created.\n";

    // 2. Connect to the database
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']);
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);

    // 3. Execute schema
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    $pdo->exec($sql);
    echo "✓ Schema tables created successfully.\n";

    // 4. Seed baseline data if users table is empty
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $count = (int)$stmt->fetch()['count'];

    if ($count === 0) {
        $defaultPassword = password_hash('Secret123!', PASSWORD_BCRYPT);

        // Seed Users
        $insertUser = $pdo->prepare("
            INSERT INTO users (first_name, last_name, email, password_hash, phone, status, email_verified_at)
            VALUES (?, ?, ?, ?, ?, 'active', NOW())
        ");

        $insertUser->execute(['Alex', 'Vanderbilt', 'admin@theexport.com', $defaultPassword, '+49 152 1234567']);
        $adminId = (int)$pdo->lastInsertId();

        $insertUser->execute(['Kerem', 'Yilmaz', 'supplier@anadoluexport.com', $defaultPassword, '+90 532 9876543']);
        $supplierId = (int)$pdo->lastInsertId();

        $insertUser->execute(['Sophia', 'Müller', 'buyer@globaltrade.de', $defaultPassword, '+49 89 5550199']);
        $buyerId = (int)$pdo->lastInsertId();

        // Seed Companies
        $insertCompany = $pdo->prepare("
            INSERT INTO companies (name, slug, company_type, secondary_types, country_code, city, address, tax_number, website, verification_status, verification_badge, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");

        $insertCompany->execute([
            'Anadolu Global Textile & Apparel Ltd.',
            'anadolu-global-textile',
            'manufacturer',
            json_encode(['supplier', 'trading_company']),
            'TR',
            'Bursa',
            'Demirtas Organized Industrial Zone, 16245 Bursa, Turkiye',
            'TR-09823412',
            'https://anadoluexport.demo',
            'verified',
            'Verified Manufacturer'
        ]);
        $anadoluId = (int)$pdo->lastInsertId();

        $insertCompany->execute([
            'Nordic Sourcing & Procurement GmbH',
            'nordic-sourcing-gmbh',
            'buyer',
            json_encode(['distributor']),
            'DE',
            'Munich',
            'Maximilianstrasse 42, 80539 Munich, Germany',
            'DE-812345678',
            'https://nordicsourcing.demo',
            'verified',
            'Verified Buyer'
        ]);
        $nordicId = (int)$pdo->lastInsertId();

        $insertCompany->execute([
            'Bosphorus Mediterranean Goods Inc.',
            'bosphorus-goods',
            'supplier',
            json_encode(['manufacturer', 'agent_representative']),
            'TR',
            'Izmir',
            'Alsancak Port District, 35220 Izmir, Turkiye',
            'TR-77665544',
            'https://bosphorusgoods.demo',
            'verified',
            'Verified Supplier'
        ]);
        $bosphorusId = (int)$pdo->lastInsertId();

        // Seed Company Memberships (Multi-Tenant RBAC)
        $insertMember = $pdo->prepare("
            INSERT INTO company_users (company_id, user_id, role, permissions, is_primary, status)
            VALUES (?, ?, ?, ?, ?, 'active')
        ");

        // Admin belongs to Anadolu (owner) and Bosphorus (manager) to test multi-company switching!
        $insertMember->execute([$anadoluId, $adminId, 'owner', json_encode(['all' => true]), 1]);
        $insertMember->execute([$bosphorusId, $adminId, 'manager', json_encode(['sales' => true, 'rfq' => true]), 0]);

        // Supplier Kerem belongs to Anadolu (sales) and Bosphorus (owner)
        $insertMember->execute([$anadoluId, $supplierId, 'sales', json_encode(['catalog' => true, 'rfq_reply' => true]), 1]);
        $insertMember->execute([$bosphorusId, $supplierId, 'owner', json_encode(['all' => true]), 0]);

        // Buyer Sophia belongs to Nordic Sourcing (owner)
        $insertMember->execute([$nordicId, $buyerId, 'owner', json_encode(['all' => true, 'rfq_create' => true]), 1]);

        // Seed initial audit log
        $insertAudit = $pdo->prepare("
            INSERT INTO audit_logs (company_id, user_id, action, entity_type, entity_id, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, '127.0.0.1')
        ");
        $insertAudit->execute([$anadoluId, $adminId, 'company.created', 'companies', $anadoluId, json_encode(['source' => 'system_migration'])]);
        $insertAudit->execute([$nordicId, $buyerId, 'company.created', 'companies', $nordicId, json_encode(['source' => 'system_migration'])]);

        echo "✓ Seeded demo accounts:\n";
        echo "   - Admin / Multi-Company User: admin@theexport.com (Password: Secret123!)\n";
        echo "   - Supplier User: supplier@anadoluexport.com (Password: Secret123!)\n";
        echo "   - Buyer User: buyer@globaltrade.de (Password: Secret123!)\n";
    } else {
        echo "✓ Seed data already exists (found {$count} users).\n";
    }

    echo "\n=== Migration completed successfully! ===\n";
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
