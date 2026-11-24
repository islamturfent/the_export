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

    $convCount = (int)$pdo->query("SELECT COUNT(*) as c FROM conversations")->fetch()['c'];
    if ($convCount === 0) {
        $anadolu = Database::fetchOne("SELECT id FROM companies WHERE slug = 'anadolu-global-textile'");
        $anadoluId = $anadolu ? (int)$anadolu['id'] : 1;

        $nordic = Database::fetchOne("SELECT id FROM companies WHERE slug = 'nordic-sourcing-gmbh'");
        $nordicId = $nordic ? (int)$nordic['id'] : 2;

        $kerem = Database::fetchOne("SELECT id FROM users WHERE email = 'supplier@anadoluexport.com'");
        $keremId = $kerem ? (int)$kerem['id'] : 2;

        $sophia = Database::fetchOne("SELECT id FROM users WHERE email = 'buyer@globaltrade.de'");
        $sophiaId = $sophia ? (int)$sophia['id'] : 3;

        $rfq = Database::fetchOne("SELECT id, title FROM rfqs ORDER BY id ASC LIMIT 1");
        $rfqId = $rfq ? (int)$rfq['id'] : null;

        // 1. Seed Commercial Conversation
        $insertConv = $pdo->prepare("
            INSERT INTO conversations (company_a_id, company_b_id, context_type, context_id, subject, last_message_at)
            VALUES (?, ?, 'rfq', ?, ?, NOW())
        ");
        $insertConv->execute([
            $anadoluId,
            $nordicId,
            $rfqId,
            "Re: 50,000 Meters GOTS Cotton Inquiry - Lab Dip Approval"
        ]);
        $convId = (int)$pdo->lastInsertId();

        // 2. Seed Messages
        $insertMsg = $pdo->prepare("
            INSERT INTO messages (conversation_id, sender_company_id, sender_user_id, message, is_read, created_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $insertMsg->execute([
            $convId,
            $anadoluId,
            $keremId,
            "Dear Sophia, thank you for considering our Demirtas spinning facility. We have prepared physical lab dips for Pantone 19-4052 Classic Navy and Optical White. May we confirm your express delivery address in Munich?",
            1,
            date('Y-m-d H:i:s', time() - 7200)
        ]);

        $insertMsg->execute([
            $convId,
            $nordicId,
            $sophiaId,
            "Hello Kerem, excellent progress. Please dispatch to: Nordic Sourcing GmbH, Procurement Lab, Maximilianstrasse 42, 80539 Munich. If the lab dips match our spectrophotometer tolerances, we will proceed to final contract acceptance.",
            1,
            date('Y-m-d H:i:s', time() - 3600)
        ]);

        $insertMsg->execute([
            $convId,
            $anadoluId,
            $keremId,
            "Understood Sophia. The DHL Express tracking number will be provided tomorrow morning. Our GOTS transaction certificate draft is also ready for your legal team's review.",
            0,
            date('Y-m-d H:i:s')
        ]);

        echo "✓ Commercial messages and conversation thread seeded.\n";

        // 3. Seed Private CRM Customers for Anadolu Global Textile (Strict Tenant Isolation)
        $insertCust = $pdo->prepare("
            INSERT INTO crm_customers (company_id, target_company_id, customer_name, contact_person, email, phone, country_code, city, assigned_user_id, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $insertCust->execute([
            $anadoluId,
            $nordicId,
            'Nordic Sourcing & Procurement GmbH',
            'Sophia Müller',
            'buyer@globaltrade.de',
            '+49 89 5550199',
            'DE',
            'Munich',
            $keremId,
            'prospect'
        ]);
        $cust1_Id = (int)$pdo->lastInsertId();

        $insertCust->execute([
            $anadoluId,
            null,
            'Bavarian Heritage Garments Ltd.',
            'Hans Gruber',
            'hans@bavariangarments.demo',
            '+49 89 4433221',
            'DE',
            'Augsburg',
            $keremId,
            'lead'
        ]);
        $cust2_Id = (int)$pdo->lastInsertId();

        echo "✓ Private CRM customer pool seeded for tenant #{$anadoluId}.\n";

        // 4. Seed CRM Deals in Sales Pipeline (8 Stages)
        $insertDeal = $pdo->prepare("
            INSERT INTO crm_deals (company_id, customer_id, assigned_user_id, title, value, currency, stage, win_probability, expected_close_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $insertDeal->execute([
            $anadoluId,
            $cust1_Id,
            $keremId,
            'Nordic Sourcing - 50k Meters Organic Cotton Contract',
            310000.00,
            'USD',
            'negotiation', // Stage: negotiation
            80,
            date('Y-m-d', time() + (21 * 86400))
        ]);
        $deal1_Id = (int)$pdo->lastInsertId();

        $insertDeal->execute([
            $anadoluId,
            $cust2_Id,
            $keremId,
            'Bavarian Garments - Raw Selvedge Denim Trial Batch',
            45000.00,
            'USD',
            'meeting', // Stage: meeting
            50,
            date('Y-m-d', time() + (45 * 86400))
        ]);

        echo "✓ CRM sales pipeline opportunities seeded across stages.\n";

        // 5. Seed CRM Tasks & Reminders
        $insertTask = $pdo->prepare("
            INSERT INTO crm_tasks (company_id, deal_id, customer_id, assigned_user_id, title, description, due_date, is_completed)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ");

        $insertTask->execute([
            $anadoluId,
            $deal1_Id,
            $cust1_Id,
            $keremId,
            'Dispatch DHL Express package with Pantone Lab Dips',
            'Send package to Maximilianstrasse 42 Munich and record tracking number in conversation.',
            date('Y-m-d H:i:s', time() + (24 * 3600))
        ]);

        // 6. Seed CRM Activity Log
        $insertAct = $pdo->prepare("
            INSERT INTO crm_activities (company_id, customer_id, deal_id, user_id, activity_type, summary, details, activity_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $insertAct->execute([
            $anadoluId,
            $cust1_Id,
            $deal1_Id,
            $keremId,
            'call',
            'Video Call with Head of Sourcing Sophia',
            'Discussed lead times and spinning schedule. Agreed on $6.20 FOB Izmir price point. Lab dips required prior to sign-off.'
        ]);

        echo "✓ CRM tasks and activity history seeded.\n";
    } else {
        echo "✓ CRM data already seeded ({$convCount} conversations found).\n";
    }

    echo "=== Phase 4 Data Seed Completed! ===\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
