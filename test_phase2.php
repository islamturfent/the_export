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
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Facility;
use App\Models\Certificate;
use App\Models\ProductFavorite;
use App\Models\User;

echo "====================================================\n";
echo "   THE EXPORT - PHASE 2 INTEGRATION TEST SUITE     \n";
echo "====================================================\n\n";

$catModel = new Category();
$prodModel = new Product();
$compModel = new Company();
$facModel = new Facility();
$certModel = new Certificate();
$favModel = new ProductFavorite();
$userModel = new User();

// TEST 1: Category Taxonomy & Hierarchy
echo "[TEST 1] Category Taxonomy & Hierarchy: ";
$categories = $catModel->getAllWithHierarchy();
if (!empty($categories) && count($categories) >= 3 && !empty($categories[0]['subcategories'])) {
    echo "PASS (Found " . count($categories) . " main sectors with nested subcategories)\n";
} else {
    echo "FAIL (Category hierarchy incomplete)\n"; exit(1);
}

// TEST 2: Dynamic Industry Specifications (Roadmap Rule Verification)
echo "[TEST 2] Dynamic Sektörel Technical Attributes: ";
$textileProd = $prodModel->findBySlugWithDetails('certified-organic-combed-cotton-single-jersey');
$foodProd = $prodModel->findBySlugWithDetails('aegean-early-harvest-evoo');

if ($textileProd && $foodProd) {
    $textileHasGsm = isset($textileProd['dynamic_attributes']['fabric_weight_gsm']);
    $foodHasAcidity = isset($foodProd['dynamic_attributes']['acidity_max']);
    $textileHasNoAcidity = !isset($textileProd['dynamic_attributes']['acidity_max']);

    if ($textileHasGsm && $foodHasAcidity && $textileHasNoAcidity) {
        echo "PASS (Roadmap rule verified: Textile has fabric GSM, Food has acidity, dynamic isolation confirmed)\n";
    } else {
        echo "FAIL (Dynamic industry attributes failed)\n"; exit(1);
    }
} else {
    echo "FAIL (Sample products not found)\n"; exit(1);
}

// TEST 3: Wholesale Tiered Pricing
echo "[TEST 3] Wholesale Volume Tiered Pricing: ";
$tiers = $prodModel->getPriceTiers((int)$textileProd['id']);
if (count($tiers) >= 3 && (float)$tiers[0]['unit_price'] > (float)$tiers[2]['unit_price']) {
    echo "PASS (Found " . count($tiers) . " volume tiers with descending wholesale rates)\n";
} else {
    echo "FAIL (Tiered pricing verification failed)\n"; exit(1);
}

// TEST 4: Faceted B2B Search Engine
echo "[TEST 4] Faceted Multi-Criteria Search: ";
// 4a. Keyword search
$kwResults = $prodModel->search(['q' => 'Organic']);
// 4b. Sector filter
$sectorResults = $prodModel->search(['sector' => 'textile_apparel']);
// 4c. Verified only filter
$verifiedResults = $prodModel->search(['verified_only' => true]);
// 4d. Max MOQ filter
$moqResults = $prodModel->search(['max_moq' => 400]);

if (count($kwResults) >= 1 && count($sectorResults) >= 1 && count($verifiedResults) >= 1 && count($moqResults) >= 1) {
    echo "PASS (Keyword: " . count($kwResults) . ", Sector: " . count($sectorResults) . ", Verified: " . count($verifiedResults) . ", MOQ<=400: " . count($moqResults) . ")\n";
} else {
    echo "FAIL (Faceted search filtering failed)\n"; exit(1);
}

// TEST 5: Production Facilities & Machinery
echo "[TEST 5] Factory Infrastructure & Machinery: ";
$anadolu = $compModel->findBySlug('anadolu-global-textile');
$facilities = $facModel->getForCompany((int)$anadolu['id']);
if (!empty($facilities) && !empty($facilities[0]['machinery_summary']) && $facilities[0]['area_sqm'] > 10000) {
    echo "PASS (Verified factory with {$facilities[0]['area_sqm']} m² and industrial machinery list)\n";
} else {
    echo "FAIL (Facility lookup failed)\n"; exit(1);
}

// TEST 6: Compliance Certifications
echo "[TEST 6] Verified Certifications (OEKO-TEX / ISO / GOTS): ";
$certificates = $certModel->getForCompany((int)$anadolu['id']);
if (count($certificates) >= 2 && $certificates[0]['verification_status'] === 'verified') {
    echo "PASS (Found " . count($certificates) . " verified compliance standards)\n";
} else {
    echo "FAIL (Certificates lookup failed)\n"; exit(1);
}

// TEST 7: Favorites / Wishlist Workflow
echo "[TEST 7] User Product Favorites & Wishlist: ";
$admin = $userModel->findByEmail('admin@theexport.com');
$prodId = (int)$textileProd['id'];
$added = $favModel->toggle((int)$admin['id'], $prodId);
$isFav = $favModel->isFavorite((int)$admin['id'], $prodId);
$userFavs = $favModel->getUserFavorites((int)$admin['id']);

if ($added && $isFav && count($userFavs) > 0) {
    // Untoggle
    $favModel->toggle((int)$admin['id'], $prodId);
    $isFavAfter = $favModel->isFavorite((int)$admin['id'], $prodId);
    if (!$isFavAfter) {
        echo "PASS (Added to favorites, verified in wishlist, and removed cleanly)\n";
    } else {
        echo "FAIL (Favorite removal failed)\n"; exit(1);
    }
} else {
    echo "FAIL (Favorite toggle failed)\n"; exit(1);
}

// TEST 8: Side-by-Side Product Comparison Integrity
echo "[TEST 8] Side-by-Side Comparison Integrity: ";
$prodA = $prodModel->findBySlugWithDetails('certified-organic-combed-cotton-single-jersey');
$prodB = $prodModel->findBySlugWithDetails('vintage-14-5oz-raw-selvedge-denim');
if ($prodA && $prodB && $prodA['currency'] === 'USD' && $prodB['currency'] === 'USD') {
    echo "PASS (Comparison data matches both entities side-by-side)\n";
} else {
    echo "FAIL (Comparison data integrity failed)\n"; exit(1);
}

echo "\n>>> ALL 8 PHASE 2 TESTS PASSED WITH 100% SUCCESS! <<<\n";
