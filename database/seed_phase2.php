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

    // Check if categories already seeded
    $catCount = (int)$pdo->query("SELECT COUNT(*) as c FROM categories")->fetch()['c'];
    if ($catCount === 0) {
        // 1. Seed Categories & Subcategories
        $insertCat = $pdo->prepare("
            INSERT INTO categories (parent_id, name, slug, sector, icon, sort_order)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        // Main Categories
        $insertCat->execute([null, 'Apparel & Textiles', 'apparel-textiles', 'textile_apparel', '🧵', 1]);
        $textileId = (int)$pdo->lastInsertId();

        $insertCat->execute([null, 'Industrial Machinery & Equipment', 'industrial-machinery', 'machinery_industrial', '⚙️', 2]);
        $machineryId = (int)$pdo->lastInsertId();

        $insertCat->execute([null, 'Food & Agriculture Products', 'food-agriculture', 'food_agriculture', '🌿', 3]);
        $foodId = (int)$pdo->lastInsertId();

        // Subcategories
        $insertCat->execute([$textileId, 'Organic Fabrics & Cotton', 'organic-fabrics-cotton', 'textile_apparel', '🧶', 1]);
        $subFabricId = (int)$pdo->lastInsertId();

        $insertCat->execute([$textileId, 'Finished Garments & Apparel', 'finished-garments-apparel', 'textile_apparel', '👕', 2]);
        $subGarmentId = (int)$pdo->lastInsertId();

        $insertCat->execute([$machineryId, 'CNC Machine Centers', 'cnc-machine-centers', 'machinery_industrial', '🔧', 1]);
        $subCncId = (int)$pdo->lastInsertId();

        $insertCat->execute([$foodId, 'Olive Oil & Mediterranean Specialties', 'olive-oil-specialties', 'food_agriculture', '🫒', 1]);
        $subOliveId = (int)$pdo->lastInsertId();

        echo "✓ Categories and subcategories seeded.\n";

        // Get Anadolu Global Textile (Company #1) and Bosphorus Goods (Company #3)
        $anadolu = Database::fetchOne("SELECT id FROM companies WHERE slug = 'anadolu-global-textile'");
        $anadoluId = $anadolu ? (int)$anadolu['id'] : 1;

        $bosphorus = Database::fetchOne("SELECT id FROM companies WHERE slug = 'bosphorus-goods'");
        $bosphorusId = $bosphorus ? (int)$bosphorus['id'] : 3;

        // 2. Seed Facilities
        $insertFacility = $pdo->prepare("
            INSERT INTO company_facilities (company_id, facility_name, facility_type, country_code, city, area_sqm, annual_capacity, worker_count, machinery_summary)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $insertFacility->execute([
            $anadoluId,
            'Demirtas Spinning & Weaving Mill 1',
            'factory',
            'TR',
            'Bursa',
            32000,
            '1,500,000 meters / year',
            280,
            '45x Picanol OmniPlus Airjet Looms, Rieter Ring Spinning Systems, Monforts Stenter Line'
        ]);

        $insertFacility->execute([
            $bosphorusId,
            'Alsancak Olive Pressing & Cold Extraction Facility',
            'factory',
            'TR',
            'Izmir',
            12500,
            '850,000 Liters / season',
            65,
            'Pieralisi Continuous Extraction Systems, Nitrogen Automated Bottling Facility'
        ]);

        echo "✓ Production facilities seeded.\n";

        // 3. Seed Certificates
        $insertCert = $pdo->prepare("
            INSERT INTO company_certificates (company_id, certificate_name, issuer, certificate_number, issue_date, expiry_date, verification_status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $insertCert->execute([
            $anadoluId,
            'OEKO-TEX Standard 100 Class I',
            'Hohenstein Textile Testing Institute',
            'OEK-2024-99881',
            '2024-01-15',
            '2027-01-14',
            'verified'
        ]);

        $insertCert->execute([
            $anadoluId,
            'GOTS (Global Organic Textile Standard)',
            'Control Union Certifications',
            'GOTS-CU-884321',
            '2024-03-01',
            '2027-03-01',
            'verified'
        ]);

        $insertCert->execute([
            $bosphorusId,
            'ISO 22000:2018 Food Safety Management',
            'TUV Rheinland Group',
            'ISO-FS-554412',
            '2023-11-10',
            '2026-11-09',
            'verified'
        ]);

        echo "✓ Certifications seeded.\n";

        // 4. Seed Products with Dynamic Attributes & Tiered Pricing
        $insertProd = $pdo->prepare("
            INSERT INTO products (company_id, category_id, title, slug, sku, hs_code, description, moq, moq_unit, lead_time_days, currency, base_price, dynamic_attributes, status, is_featured)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', ?)
        ");

        // Product A: Organic Combed Cotton Single Jersey (Textile Dynamic Attributes)
        $textileAttributes = [
            'fabric_weight_gsm' => '190 GSM',
            'composition' => '100% Combed Organic Cotton',
            'yarn_count' => '30/1 Ne',
            'width_cm' => '185 cm (Open Width)',
            'shrinkage' => '< 4% after wash',
            'certifications' => ['GOTS', 'OEKO-TEX Standard 100'],
            'sustainable' => true,
        ];

        $insertProd->execute([
            $anadoluId,
            $subFabricId,
            'Certified 100% Organic Combed Cotton Single Jersey Fabric',
            'certified-organic-combed-cotton-single-jersey',
            'AGT-FAB-001',
            '5208.21.00',
            'Premium international grade organic combed single jersey fabric. Ideal for luxury t-shirts, loungewear, and baby apparel. Pre-shrunk, mercerized with exceptional color fastness (Grade 4-5). Custom Pantone reactive dyeing available upon request.',
            500,
            'meters',
            21,
            'USD',
            7.80,
            json_encode($textileAttributes),
            1
        ]);
        $prodA_Id = (int)$pdo->lastInsertId();

        // Product B: Heavy Duty Selvedge Denim Fabric
        $denimAttributes = [
            'fabric_weight_gsm' => '420 GSM (14.5 oz)',
            'composition' => '98% Turkish Cotton, 2% Elastane',
            'weave' => '3/1 Right Hand Twill with Red Selvedge ID',
            'dyeing' => '12-Dip Pure Indigo Rope Dye',
            'certifications' => ['OEKO-TEX 100'],
            'sustainable' => true,
        ];

        $insertProd->execute([
            $anadoluId,
            $subFabricId,
            'Vintage 14.5oz Raw Selvedge Indigo Denim Fabric',
            'vintage-14-5oz-raw-selvedge-denim',
            'AGT-DNM-042',
            '5209.42.00',
            'Authentic shuttle-loom woven red-line selvedge denim. Crafted using premium long-staple Aegean cotton and pure natural indigo rope dyeing techniques. Outstanding fading potential for heritage denim brands.',
            300,
            'meters',
            28,
            'USD',
            11.50,
            json_encode($denimAttributes),
            1
        ]);
        $prodB_Id = (int)$pdo->lastInsertId();

        // Product C: Organic Extra Virgin Olive Oil (Food Dynamic Attributes)
        $foodAttributes = [
            'acidity_max' => '0.35% (Extra Virgin Grade)',
            'harvest_year' => '2026/2027 Early Harvest',
            'extraction' => 'Cold Extracted (< 24°C within 4 hours of harvest)',
            'packaging' => 'Dark Glass Marasca Bottle / Metal Tin Can',
            'shelf_life' => '24 Months',
            'certifications' => ['ISO 22000', 'EU Organic', 'Halal', 'Kosher'],
        ];

        $insertProd->execute([
            $bosphorusId,
            $subOliveId,
            'Aegean Early Harvest Cold-Pressed Extra Virgin Olive Oil',
            'aegean-early-harvest-evoo',
            'BOS-OIL-750',
            '1509.20.00',
            'Monovarietal Ayvalik olive oil extracted from pristine hillside groves along the Aegean coast. Rich in natural polyphenols (> 420 mg/kg) and antioxidants. Delicately balanced grassy aroma with hints of green almond and artichoke.',
            200,
            'pieces (750ml bottles)',
            14,
            'EUR',
            8.40,
            json_encode($foodAttributes),
            1
        ]);
        $prodC_Id = (int)$pdo->lastInsertId();

        // 5. Seed Wholesale Tiered Price Tiers
        $insertTier = $pdo->prepare("
            INSERT INTO product_price_tiers (product_id, min_quantity, max_quantity, unit_price)
            VALUES (?, ?, ?, ?)
        ");

        // Product A Tiers
        $insertTier->execute([$prodA_Id, 500, 1999, 7.80]);
        $insertTier->execute([$prodA_Id, 2000, 4999, 7.10]);
        $insertTier->execute([$prodA_Id, 5000, null, 6.40]);

        // Product B Tiers
        $insertTier->execute([$prodB_Id, 300, 999, 11.50]);
        $insertTier->execute([$prodB_Id, 1000, 2999, 10.40]);
        $insertTier->execute([$prodB_Id, 3000, null, 9.20]);

        // Product C Tiers
        $insertTier->execute([$prodC_Id, 200, 999, 8.40]);
        $insertTier->execute([$prodC_Id, 1000, 4999, 7.60]);
        $insertTier->execute([$prodC_Id, 5000, null, 6.90]);

        echo "✓ Seeded products with dynamic industry specs and tiered pricing.\n";
    } else {
        echo "✓ Categories and catalog already seeded ({$catCount} categories found).\n";
    }

    echo "=== Phase 2 Data Seed Completed! ===\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
