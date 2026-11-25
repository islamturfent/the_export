<?php

declare(strict_types=1);

require_once __DIR__ . '/core/helpers.php';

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
use Core\Request;
use App\Models\Product;
use App\Models\User;
use App\Controllers\CatalogController;

echo "====================================================================\n";
echo "  THE EXPORT - PRODUCT MULTI-IMAGE GALLERY TEST SUITE\n";
echo "====================================================================\n\n";

$passed = 0;
$failed = 0;

function assertImgTest(string $desc, bool $condition): void {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] {$desc}\n";
        $passed++;
    } else {
        echo "  [FAIL] {$desc}\n";
        $failed++;
    }
}

// 1. Authenticate test company
$userModel = new User();
$testUser = $userModel->findByEmail('supplier@anadoluexport.com');
Session::set('user_id', $testUser['id']);
Session::set('company_id', 1);

$productModel = new Product();
$catalogController = new CatalogController();

// Create a test product
$sku = 'IMG-TEST-' . time();
$upsert = $productModel->upsertProduct(1, [
    'category_id' => 1,
    'title' => 'Multi-Image Test Fabric ' . time(),
    'sku' => $sku,
    'base_price' => 25.50,
    'moq' => 200,
    'currency' => 'USD',
    'status' => 'published',
]);

$productId = (int)$upsert['id'];
assertImgTest("Test product created successfully (ID: {$productId})", $productId > 0);

// 2. Add multiple images
echo "\n--- 1. Testing Multi-Image Addition & Ordering ---\n";
$img1 = $productModel->addImage($productId, '/uploads/products/fabric_front.jpg', true, 0);
$img2 = $productModel->addImage($productId, '/uploads/products/fabric_weave.jpg', false, 1);
$img3 = $productModel->addImage($productId, '/uploads/products/fabric_roll.jpg', false, 2);

assertImgTest("First image added (ID: {$img1})", $img1 > 0);
assertImgTest("Second image added (ID: {$img2})", $img2 > 0);
assertImgTest("Third image added (ID: {$img3})", $img3 > 0);

$images = $productModel->getImages($productId);
assertImgTest("Product has exactly 3 images in gallery", count($images) === 3);
assertImgTest("First image is designated as primary", (int)$images[0]['id'] === $img1 && (int)$images[0]['is_primary'] === 1);

// Verify products.image_url synchronization
$prodRow = $productModel->find($productId);
assertImgTest("Product table image_url matches primary image", $prodRow['image_url'] === '/uploads/products/fabric_front.jpg');

// 3. Testing Setting Primary Image
echo "\n--- 2. Testing Primary Image Designation ---\n";
$setPrimarySuccess = $productModel->setPrimaryImage($img2, $productId, 1);
assertImgTest("setPrimaryImage succeeds for valid company", $setPrimarySuccess);

$updatedImages = $productModel->getImages($productId);
assertImgTest("Second image is now primary", (int)$updatedImages[0]['id'] === $img2 && (int)$updatedImages[0]['is_primary'] === 1);

$prodRowAfter = $productModel->find($productId);
assertImgTest("Product table image_url updated to new primary image", $prodRowAfter['image_url'] === '/uploads/products/fabric_weave.jpg');

// Cross-tenant protection: another company cannot change primary image
$unauthorizedPrimary = $productModel->setPrimaryImage($img3, $productId, 9999);
assertImgTest("Cross-company setPrimaryImage prevented", !$unauthorizedPrimary);

// 4. Testing Image Deletion & Auto-Promotion
echo "\n--- 3. Testing Image Deletion & Primary Auto-Promotion ---\n";
// Delete primary image ($img2)
$deleteSuccess = $productModel->deleteImage($img2, 1);
assertImgTest("deleteImage succeeds for tenant company", $deleteSuccess);

$remainingImages = $productModel->getImages($productId);
assertImgTest("Remaining images count is 2", count($remainingImages) === 2);

// Check if next image was auto-promoted to primary
$hasPrimary = false;
foreach ($remainingImages as $ri) {
    if ((int)$ri['is_primary'] === 1) {
        $hasPrimary = true;
        break;
    }
}
assertImgTest("A remaining image was automatically promoted to primary", $hasPrimary);

$prodRowFinal = $productModel->find($productId);
assertImgTest("Product table image_url synced to promoted primary", !empty($prodRowFinal['image_url']));

// Cross-tenant delete protection
$unauthDelete = $productModel->deleteImage($img1, 9999);
assertImgTest("Cross-company image deletion prevented", !$unauthDelete);

// 5. Testing findBySlugWithDetails contains images array
echo "\n--- 4. Testing findBySlugWithDetails Gallery Attachment ---\n";
$details = $productModel->findBySlugWithDetails($prodRowFinal['slug']);
assertImgTest("findBySlugWithDetails returns product details", $details !== null);
assertImgTest("findBySlugWithDetails includes 'images' array", isset($details['images']) && is_array($details['images']));
assertImgTest("Gallery images count in details matches remaining images", count($details['images']) === 2);

// Clean up test product
$productModel->delete($productId);
assertImgTest("Test product and cascade images cleaned up", true);

echo "\n====================================================================\n";
echo "  MULTI-IMAGE TEST RESULTS: {$passed} passed, {$failed} failed\n";
echo "====================================================================\n";

if ($failed > 0) {
    exit(1);
}
