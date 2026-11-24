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

    $rfqCount = (int)$pdo->query("SELECT COUNT(*) as c FROM rfqs")->fetch()['c'];
    if ($rfqCount === 0) {
        // Find Nordic Sourcing (Buyer), Anadolu Textile (Supplier), and Categories
        $nordic = Database::fetchOne("SELECT id FROM companies WHERE slug = 'nordic-sourcing-gmbh'");
        $nordicId = $nordic ? (int)$nordic['id'] : 2;

        $sophia = Database::fetchOne("SELECT id FROM users WHERE email = 'buyer@globaltrade.de'");
        $sophiaId = $sophia ? (int)$sophia['id'] : 3;

        $anadolu = Database::fetchOne("SELECT id FROM companies WHERE slug = 'anadolu-global-textile'");
        $anadoluId = $anadolu ? (int)$anadolu['id'] : 1;

        $kerem = Database::fetchOne("SELECT id FROM users WHERE email = 'supplier@anadoluexport.com'");
        $keremId = $kerem ? (int)$kerem['id'] : 2;

        $subFabric = Database::fetchOne("SELECT id FROM categories WHERE slug = 'organic-fabrics-cotton'");
        $catFabricId = $subFabric ? (int)$subFabric['id'] : 4;

        $subOlive = Database::fetchOne("SELECT id FROM categories WHERE slug = 'olive-oil-specialties'");
        $catOliveId = $subOlive ? (int)$subOlive['id'] : 7;

        $insertRfq = $pdo->prepare("
            INSERT INTO rfqs (company_id, user_id, category_id, title, slug, quantity, quantity_unit, target_unit_price, currency, incoterm, destination_country, destination_city, delivery_deadline, technical_specifications, is_confidential, access_type, status, expires_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'public_pool', 'published', ?)
        ");

        // RFQ 1: Open GOTS Organic Cotton RFQ
        $insertRfq->execute([
            $nordicId,
            $sophiaId,
            $catFabricId,
            '50,000 Meters GOTS Certified Organic Cotton Poplin Fabric',
            '50000-meters-gots-organic-cotton-poplin',
            50000,
            'meters',
            6.50,
            'USD',
            'FOB',
            'DE',
            'Hamburg',
            date('Y-m-d', time() + (60 * 86400)),
            "Requirements:\n- 100% GOTS certified organic combed cotton poplin weave.\n- Fabric Weight: 130 GSM (+/- 3%).\n- Yarn Count: 40/1 Ne x 40/1 Ne.\n- 25,000 meters Optical White, 25,000 meters Pantone 19-4052 Classic Navy.\n- Pre-shrunk, mercerized finish with max 3% residual shrinkage.\n- Full mill test reports and GOTS transaction certificates mandatory with shipment.",
            0,
            date('Y-m-d', time() + (30 * 86400))
        ]);
        $rfq1_Id = (int)$pdo->lastInsertId();

        // RFQ 2: Confidential Bulk Olive Oil RFQ
        $insertRfq->execute([
            $nordicId,
            $sophiaId,
            $catOliveId,
            '10,000 Tins Early Harvest Extra Virgin Olive Oil (5-Litre Bulk Cans)',
            '10000-tins-early-harvest-evoo-5l',
            10000,
            'pieces (5L tins)',
            34.00,
            'EUR',
            'CIF',
            'DE',
            'Bremen Port',
            date('Y-m-d', time() + (45 * 86400)),
            "Commercial Specifications:\n- Extra Virgin Grade with free oleic acidity < 0.35% at bottling.\n- Cold pressed within 6 hours of early harvesting.\n- 5-Litre lithographed food-grade metal canisters with pull-up spout.\n- Private label lithography or English/German compliant nutritional labeling.\n- Certificate of Analysis from IOC accredited laboratory.",
            1, // Confidential buyer
            date('Y-m-d', time() + (25 * 86400))
        ]);
        $rfq2_Id = (int)$pdo->lastInsertId();

        echo "✓ Seeded 2 commercial RFQs (1 public, 1 confidential).\n";

        // Seed Initial Quotation from Anadolu Textile for RFQ 1
        $insertQuote = $pdo->prepare("
            INSERT INTO quotations (rfq_id, supplier_company_id, supplier_user_id, version, unit_price, total_price, currency, moq_offered, lead_time_days, incoterm, payment_terms, validity_date, notes, status)
            VALUES (?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted')
        ");

        $unitPrice = 6.20;
        $totalPrice = 50000 * $unitPrice; // $310,000 USD
        $insertQuote->execute([
            $rfq1_Id,
            $anadoluId,
            $keremId,
            $unitPrice,
            $totalPrice,
            'USD',
            10000,
            42,
            'FOB',
            '30% Advance T/T, 70% against shipping documents & B/L copy',
            date('Y-m-d', time() + (30 * 86400)),
            "We have reviewed your GOTS technical sheet in detail. Our Demirtas spinning and weaving plant has current spinning capacity available. We are pleased to quote $6.20/m FOB Izmir Port. Full GOTS Transaction Certificate (TC) and OEKO-TEX Class I lab dips will be provided for your physical approval prior to bulk production.",
        ]);
        $quote1_Id = (int)$pdo->lastInsertId();

        // Seed Notification for Buyer Sophia
        $insertNotif = $pdo->prepare("
            INSERT INTO notifications (user_id, company_id, title, message, link)
            VALUES (?, ?, ?, ?, ?)
        ");

        $insertNotif->execute([
            $sophiaId,
            $nordicId,
            'New Quotation Received',
            'Anadolu Global Textile has submitted a quotation of $6.20/m for RFQ #1.',
            '/rfq/50000-meters-gots-organic-cotton-poplin'
        ]);

        echo "✓ Seeded demo supplier quotation and buyer notification.\n";
    } else {
        echo "✓ RFQs already seeded ({$rfqCount} found).\n";
    }

    echo "=== Phase 3 Seed Completed! ===\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
