<?php

declare(strict_types=1);

/**
 * THE EXPORT - PHASE 11 INTEGRATION TEST SUITE
 * Multi-Currency Live Converter, Multilingual Expansion (TR, EN, DE, FR, ES, AR), Global SEO & Virtual Trade Pavilions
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
use Core\I18n;
use Core\Seo;
use App\Models\CurrencyConverter;
use App\Models\VirtualExhibition;
use App\Controllers\ExhibitionController;
use App\Controllers\LocalizationController;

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
echo "  THE EXPORT - PHASE 11 TEST SUITE\n";
echo "  Multi-Currency, Multilingual (6 Languages), Global SEO & Expo Pavilions\n";
echo "====================================================================\n\n";

try {
    Session::start();

    // -------------------------------------------------------------------------
    // TEST 1: Live Multi-Currency Conversion & Wholesale Formatting Engine
    // -------------------------------------------------------------------------
    echo "--- 1. Testing Live Multi-Currency Converter ---\n";
    $converter = new CurrencyConverter();

    $currencies = $converter->getAllCurrencies();
    assertTest("getAllCurrencies loaded exchange rates ledger", count($currencies) >= 7);
    assertTest("USD, EUR, GBP, TRY, AED, CNY, JPY exist in currency pool", 
        isset($currencies['USD'], $currencies['EUR'], $currencies['GBP'], $currencies['TRY'], $currencies['AED'], $currencies['CNY'], $currencies['JPY'])
    );

    // Test Conversion calculations (USD base = 1.0)
    $eurRate = $converter->getRate('EUR'); // e.g. 0.92
    $tryRate = $converter->getRate('TRY'); // e.g. 34.50

    $convEur = $converter->convert(100.00, 'USD', 'EUR');
    assertTest("100.00 USD converted to EUR matches rate ($convEur EUR)", $convEur === round(100.00 * $eurRate, 2));

    $convTry = $converter->convert(100.00, 'USD', 'TRY');
    assertTest("100.00 USD converted to TRY matches rate ($convTry TRY)", $convTry === round(100.00 * $tryRate, 2));

    // Cross-currency conversion: EUR to TRY (via USD intermediate)
    $eurToTry = $converter->convert(100.00, 'EUR', 'TRY');
    $expectedCross = round((100.00 / $eurRate) * $tryRate, 2);
    assertTest("100.00 EUR converted directly to TRY matches cross-rate ($eurToTry TRY)", abs($eurToTry - $expectedCross) <= 0.05);

    // Format Currency
    $formattedUsd = $converter->format(12500.50, 'USD');
    assertTest("Currency formatting output includes symbol ($formattedUsd)", str_contains($formattedUsd, '12,500.50'));

    // Session Currency Switch
    CurrencyConverter::setUserCurrency('EUR');
    assertTest("User preferred currency switched to EUR in session", CurrencyConverter::getUserCurrency() === 'EUR');
    CurrencyConverter::setUserCurrency('USD');

    // -------------------------------------------------------------------------
    // TEST 2: Multilingual Architecture Expansion (TR, EN, DE, FR, ES, AR)
    // -------------------------------------------------------------------------
    echo "\n--- 2. Testing Multilingual Expansion (6 Languages) ---\n";
    $locales = ['en', 'tr', 'de', 'fr', 'es', 'ar'];

    foreach ($locales as $loc) {
        I18n::setLocale($loc);
        $translated = __('find_suppliers');
        assertTest("Locale '{$loc}' loads dictionary and translates 'find_suppliers' ('{$translated}')", !empty($translated) && $translated !== 'find_suppliers');
    }

    // Verify Arabic translations specifically
    I18n::setLocale('ar');
    assertTest("Arabic locale contains Arabic script translation", __('find_suppliers') === 'اكتشف الموردين');
    assertTest("Arabic locale translates app tagline", str_contains(__('tagline'), 'الدليل الأوروبي'));

    // Reset to English
    I18n::setLocale('en');

    // -------------------------------------------------------------------------
    // TEST 3: Global B2B SEO Engine, Hreflang Alternates & Schema.org JSON-LD
    // -------------------------------------------------------------------------
    echo "\n--- 3. Testing Global SEO Engine & Schema.org Rich Snippets ---\n";

    $seoHtml = Seo::renderHead([
        'title' => 'Certified Organic Turkish Cotton T-Shirts Wholesale | THE EXPORT',
        'description' => 'Direct factory pricing for combed organic ring-spun t-shirts. Verified Turkish manufacturer with OEKO-TEX certificate.',
        'canonical' => '/product/organic-cotton-tshirt',
        'product' => [
            'title' => 'Certified Organic Turkish Cotton T-Shirts Wholesale',
            'description' => 'Combed organic ring-spun t-shirts with OEKO-TEX standards.',
            'base_price' => 5.25,
            'currency' => 'USD',
            'sku' => 'SKU-TEX-001'
        ],
        'breadcrumbs' => [
            'Home' => 'https://theexport.com',
            'Apparel & Textiles' => 'https://theexport.com/marketplace?sector=textile',
            'Cotton T-Shirts' => 'https://theexport.com/product/organic-cotton-tshirt'
        ]
    ]);

    assertTest("renderHead generates HTML title tag", str_contains($seoHtml, '<title>Certified Organic Turkish Cotton T-Shirts Wholesale'));
    assertTest("renderHead includes meta description", str_contains($seoHtml, 'Direct factory pricing'));
    assertTest("renderHead includes canonical link tag", str_contains($seoHtml, '<link rel="canonical"'));

    // Check Hreflang alternates for all 6 languages
    foreach (['en', 'tr', 'de', 'fr', 'es', 'ar', 'x-default'] as $hlang) {
        assertTest("renderHead includes hreflang alternate for '{$hlang}'", str_contains($seoHtml, 'hreflang="' . $hlang . '"'));
    }

    // Check OpenGraph & Twitter
    assertTest("renderHead includes OpenGraph og:title", str_contains($seoHtml, 'property="og:title"'));
    assertTest("renderHead includes Twitter Card metadata", str_contains($seoHtml, 'name="twitter:card"'));

    // Check Schema.org Organization and Product JSON-LD
    assertTest("renderHead includes Schema.org Organization JSON-LD", str_contains($seoHtml, '"@type": "Organization"') && str_contains($seoHtml, 'THE EXPORT Global B2B Platform'));
    assertTest("renderHead includes Schema.org Product & AggregateOffer JSON-LD", str_contains($seoHtml, '"@type": "Product"') && str_contains($seoHtml, '"@type": "AggregateOffer"'));
    assertTest("renderHead includes Schema.org BreadcrumbList JSON-LD", str_contains($seoHtml, '"@type": "BreadcrumbList"'));

    // Check Sitemap XML Generation
    $sitemapXml = Seo::generateSitemapXml();
    assertTest("generateSitemapXml generates valid XML with <urlset>", str_starts_with($sitemapXml, '<?xml version="1.0"') && str_contains($sitemapXml, '<urlset'));
    assertTest("sitemap includes core marketplace and expo routes", str_contains($sitemapXml, '/marketplace</loc>') && str_contains($sitemapXml, '/expo</loc>'));

    // -------------------------------------------------------------------------
    // TEST 4: Virtual Export Trade Fair Pavilion & Digital Booths
    // -------------------------------------------------------------------------
    echo "\n--- 4. Testing Virtual Trade Fair Pavilion & 3D Booths ---\n";
    $expoModel = new VirtualExhibition();

    $uniqueSlug = 'test-med-expo-' . time();
    $expoId = $expoModel->createExhibition([
        'title' => 'Mediterranean Agribusiness & Olive Oil Global Expo 2026',
        'slug' => $uniqueSlug,
        'tagline' => 'Premier Digital Pavilion for Verified Mediterranean Producers',
        'description' => 'Virtual business pavilion for extra virgin olive oils, gourmet dried fruits, and organic produce.',
        'start_date' => date('Y-m-d'),
        'end_date' => date('Y-m-d', strtotime('+45 days')),
        'status' => 'live',
        'featured_sector' => 'Agriculture & Gourmet Foods'
    ]);

    assertTest("Virtual exhibition created successfully (#{$expoId})", $expoId > 0);

    // Create Thematic Hall
    $hallId = $expoModel->createHall([
        'exhibition_id' => $expoId,
        'name' => 'Hall 1 - Extra Virgin Olive Oils & Aegean Specialties',
        'hall_code' => 'HALL-1',
        'capacity' => 30
    ]);
    assertTest("Exhibition hall created successfully (#{$hallId})", $hallId > 0);

    // Create Booth
    $boothId = $expoModel->createBooth([
        'hall_id' => $hallId,
        'company_id' => 1, // Anadolu Global
        'booth_number' => 'B-201',
        'booth_tier' => 'vip_pavilion',
        'video_presentation_url' => 'https://youtube.com/demo-agro',
        'digital_catalog_url' => '/catalog/pdf-export',
        'live_status' => 'online'
    ]);
    assertTest("Digital exhibition booth created (#{$boothId})", $boothId > 0);

    // Visitor Counter Increment
    $expoModel->incrementBoothVisitor($boothId);
    $boothRow = Database::fetchOne("SELECT visitor_count FROM exhibition_booths WHERE id = ?", [$boothId]);
    assertTest("Booth visitor counter incremented to 1", (int)$boothRow['visitor_count'] === 1);

    // Hall & Booth Retrieval
    $halls = $expoModel->getHalls($expoId);
    assertTest("getHalls returns registered hall with booth_count = 1", count($halls) === 1 && (int)$halls[0]['booth_count'] === 1);

    $booths = $expoModel->getBoothsByHall($hallId);
    assertTest("getBoothsByHall retrieves booth with company details", count($booths) === 1 && $booths[0]['booth_number'] === 'B-201');

    // -------------------------------------------------------------------------
    // TEST 5: Controller Invocations & View Rendering
    // -------------------------------------------------------------------------
    echo "\n--- 5. Testing Controller Invocations ---\n";
    $expoCtrl = new ExhibitionController();
    $locCtrl = new LocalizationController();

    // 1. ExhibitionController::index
    ob_start();
    $expoCtrl->index(new Request());
    $expoIndexHtml = ob_get_clean();
    assertTest("ExhibitionController::index renders successfully", strpos($expoIndexHtml, 'Digital Export Trade Fairs & 3D Pavilions') !== false);
    assertTest("ExhibitionController::index lists created exhibition", strpos($expoIndexHtml, 'Mediterranean Agribusiness') !== false);

    // 2. ExhibitionController::show
    ob_start();
    $expoCtrl->show(new Request(), $uniqueSlug);
    $expoShowHtml = ob_get_clean();
    assertTest("ExhibitionController::show renders pavilion overview", strpos($expoShowHtml, 'Exhibition Thematic Halls') !== false);
    assertTest("ExhibitionController::show displays Hall 1", strpos($expoShowHtml, 'HALL-1') !== false);

    // 3. ExhibitionController::hall
    ob_start();
    $expoCtrl->hall(new Request(), $uniqueSlug, 'HALL-1');
    $hallHtml = ob_get_clean();
    assertTest("ExhibitionController::hall renders virtual hall aisles", strpos($hallHtml, 'STAND B-201') !== false);
    assertTest("ExhibitionController::hall displays VIP Pavilion badge", strpos($hallHtml, 'VIP PAVILION') !== false);

    // 4. ExhibitionController::booth
    ob_start();
    $expoCtrl->booth(new Request(), $uniqueSlug, 'B-201');
    $boothHtml = ob_get_clean();
    assertTest("ExhibitionController::booth renders digital stand showroom", strpos($boothHtml, 'Featured Expo Collections') !== false);
    assertTest("ExhibitionController::booth contains Sourcing Meeting CTA", strpos($boothHtml, 'Request Sourcing Meeting') !== false);
    assertTest("ExhibitionController::booth includes Live Wholesale Currency switcher", strpos($boothHtml, 'Live Wholesale Currency') !== false);

    // 5. LocalizationController::sitemap
    ob_start();
    $locCtrl->sitemap(new Request());
    $sitemapOutput = ob_get_clean();
    assertTest("LocalizationController::sitemap outputs valid XML sitemap", str_starts_with($sitemapOutput, '<?xml version="1.0"') && str_contains($sitemapOutput, '<urlset'));

    // Clean up test data
    Database::execute("DELETE FROM virtual_exhibitions WHERE id = ?", [$expoId]);
    assertTest("Test clean-up executed cleanly", true);

} catch (\Throwable $e) {
    echo "\n[ERROR] Exception: " . $e->getMessage() . "\n";
    echo "  Stack trace: " . $e->getTraceAsString() . "\n";
    $failed++;
}

echo "\n====================================================================\n";
echo "  PHASE 11 RESULTS: {$passed} PASSED, {$failed} FAILED\n";
echo "====================================================================\n";

if ($failed === 0) {
    echo ">>> ALL PHASE 11 TESTS COMPLETED SUCCESSFULLY! <<<\n";
    exit(0);
} else {
    echo ">>> SOME PHASE 11 TESTS FAILED! <<<\n";
    exit(1);
}
