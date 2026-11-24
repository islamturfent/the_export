<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ApiKey;
use App\Models\ExternalInquiry;
use App\Models\IntegrationLog;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Webhook;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Response;

class ProducerApiController extends Controller
{
    private ApiKey $apiKeyModel;
    private IntegrationLog $logModel;
    private Product $productModel;
    private Webhook $webhookModel;
    private ExternalInquiry $inquiryModel;

    public function __construct()
    {
        $this->apiKeyModel = new ApiKey();
        $this->logModel = new IntegrationLog();
        $this->productModel = new Product();
        $this->webhookModel = new Webhook();
        $this->inquiryModel = new ExternalInquiry();
    }

    private function authenticateApiKey(Request $request): ?array
    {
        $apiKey = $request->header('X-API-KEY');
        if (empty($apiKey)) {
            $apiKey = (string)$request->input('api_key', '');
        }

        if (empty($apiKey)) {
            return null;
        }

        $apiSecret = $request->header('X-API-SECRET');
        if (empty($apiSecret)) {
            $apiSecret = $request->input('api_secret') ? (string)$request->input('api_secret') : null;
        }

        return $this->apiKeyModel->authenticate($apiKey, $apiSecret);
    }

    public function syncProducts(Request $request): void
    {
        $startTime = microtime(true);
        $keyRecord = $this->authenticateApiKey($request);

        if (!$keyRecord) {
            $this->json([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid or inactive API Key provided in X-API-KEY header.'
            ], 401);
            return;
        }

        $companyId = (int)$keyRecord['company_id'];
        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody, true);

        if (!is_array($payload) || !isset($payload['products']) || !is_array($payload['products'])) {
            $this->logModel->log($companyId, (int)$keyRecord['id'], '/api/v1/producer/products/sync', 'POST', 400, null, ['status' => 'error'], 'Malformed JSON: products array required');
            $this->json([
                'status' => 'error',
                'message' => 'Invalid JSON payload. Expected: {"products": [...]}'
            ], 400);
            return;
        }

        $inserted = 0;
        $updated = 0;
        $errors = [];

        foreach ($payload['products'] as $idx => $prodData) {
            $sku = trim((string)($prodData['sku'] ?? ''));
            $title = trim((string)($prodData['title'] ?? ''));
            $basePrice = (float)($prodData['base_price'] ?? 0);

            if (empty($sku) || empty($title)) {
                $errors[] = "Item at index {$idx} missing SKU or title.";
                continue;
            }

            // Check if SKU already exists for this producer company (Roadmap Deduplication requirement)
            $existing = Database::fetchOne("SELECT id FROM products WHERE company_id = ? AND sku = ?", [$companyId, $sku]);

            $dynamicAttributes = isset($prodData['dynamic_attributes']) && is_array($prodData['dynamic_attributes'])
                ? json_encode($prodData['dynamic_attributes'], JSON_UNESCAPED_UNICODE)
                : null;

            if ($existing) {
                // UPDATE existing product without creating duplicate (SKU Deduplication)
                $sql = "UPDATE products
                        SET title = ?, base_price = ?, currency = ?,
                            lead_time_days = ?, moq = ?, moq_unit = ?, dynamic_attributes = COALESCE(?, dynamic_attributes),
                            updated_at = NOW()
                        WHERE id = ? AND company_id = ?";

                Database::execute($sql, [
                    $title,
                    $basePrice,
                    $prodData['currency'] ?? 'USD',
                    (int)($prodData['lead_time_days'] ?? 14),
                    (int)($prodData['moq'] ?? 100),
                    $prodData['moq_unit'] ?? 'PCS',
                    $dynamicAttributes,
                    (int)$existing['id'],
                    $companyId
                ]);
                $updated++;
            } else {
                // INSERT new product
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-')) . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
                $categoryId = (int)($prodData['category_id'] ?? 1);

                $sql = "INSERT INTO products (
                            company_id, category_id, title, slug, sku, base_price, currency,
                            moq, moq_unit, lead_time_days, dynamic_attributes, status, is_featured, created_at, updated_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', 0, NOW(), NOW())";

                Database::execute($sql, [
                    $companyId,
                    $categoryId,
                    $title,
                    $slug,
                    $sku,
                    $basePrice,
                    $prodData['currency'] ?? 'USD',
                    (int)($prodData['moq'] ?? 100),
                    $prodData['moq_unit'] ?? 'PCS',
                    (int)($prodData['lead_time_days'] ?? 14),
                    $dynamicAttributes
                ]);
                $inserted++;
            }
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $responsePayload = [
            'status' => 'success',
            'message' => 'Product synchronization completed successfully.',
            'stats' => [
                'total_processed' => count($payload['products']),
                'inserted' => $inserted,
                'updated' => $updated,
                'errors' => $errors
            ]
        ];

        $this->logModel->log(
            $companyId,
            (int)$keyRecord['id'],
            '/api/v1/producer/products/sync',
            'POST',
            200,
            ['count' => count($payload['products'])],
            $responsePayload,
            !empty($errors) ? implode('; ', $errors) : null,
            $durationMs
        );

        // Dispatch Webhook to producer endpoint
        $this->webhookModel->dispatch($companyId, 'products.synced', $responsePayload['stats']);

        $this->json($responsePayload, 200);
    }

