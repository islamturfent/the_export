<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Facility;
use App\Models\Product;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class CatalogController extends Controller
{
    private Product $productModel;
    private Category $categoryModel;
    private Facility $facilityModel;
    private Certificate $certificateModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
        $this->facilityModel = new Facility();
        $this->certificateModel = new Certificate();
        $this->auditLog = new AuditLog();
    }

    public function index(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $products = $this->productModel->getForCompany($companyId);

        $this->render('catalog/index', [
            'title' => 'Catalog Management | ' . __('app_name'),
            'products' => $products,
        ], 'layouts/app');
    }

    public function create(Request $request): void
    {
        $categories = $this->categoryModel->getAllWithHierarchy();

        $this->render('catalog/create', [
            'title' => 'Add New Product | ' . __('app_name'),
            'categories' => $categories,
        ], 'layouts/app');
    }

    public function store(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $title = trim((string)$request->input('title'));
        $categoryId = (int)$request->input('category_id');
        $sku = trim((string)$request->input('sku'));
        $hsCode = trim((string)$request->input('hs_code'));
        $description = trim((string)$request->input('description'));
        $moq = (int)$request->input('moq', 1);
        $moqUnit = trim((string)$request->input('moq_unit', 'pieces'));
        $leadTimeDays = (int)$request->input('lead_time_days', 14);
        $currency = strtoupper(trim((string)$request->input('currency', 'USD')));
        $basePrice = (float)$request->input('base_price', 0);
        $imageUrl = trim((string)$request->input('image_url'));
        $status = (string)$request->input('status', 'published');

        // Dynamic technical attributes
        $dynamicAttrs = (array)$request->input('dynamic_attributes', []);

        if (!$title || !$categoryId || $basePrice <= 0) {
            Session::flash('error', 'Title, category, and valid base price are required.');
            $this->redirect('/catalog/create');
        }

        $slug = $this->productModel->createSlug($title);

        $productId = $this->productModel->create([
            'company_id' => $companyId,
            'category_id' => $categoryId,
            'title' => $title,
            'slug' => $slug,
            'sku' => $sku,
            'hs_code' => $hsCode,
            'description' => $description,
            'moq' => $moq,
            'moq_unit' => $moqUnit,
            'lead_time_days' => $leadTimeDays,
            'currency' => $currency,
            'base_price' => $basePrice,
            'image_url' => $imageUrl,
            'dynamic_attributes' => !empty($dynamicAttrs) ? json_encode($dynamicAttrs) : null,
            'status' => $status,
        ]);

        // Process Wholesale Price Tiers
        $tiers = [];
        $tierMin = (array)$request->input('tier_min', []);
        $tierMax = (array)$request->input('tier_max', []);
        $tierPrice = (array)$request->input('tier_price', []);

        for ($i = 0; $i < count($tierMin); $i++) {
            if (!empty($tierMin[$i]) && isset($tierPrice[$i]) && (float)$tierPrice[$i] > 0) {
                $tiers[] = [
                    'min_quantity' => (int)$tierMin[$i],
                    'max_quantity' => !empty($tierMax[$i]) ? (int)$tierMax[$i] : null,
                    'unit_price' => (float)$tierPrice[$i],
                ];
            }
        }

        if (!empty($tiers)) {
            $this->productModel->setPriceTiers($productId, $tiers);
        }

        // Process Uploaded Photos & Image URLs (Multi-Image Support)
        $this->handleImageUploads($productId, $request);

        $this->auditLog->record('catalog.product_created', $companyId, Auth::id(), 'products', $productId, ['title' => $title]);

        Session::flash('success', "Product '{$title}' created successfully.");
        $this->redirect('/catalog');
    }

    public function edit(Request $request, int $id): void
    {
        $companyId = (int)Auth::companyId();
        $product = $this->productModel->find($id);

        if (!$product || (int)$product['company_id'] !== $companyId) {
            Session::flash('error', 'Product not found or access denied.');
            $this->redirect('/catalog');
        }

        $categories = $this->categoryModel->getAllWithHierarchy();
        $tiers = $this->productModel->getPriceTiers($id);
        $images = $this->productModel->getImages($id);
        $attributes = $product['dynamic_attributes'] ? json_decode($product['dynamic_attributes'], true) : [];

        $this->render('catalog/edit', [
            'title' => 'Edit Product | ' . $product['title'],
            'product' => $product,
            'categories' => $categories,
            'tiers' => $tiers,
            'images' => $images,
            'attributes' => is_array($attributes) ? $attributes : [],
        ], 'layouts/app');
    }

    public function update(Request $request, int $id): void
    {
        $companyId = (int)Auth::companyId();
        $product = $this->productModel->find($id);

        if (!$product || (int)$product['company_id'] !== $companyId) {
            Session::flash('error', 'Unauthorized.');
            $this->redirect('/catalog');
        }

        $title = trim((string)$request->input('title'));
        $categoryId = (int)$request->input('category_id');
        $sku = trim((string)$request->input('sku'));
        $hsCode = trim((string)$request->input('hs_code'));
        $description = trim((string)$request->input('description'));
        $moq = (int)$request->input('moq', 1);
        $moqUnit = trim((string)$request->input('moq_unit', 'pieces'));
        $leadTimeDays = (int)$request->input('lead_time_days', 14);
        $currency = strtoupper(trim((string)$request->input('currency', 'USD')));
        $basePrice = (float)$request->input('base_price', 0);
        $imageUrl = trim((string)$request->input('image_url'));
        $status = (string)$request->input('status', 'published');

        $dynamicAttrs = (array)$request->input('dynamic_attributes', []);

        $this->productModel->update($id, [
            'category_id' => $categoryId,
            'title' => $title,
            'sku' => $sku,
            'hs_code' => $hsCode,
            'description' => $description,
            'moq' => $moq,
            'moq_unit' => $moqUnit,
            'lead_time_days' => $leadTimeDays,
            'currency' => $currency,
            'base_price' => $basePrice,
            'image_url' => $imageUrl,
            'dynamic_attributes' => !empty($dynamicAttrs) ? json_encode($dynamicAttrs) : null,
            'status' => $status,
        ]);

        // Update Tiers
        $tiers = [];
        $tierMin = (array)$request->input('tier_min', []);
        $tierMax = (array)$request->input('tier_max', []);
        $tierPrice = (array)$request->input('tier_price', []);

        for ($i = 0; $i < count($tierMin); $i++) {
            if (!empty($tierMin[$i]) && isset($tierPrice[$i]) && (float)$tierPrice[$i] > 0) {
                $tiers[] = [
                    'min_quantity' => (int)$tierMin[$i],
                    'max_quantity' => !empty($tierMax[$i]) ? (int)$tierMax[$i] : null,
                    'unit_price' => (float)$tierPrice[$i],
                ];
            }
        }
        $this->productModel->setPriceTiers($id, $tiers);

        // Process Additional Photos & Image URLs (Multi-Image Support)
        $this->handleImageUploads($id, $request);

        $this->auditLog->record('catalog.product_updated', $companyId, Auth::id(), 'products', $id);

        Session::flash('success', 'Product updated successfully.');
        $this->redirect('/catalog');
    }

    public function deleteImage(Request $request, int $id): void
    {
        $companyId = (int)Auth::companyId();
        $productId = (int)$request->input('product_id');

        $deleted = $this->productModel->deleteImage($id, $companyId);
        if ($deleted) {
            Session::flash('success', 'Photo removed successfully.');
        } else {
            Session::flash('error', 'Unable to remove photo or permission denied.');
        }

        if ($productId > 0) {
            $this->redirect('/catalog/edit/' . $productId);
        } else {
            $this->redirect('/catalog');
        }
    }

    public function setPrimaryImage(Request $request, int $id): void
    {
        $companyId = (int)Auth::companyId();
        $productId = (int)$request->input('product_id');

        $updated = $this->productModel->setPrimaryImage($id, $productId, $companyId);
        if ($updated) {
            Session::flash('success', 'Primary product photo updated.');
        } else {
            Session::flash('error', 'Unable to set primary photo.');
        }

        if ($productId > 0) {
            $this->redirect('/catalog/edit/' . $productId);
        } else {
            $this->redirect('/catalog');
        }
    }

    private function handleImageUploads(int $productId, Request $request): void
    {
        // 1. Process Multi-File Uploads from form (<input type="file" name="product_images[]" multiple>)
        if (isset($_FILES['product_images']) && is_array($_FILES['product_images']['name'])) {
            $uploadDir = dirname(__DIR__, 2) . '/public/uploads/products/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }

            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml'];

            $names = $_FILES['product_images']['name'];
            $tmpNames = $_FILES['product_images']['tmp_name'];
            $errors = $_FILES['product_images']['error'];
            $sizes = $_FILES['product_images']['size'];

            $existingImages = $this->productModel->getImages($productId);
            $hasExistingPrimary = false;
            foreach ($existingImages as $img) {
                if (!empty($img['is_primary'])) {
                    $hasExistingPrimary = true;
                    break;
                }
            }

            for ($i = 0; $i < count($names); $i++) {
                if (empty($names[$i])) {
                    continue;
                }
                if ($errors[$i] === UPLOAD_ERR_OK && is_uploaded_file($tmpNames[$i]) && $sizes[$i] > 0) {
                    $ext = strtolower(pathinfo($names[$i], PATHINFO_EXTENSION));
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $tmpNames[$i]);
                    finfo_close($finfo);

                    if (in_array($ext, $allowedExtensions, true) && in_array($mime, $allowedMimes, true)) {
                        $safeFilename = 'prod_' . $productId . '_' . bin2hex(random_bytes(6)) . '_' . time() . '.' . $ext;
                        $targetPath = $uploadDir . $safeFilename;

                        if (move_uploaded_file($tmpNames[$i], $targetPath)) {
                            $publicUrl = '/uploads/products/' . $safeFilename;
                            $isPrimary = (!$hasExistingPrimary && $i === 0);
                            $this->productModel->addImage($productId, $publicUrl, $isPrimary, $i);
                            if ($isPrimary) {
                                $hasExistingPrimary = true;
                            }
                        }
                    }
                }
            }
        }

        // 2. Process image URLs entered manually (e.g. from external CDN or web link)
        $urlList = (array)$request->input('image_urls', []);
        $singleUrl = trim((string)$request->input('image_url', ''));
        if ($singleUrl !== '') {
            $urlList[] = $singleUrl;
        }

        foreach ($urlList as $url) {
            $cleanUrl = trim((string)$url);
            if ($cleanUrl !== '' && filter_var($cleanUrl, FILTER_VALIDATE_URL)) {
                $existing = $this->productModel->getImages($productId);
                $isPrimary = empty($existing);
                $this->productModel->addImage($productId, $cleanUrl, $isPrimary);
            }
        }
    }

    public function delete(Request $request, int $id): void
    {
        $companyId = (int)Auth::companyId();
        $product = $this->productModel->find($id);

        if ($product && (int)$product['company_id'] === $companyId) {
            $this->productModel->delete($id);
            $this->auditLog->record('catalog.product_deleted', $companyId, Auth::id(), 'products', $id);
            Session::flash('info', 'Product removed from catalog.');
        }

        $this->redirect('/catalog');
    }

    public function facilities(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $facilities = $this->facilityModel->getForCompany($companyId);

        $this->render('catalog/facilities', [
            'title' => 'Production Facilities & Capacities | ' . __('app_name'),
            'facilities' => $facilities,
        ], 'layouts/app');
    }

    public function storeFacility(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $name = trim((string)$request->input('facility_name'));
        $type = (string)$request->input('facility_type', 'factory');
        $city = trim((string)$request->input('city'));
        $country = strtoupper(trim((string)$request->input('country_code', 'TR')));
        $area = (int)$request->input('area_sqm');
        $capacity = trim((string)$request->input('annual_capacity'));
        $workers = (int)$request->input('worker_count');
        $machinery = trim((string)$request->input('machinery_summary'));

        if (!$name) {
            Session::flash('error', 'Facility name is required.');
            $this->redirect('/catalog/facilities');
        }

        $this->facilityModel->create([
            'company_id' => $companyId,
            'facility_name' => $name,
            'facility_type' => $type,
            'country_code' => $country,
            'city' => $city,
            'area_sqm' => $area ?: null,
            'annual_capacity' => $capacity,
            'worker_count' => $workers ?: null,
            'machinery_summary' => $machinery,
        ]);

        $this->auditLog->record('facility.created', $companyId, Auth::id(), 'company_facilities');

        Session::flash('success', 'Production facility added.');
        $this->redirect('/catalog/facilities');
    }

    public function certificates(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $certificates = $this->certificateModel->getForCompany($companyId);

        $this->render('catalog/certificates', [
            'title' => 'Certificates & Compliance Standards | ' . __('app_name'),
            'certificates' => $certificates,
        ], 'layouts/app');
    }

    public function storeCertificate(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $name = trim((string)$request->input('certificate_name'));
        $issuer = trim((string)$request->input('issuer'));
        $number = trim((string)$request->input('certificate_number'));
        $issueDate = $request->input('issue_date') ?: null;
        $expiryDate = $request->input('expiry_date') ?: null;

        if (!$name) {
            Session::flash('error', 'Certificate name is required.');
            $this->redirect('/catalog/certificates');
        }

        $this->certificateModel->create([
            'company_id' => $companyId,
            'certificate_name' => $name,
            'issuer' => $issuer,
            'certificate_number' => $number,
            'issue_date' => $issueDate,
            'expiry_date' => $expiryDate,
            'verification_status' => 'pending',
        ]);

        $this->auditLog->record('certificate.created', $companyId, Auth::id(), 'company_certificates');

        Session::flash('success', 'Certificate added to corporate profile.');
        $this->redirect('/catalog/certificates');
    }
}
