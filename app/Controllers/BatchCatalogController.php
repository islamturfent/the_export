<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\BatchImportLog;
use App\Models\Category;
use App\Models\CrmCustomer;
use App\Models\Product;
use App\Models\ProductCollection;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class BatchCatalogController extends Controller
{
    private Product $productModel;
    private Category $categoryModel;
    private ProductCollection $collectionModel;
    private BatchImportLog $importLogModel;
    private CrmCustomer $customerModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
        $this->collectionModel = new ProductCollection();
        $this->importLogModel = new BatchImportLog();
        $this->customerModel = new CrmCustomer();
        $this->auditLog = new AuditLog();
    }

    /**
     * Display batch CSV import screen
     */
    public function importForm(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $logs = $this->importLogModel->getByCompany($companyId);
        $categories = $this->categoryModel->getAllWithHierarchy();

        $this->render('catalog/batch_import', [
            'title' => 'Batch CSV Catalog Import | ' . __('app_name'),
            'logs' => $logs,
            'categories' => $categories,
        ], 'layouts/app');
    }

    /**
     * Download standard CSV template
     */
    public function downloadTemplate(Request $request): void
    {
        $headers = ['sku', 'title', 'category_id', 'description', 'base_price', 'currency', 'moq', 'moq_unit', 'lead_time_days', 'hs_code', 'image_url', 'status'];
        $sampleRows = [
            ['SKU-1001', 'Organic Combed Cotton T-Shirt', '1', '100% GOTS certified premium combed cotton t-shirt, 180 GSM.', '4.50', 'USD', '250', 'pieces', '14', '6109.10', 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800', 'published'],
            ['SKU-1002', 'Eco-Washed Denim Jeans', '2', 'Sustainable low-water enzyme washed denim jeans.', '14.80', 'USD', '100', 'pieces', '21', '6203.42', '', 'published'],
            ['SKU-1003', 'Recycled Polyester Sport Hoodie', '1', 'High-performance moisture-wicking fleece hoodie.', '18.25', 'EUR', '150', 'pieces', '18', '6110.30', '', 'draft']
        ];

        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="the_export_catalog_template.csv"');
        }

        $fp = fopen('php://output', 'w');
        // Add UTF-8 BOM for Excel compatibility
        fprintf($fp, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($fp, $headers);
        foreach ($sampleRows as $row) {
            fputcsv($fp, $row);
        }
        fclose($fp);
        exit;
    }

    /**
     * Parse and preview CSV data without persisting
     */
    public function previewImport(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $rawRows = $this->extractCsvRows($request);

        if (empty($rawRows)) {
            Session::flash('error', 'No valid CSV data provided. Please upload a .csv file or paste CSV text.');
            $this->redirect('/catalog/batch-import');
            return;
        }

        $parsed = $this->parseAndValidateCsvRows($companyId, $rawRows);

        $this->render('catalog/batch_preview', [
            'title' => 'CSV Import Preview & Validation | ' . __('app_name'),
            'parsedRows' => $parsed['rows'],
            'stats' => $parsed['stats'],
            'rawCsvPayload' => base64_encode(json_encode($parsed['rows'])),
            'originalFilename' => $parsed['filename']
        ], 'layouts/app');
    }

    /**
     * Process and commit CSV rows to database (with SKU upsert)
     */
    public function processImport(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $payload = $request->input('payload');
        $filename = $request->input('filename', 'direct_input.csv');

        $rows = [];
        if (!empty($payload)) {
            $decoded = json_decode(base64_decode($payload), true);
            if (is_array($decoded)) {
                $rows = $decoded;
            }
        } else {
            // Direct upload & process without preview
            $rawRows = $this->extractCsvRows($request);
            if (!empty($rawRows)) {
                $parsed = $this->parseAndValidateCsvRows($companyId, $rawRows);
                $rows = $parsed['rows'];
                $filename = $parsed['filename'];
            }
        }

        if (empty($rows)) {
            Session::flash('error', 'No data to import.');
            $this->redirect('/catalog/batch-import');
            return;
        }

        $imported = 0;
        $updated = 0;
        $failed = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            if (!empty($row['errors'])) {
                $failed++;
                $errors[] = [
                    'row' => $index + 1,
                    'sku' => $row['sku'] ?? 'N/A',
                    'errors' => $row['errors']
                ];
                continue;
            }

            try {
                $productData = [
                    'category_id' => !empty($row['category_id']) ? (int)$row['category_id'] : 1,
                    'title' => trim((string)$row['title']),
                    'sku' => !empty($row['sku']) ? trim((string)$row['sku']) : null,
                    'hs_code' => !empty($row['hs_code']) ? trim((string)$row['hs_code']) : null,
                    'description' => $row['description'] ?? null,
                    'moq' => !empty($row['moq']) ? max(1, (int)$row['moq']) : 1,
                    'moq_unit' => !empty($row['moq_unit']) ? trim((string)$row['moq_unit']) : 'pieces',
                    'lead_time_days' => !empty($row['lead_time_days']) ? (int)$row['lead_time_days'] : 14,
                    'currency' => !empty($row['currency']) ? strtoupper(trim((string)$row['currency'])) : 'USD',
                    'base_price' => isset($row['base_price']) ? max(0.0, (float)$row['base_price']) : 0.00,
                    'image_url' => !empty($row['image_url']) ? trim((string)$row['image_url']) : null,
                    'status' => in_array($row['status'] ?? 'published', ['published', 'draft', 'archived'], true) ? $row['status'] : 'published'
                ];

                $result = $this->productModel->upsertProduct($companyId, $productData);

                if ($result['action'] === 'updated') {
                    $updated++;
                } else {
                    $imported++;
                }
            } catch (\Throwable $e) {
                $failed++;
                $errors[] = [
                    'row' => $index + 1,
                    'sku' => $row['sku'] ?? 'N/A',
                    'errors' => [$e->getMessage()]
                ];
            }
        }

        // Log to batch_import_logs
        $totalRows = count($rows);
        $this->importLogModel->logImport(
            $companyId,
            $filename,
            $totalRows,
            $imported,
            $updated,
            $failed,
            !empty($errors) ? $errors : null
        );

        $this->auditLog->log(
            Auth::id(),
            $companyId,
            'batch_import',
            'product',
            0,
            ['filename' => $filename, 'imported' => $imported, 'updated' => $updated, 'failed' => $failed]
        );

        Session::flash('success', "Batch import completed: {$imported} created, {$updated} updated (SKU matched), {$failed} failed.");
        $this->redirect('/catalog');
    }

    /**
     * Bulk actions on existing products (bulk price %/fixed, status change, category change)
     */
    public function bulkAction(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $action = $request->input('action_type');
        $selectedIds = $request->input('product_ids', []);

        if (!is_array($selectedIds) || empty($selectedIds)) {
            Session::flash('error', 'Please select at least one product to perform bulk action.');
            $this->redirect('/catalog');
            return;
        }

        $productIds = array_map('intval', $selectedIds);
        $count = 0;

        switch ($action) {
            case 'price_percentage':
                $pct = (float)$request->input('price_value', 0.0);
                if ($pct != 0.0) {
                    $count = $this->productModel->bulkUpdatePrices($companyId, $productIds, 'percentage', $pct);
                    Session::flash('success', "Updated base prices by {$pct}% for {$count} products.");
                }
                break;

            case 'price_fixed':
                $fixed = (float)$request->input('price_value', 0.0);
                if ($fixed != 0.0) {
                    $count = $this->productModel->bulkUpdatePrices($companyId, $productIds, 'fixed', $fixed);
                    Session::flash('success', "Adjusted base prices by {$fixed} for {$count} products.");
                }
                break;

            case 'status':
                $status = (string)$request->input('target_status');
                if (in_array($status, ['published', 'draft', 'archived'], true)) {
                    $count = $this->productModel->bulkUpdateStatus($companyId, $productIds, $status);
                    Session::flash('success', "Updated status to '{$status}' for {$count} products.");
                }
                break;

            case 'category':
                $catId = (int)$request->input('target_category_id');
                if ($catId > 0) {
                    $count = $this->productModel->bulkUpdateCategory($companyId, $productIds, $catId);
                    Session::flash('success', "Reassigned {$count} products to category #{$catId}.");
                }
                break;

            default:
                Session::flash('error', 'Unknown bulk action specified.');
                break;
        }

        $this->redirect('/catalog');
    }

    /**
     * Collections listing
     */
    public function collections(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $collections = $this->collectionModel->getByCompany($companyId);

        $this->render('catalog/collections', [
            'title' => 'Country & Buyer Collections | ' . __('app_name'),
            'collections' => $collections,
        ], 'layouts/app');
    }

    /**
     * Create collection form
     */
    public function createCollection(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $products = $this->productModel->getForCompany($companyId);
        $customers = $this->customerModel->getByCompany($companyId);

        $this->render('catalog/collection_create', [
            'title' => 'Create Country or Buyer Collection | ' . __('app_name'),
            'products' => $products,
            'customers' => $customers,
        ], 'layouts/app');
    }

    /**
     * Store new collection
     */
    public function storeCollection(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $name = trim((string)$request->input('name'));

        if (empty($name)) {
            Session::flash('error', 'Collection name is required.');
            $this->redirect('/catalog/collections/create');
            return;
        }

        $targetCountry = $request->input('target_country');
        $targetCustomer = $request->input('target_customer_id');
        $accessType = $request->input('access_type', 'public');
        $description = $request->input('description');

        $collectionId = $this->collectionModel->createCollection([
            'company_id' => $companyId,
            'name' => $name,
            'description' => $description,
            'target_country' => !empty($targetCountry) ? strtoupper(trim((string)$targetCountry)) : null,
            'target_customer_id' => !empty($targetCustomer) ? (int)$targetCustomer : null,
            'access_type' => in_array($accessType, ['public', 'private_link', 'customer_only'], true) ? $accessType : 'public',
            'is_active' => 1
        ]);

        // Add selected products with optional custom pricing
        $productIds = $request->input('selected_products', []);
        $customPrices = $request->input('custom_prices', []);

        if (is_array($productIds)) {
            $items = [];
            foreach ($productIds as $pId) {
                $pId = (int)$pId;
                if ($pId > 0) {
                    $cp = isset($customPrices[$pId]) && is_numeric($customPrices[$pId]) ? (float)$customPrices[$pId] : null;
                    $items[] = [
                        'product_id' => $pId,
                        'custom_price' => $cp,
                    ];
                }
            }
            $this->collectionModel->syncProducts($collectionId, $items);
        }

        Session::flash('success', "Collection '{$name}' created successfully.");
        $this->redirect('/catalog/collections');
    }

    /**
     * Show collection details & products
     */
    public function showCollection(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $collection = $this->collectionModel->findById((int)$id, $companyId);

        if (!$collection) {
            Session::flash('error', 'Collection not found.');
            $this->redirect('/catalog/collections');
            return;
        }

        $products = $this->collectionModel->getProducts((int)$id);

        $this->render('catalog/collection_show', [
            'title' => $collection['name'] . ' | Collection Showcase',
            'collection' => $collection,
            'products' => $products,
        ], 'layouts/app');
    }

    /**
     * Delete collection
     */
    public function deleteCollection(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $this->collectionModel->deleteCollection((int)$id, $companyId);

        Session::flash('success', 'Collection removed successfully.');
        $this->redirect('/catalog/collections');
    }

    /**
     * Public / shareable view of collection (works with token or slug)
     */
    public function publicCollection(Request $request, string $tokenOrSlug): void
    {
        $collection = $this->collectionModel->findBySlugOrToken($tokenOrSlug);

        if (!$collection) {
            http_response_code(404);
            $this->render('errors/404', [
                'title' => 'Collection Not Found | ' . __('app_name')
            ], 'layouts/main');
            return;
        }

        $products = $this->collectionModel->getProducts((int)$collection['id']);

        $this->render('catalog/public_collection', [
            'title' => $collection['name'] . ' | ' . $collection['company_name'],
            'collection' => $collection,
            'products' => $products,
        ], 'layouts/main');
    }

    /**
     * FourSource-inspired Printable / PDF Export Catalog
     */
    public function exportPdf(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = Auth::company();
        $collectionId = $request->query('collection_id');

        $collection = null;
        if (!empty($collectionId)) {
            $collection = $this->collectionModel->findById((int)$collectionId, $companyId);
            $products = $this->collectionModel->getProducts((int)$collectionId);
        } else {
            $products = $this->productModel->getForCompany($companyId);
        }

        // Attach price tiers to products for the brochure
        foreach ($products as &$p) {
            $p['price_tiers'] = $this->productModel->getPriceTiers((int)$p['id']);
        }

        $this->render('catalog/pdf_catalog', [
            'title' => ($collection ? $collection['name'] : $company['name']) . ' - B2B Digital Export Catalog',
            'company' => $company,
            'collection' => $collection,
            'products' => $products,
        ], null); // Render without layout for clean standalone printable view
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private function extractCsvRows(Request $request): array
    {
        $rawRows = [];

        // 1. Check file upload
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = $_FILES['csv_file']['tmp_name'];
            if (is_readable($tmpPath)) {
                $handle = fopen($tmpPath, 'r');
                while (($data = fgetcsv($handle, 4096, ',')) !== false) {
                    $rawRows[] = $data;
                }
                fclose($handle);
            }
        }

        // 2. Fallback to copy-paste textarea
        if (empty($rawRows)) {
            $csvText = trim((string)$request->input('csv_text'));
            if (!empty($csvText)) {
                $lines = preg_split("/\r\n|\n|\r/", $csvText);
                foreach ($lines as $line) {
                    if (trim($line) === '') continue;
                    $row = str_getcsv($line, ',');
                    $rawRows[] = $row;
                }
            }
        }

        return $rawRows;
    }

    private function parseAndValidateCsvRows(int $companyId, array $rawRows): array
    {
        $filename = $_FILES['csv_file']['name'] ?? 'pasted_catalog_data.csv';

        if (empty($rawRows)) {
            return ['rows' => [], 'stats' => ['total' => 0, 'valid' => 0, 'invalid' => 0], 'filename' => $filename];
        }

        // Detect header row
        $firstRow = $rawRows[0];
        $headerMap = [];
        $hasHeader = false;

        $knownColumns = ['sku', 'title', 'category_id', 'description', 'base_price', 'currency', 'moq', 'moq_unit', 'lead_time_days', 'hs_code', 'image_url', 'status'];

        foreach ($firstRow as $idx => $cell) {
            $cleanCell = strtolower(trim((string)$cell));
            // strip UTF-8 BOM if present
            $cleanCell = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $cleanCell);
            if (in_array($cleanCell, $knownColumns, true)) {
                $headerMap[$cleanCell] = $idx;
                $hasHeader = true;
            }
        }

        $dataRows = $hasHeader ? array_slice($rawRows, 1) : $rawRows;

        // Default mapping if no matching header found
        if (!$hasHeader) {
            $defaultCols = ['sku', 'title', 'category_id', 'description', 'base_price', 'currency', 'moq', 'moq_unit', 'lead_time_days', 'hs_code', 'image_url', 'status'];
            foreach ($defaultCols as $idx => $col) {
                $headerMap[$col] = $idx;
            }
        }

        // Fetch existing SKUs for this company to determine update vs insert
        $existingSkus = Database::fetchAll(
            "SELECT sku FROM products WHERE company_id = ? AND sku IS NOT NULL",
            [$companyId]
        );
        $skuMap = array_column($existingSkus, 'sku');
        $skuLookup = array_flip($skuMap);

        $parsedRows = [];
        $validCount = 0;
        $invalidCount = 0;

        foreach ($dataRows as $rIndex => $row) {
            if (empty(array_filter($row))) {
                continue; // Skip empty rows
            }

            $item = [
                'sku' => isset($headerMap['sku']) && isset($row[$headerMap['sku']]) ? trim((string)$row[$headerMap['sku']]) : null,
                'title' => isset($headerMap['title']) && isset($row[$headerMap['title']]) ? trim((string)$row[$headerMap['title']]) : '',
                'category_id' => isset($headerMap['category_id']) && isset($row[$headerMap['category_id']]) ? (int)$row[$headerMap['category_id']] : 1,
                'description' => isset($headerMap['description']) && isset($row[$headerMap['description']]) ? trim((string)$row[$headerMap['description']]) : '',
                'base_price' => isset($headerMap['base_price']) && isset($row[$headerMap['base_price']]) ? (float)$row[$headerMap['base_price']] : 0.0,
                'currency' => isset($headerMap['currency']) && isset($row[$headerMap['currency']]) && !empty(trim((string)$row[$headerMap['currency']])) ? strtoupper(trim((string)$row[$headerMap['currency']])) : 'USD',
                'moq' => isset($headerMap['moq']) && isset($row[$headerMap['moq']]) ? max(1, (int)$row[$headerMap['moq']]) : 1,
                'moq_unit' => isset($headerMap['moq_unit']) && isset($row[$headerMap['moq_unit']]) && !empty(trim((string)$row[$headerMap['moq_unit']])) ? trim((string)$row[$headerMap['moq_unit']]) : 'pieces',
                'lead_time_days' => isset($headerMap['lead_time_days']) && isset($row[$headerMap['lead_time_days']]) ? (int)$row[$headerMap['lead_time_days']] : 14,
                'hs_code' => isset($headerMap['hs_code']) && isset($row[$headerMap['hs_code']]) ? trim((string)$row[$headerMap['hs_code']]) : null,
                'image_url' => isset($headerMap['image_url']) && isset($row[$headerMap['image_url']]) ? trim((string)$row[$headerMap['image_url']]) : null,
                'status' => isset($headerMap['status']) && isset($row[$headerMap['status']]) && !empty(trim((string)$row[$headerMap['status']])) ? trim((string)$row[$headerMap['status']]) : 'published',
                'errors' => [],
                'action' => 'insert'
            ];

            // Validations
            if (empty($item['title'])) {
                $item['errors'][] = 'Product title is required';
            } elseif (mb_strlen($item['title']) < 2) {
                $item['errors'][] = 'Title must be at least 2 characters';
            }

            if ($item['base_price'] < 0) {
                $item['errors'][] = 'Base price cannot be negative';
            }

            if (!empty($item['sku']) && isset($skuLookup[$item['sku']])) {
                $item['action'] = 'update';
            }

            if (empty($item['errors'])) {
                $validCount++;
            } else {
                $invalidCount++;
            }

            $parsedRows[] = $item;
        }

        return [
            'rows' => $parsedRows,
            'stats' => [
                'total' => count($parsedRows),
                'valid' => $validCount,
                'invalid' => $invalidCount,
            ],
            'filename' => $filename
        ];
    }
}