    public function getProducts(Request $request): void
    {
        $keyRecord = $this->authenticateApiKey($request);
        if (!$keyRecord) {
            $this->json(['status' => 'error', 'message' => 'Unauthorized: Invalid API Key'], 401);
            return;
        }

        $companyId = (int)$keyRecord['company_id'];
        $sql = "SELECT id, category_id, title, slug, sku, base_price, currency, moq, moq_unit, lead_time_days, dynamic_attributes, status, created_at, updated_at
                FROM products
                WHERE company_id = ?
                ORDER BY id DESC";

        $products = Database::fetchAll($sql, [$companyId]);
        foreach ($products as &$p) {
            $p['dynamic_attributes'] = !empty($p['dynamic_attributes']) ? json_decode((string)$p['dynamic_attributes'], true) : [];
        }

        $this->json([
            'status' => 'success',
            'company_id' => $companyId,
            'count' => count($products),
            'products' => $products
        ]);
    }

    public function embedInquiry(Request $request): void
    {
        // Allow Cross-Origin Requests from producer external website
        if (!headers_sent()) {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, X-API-KEY');
        }

        $rawBody = file_get_contents('php://input');
        $data = json_decode($rawBody, true) ?: $_POST;

        $apiKey = $request->header('X-API-KEY') ?: ($data['api_key'] ?? null);
        $companyId = null;

        if ($apiKey) {
            $keyRecord = $this->apiKeyModel->authenticate((string)$apiKey);
            if ($keyRecord) {
                $companyId = (int)$keyRecord['company_id'];
            }
        }

        if (!$companyId && !empty($data['company_slug'])) {
            $comp = Database::fetchOne("SELECT id FROM companies WHERE slug = ? AND status = 'active'", [$data['company_slug']]);
            if ($comp) {
                $companyId = (int)$comp['id'];
            }
        }

        if (!$companyId) {
            $this->json(['status' => 'error', 'message' => 'Valid producer company_slug or API Key required'], 400);
            return;
        }

        $buyerName = trim((string)($data['buyer_name'] ?? ''));
        $buyerEmail = trim((string)($data['buyer_email'] ?? ''));
        $message = trim((string)($data['message'] ?? ''));

        if (empty($buyerName) || empty($buyerEmail) || empty($message)) {
            $this->json(['status' => 'error', 'message' => 'Buyer name, email, and message are required.'], 422);
            return;
        }

        $inquiryId = $this->inquiryModel->createInquiry([
            'company_id' => $companyId,
            'product_id' => !empty($data['product_id']) ? (int)$data['product_id'] : null,
            'source_domain' => $_SERVER['HTTP_REFERER'] ?? ($data['source_domain'] ?? 'external-website'),
            'buyer_name' => $buyerName,
            'buyer_email' => $buyerEmail,
            'buyer_phone' => $data['buyer_phone'] ?? null,
            'buyer_country' => strtoupper($data['buyer_country'] ?? 'DE'),
            'quantity' => (int)($data['quantity'] ?? 1),
            'target_price' => isset($data['target_price']) ? (float)$data['target_price'] : null,
            'message' => $message
        ]);

        // Trigger Notification for company team
        $team = Database::fetchAll("SELECT user_id FROM company_users WHERE company_id = ?", [$companyId]);
        $notificationModel = new Notification();
        foreach ($team as $member) {
            $notificationModel->send(
                (int)$member['user_id'],
                $companyId,
                'New Website Talep Form Inquiry',
                "Inquiry received from {$buyerName} ({$buyerEmail}) on external website.",
                '/integrations/inquiries'
            );
        }

        // Trigger Webhook Event
        $this->webhookModel->dispatch($companyId, 'inquiry.received', [
            'inquiry_id' => $inquiryId,
            'buyer_name' => $buyerName,
            'buyer_email' => $buyerEmail,
            'quantity' => (int)($data['quantity'] ?? 1),
            'message' => $message
        ]);

        $this->json([
            'status' => 'success',
            'message' => 'Talep inquiry submitted successfully to producer.',
            'inquiry_id' => $inquiryId
        ], 201);
    }
}
