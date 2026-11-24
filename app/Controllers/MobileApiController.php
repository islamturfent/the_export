<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Database;
use Core\Auth;
use App\Models\MobileToken;
use App\Models\Analytics;
use App\Models\Subscription;

class MobileApiController extends Controller
{
    private MobileToken $tokenModel;
    private Analytics $analyticsModel;

    public function __construct()
    {
        $this->tokenModel = new MobileToken();
        $this->analyticsModel = new Analytics();
    }

    /**
     * Authenticate request via Bearer Token or active Session
     */
    private function authenticateMobile(Request $request): ?array
    {
        $authHeader = $request->header('Authorization');
        if (empty($authHeader) && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        }
        if (empty($authHeader)) {
            $authHeader = (string)$request->input('token', '');
        }

        if (!empty($authHeader)) {
            $record = $this->tokenModel->authenticate($authHeader);
            if ($record) {
                return $record;
            }
        }

        // Fallback to active session for testing/web client
        if (Auth::check() && Auth::companyId() > 0) {
            $user = Auth::user();
            $company = Auth::company();
            return [
                'user_id' => (int)$user['id'],
                'company_id' => (int)$company['id'],
                'first_name' => $user['first_name'] ?? '',
                'last_name' => $user['last_name'] ?? '',
                'email' => $user['email'] ?? '',
                'company_name' => $company['name'] ?? '',
                'company_slug' => $company['slug'] ?? '',
                'country_code' => $company['country_code'] ?? 'TR',
                'company_type' => $company['company_type'] ?? 'manufacturer',
                'company_status' => $company['status'] ?? 'active'
            ];
        }

        return null;
    }

    /**
     * POST /api/v1/mobile/login
     * Mobile login: verifies credentials and issues bearer token
     */
    public function login(Request $request): void
    {
        $email = trim((string)$request->input('email', ''));
        $password = (string)$request->input('password', '');
        $deviceUuid = (string)$request->input('device_uuid', '');
        $platform = (string)$request->input('platform', 'android');
        $pushToken = $request->input('push_token') ? (string)$request->input('push_token') : null;
        $deviceModel = $request->input('device_model') ? (string)$request->input('device_model') : null;

        if (empty($email) || empty($password)) {
            $this->json([
                'success' => false,
                'error' => 'Email and password are required'
            ], 400);
            return;
        }

        $user = Database::fetchOne("SELECT * FROM users WHERE email = ?", [$email]);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->json([
                'success' => false,
                'error' => 'Invalid email or password'
            ], 401);
            return;
        }

        // Get primary company
        $userCompany = Database::fetchOne("
            SELECT c.*, cu.role 
            FROM company_users cu 
            INNER JOIN companies c ON c.id = cu.company_id 
            WHERE cu.user_id = ? 
            ORDER BY cu.is_primary DESC, c.id ASC LIMIT 1
        ", [(int)$user['id']]);

        $companyId = $userCompany ? (int)$userCompany['id'] : 0;
        if ($companyId === 0) {
            $this->json([
                'success' => false,
                'error' => 'No active company workspace found for this account'
            ], 403);
            return;
        }

        // Generate mobile bearer token
        $token = $this->tokenModel->generateToken((int)$user['id'], $companyId, $deviceUuid, 'Flutter Mobile App');

        // Register push device if UUID provided
        if (!empty($deviceUuid)) {
            $this->tokenModel->registerDevice(
                (int)$user['id'],
                $companyId,
                $deviceUuid,
                $platform,
                $pushToken,
                $deviceModel,
                '1.0.0'
            );
        }

        $this->json([
            'success' => true,
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => (int)$user['id'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'email' => $user['email']
            ],
            'company' => [
                'id' => $companyId,
                'name' => $userCompany['name'],
                'slug' => $userCompany['slug'],
                'country_code' => $userCompany['country_code'],
                'role' => $userCompany['role']
            ]
        ]);
    }

    /**
     * GET /api/v1/mobile/bootstrap
     * App launch initialization payload
     */
    public function bootstrap(Request $request): void
    {
        $session = $this->authenticateMobile($request);
        if (!$session) {
            $this->json(['success' => false, 'error' => 'Unauthorized access'], 401);
            return;
        }

        $companyId = (int)$session['company_id'];
        $userId = (int)$session['user_id'];

        // 1. Unread notifications count
        $notifRow = Database::fetchOne("
            SELECT COUNT(*) as unread_count 
            FROM notifications 
            WHERE user_id = ? AND is_read = 0
        ", [$userId]);
        $unreadNotifications = (int)($notifRow['unread_count'] ?? 0);

        // 2. Unread messages count
        $msgRow = Database::fetchOne("
            SELECT COUNT(*) as unread_count 
            FROM messages m
            INNER JOIN conversations c ON c.id = m.conversation_id
            WHERE m.is_read = 0 AND m.sender_company_id != ? AND (c.company_a_id = ? OR c.company_b_id = ?)
        ", [$companyId, $companyId, $companyId]);
        $unreadMessages = (int)($msgRow['unread_count'] ?? 0);

        // 3. Quick counts
        $openRfqs = (int)(Database::fetchOne("SELECT COUNT(*) as cnt FROM rfqs WHERE status = 'published'")['cnt'] ?? 0);
        $activeOrders = (int)(Database::fetchOne("SELECT COUNT(*) as cnt FROM orders WHERE (buyer_company_id = ? OR supplier_company_id = ?) AND status NOT IN ('completed', 'cancelled')", [$companyId, $companyId])['cnt'] ?? 0);
        $activeLeads = (int)(Database::fetchOne("SELECT COUNT(*) as cnt FROM external_inquiries WHERE company_id = ? AND status = 'new'", [$companyId])['cnt'] ?? 0);

        // 4. Subscription tier
        $subModel = new Subscription();
        $sub = $subModel->getCompanySubscription($companyId);

        $this->json([
            'success' => true,
            'user' => [
                'id' => $userId,
                'first_name' => $session['first_name'],
                'last_name' => $session['last_name'],
                'email' => $session['email']
            ],
            'company' => [
                'id' => $companyId,
                'name' => $session['company_name'],
                'slug' => $session['company_slug'],
                'country_code' => $session['country_code'],
                'tier' => $sub['plan_name'] ?? 'Free Supplier',
                'plan_key' => $sub['plan_key'] ?? 'freemium'
            ],
            'counters' => [
                'unread_notifications' => $unreadNotifications,
                'unread_messages' => $unreadMessages,
                'open_rfqs' => $openRfqs,
                'active_orders' => $activeOrders,
                'new_leads' => $activeLeads
            ],
            'system' => [
                'platform' => 'THE EXPORT B2B',
                'api_version' => '1.0.0',
                'supported_currencies' => ['USD', 'EUR', 'GBP', 'TRY'],
                'supported_languages' => ['en', 'tr', 'de', 'fr', 'es', 'ar']
            ]
        ]);
    }

    /**
     * GET /api/v1/mobile/leads
     * Inbound buyer leads & external web inquiries
     */
    public function leads(Request $request): void
    {
        $session = $this->authenticateMobile($request);
        if (!$session) {
            $this->json(['success' => false, 'error' => 'Unauthorized access'], 401);
            return;
        }

        $companyId = (int)$session['company_id'];
        $limit = max(5, min(50, (int)$request->query('limit', 20)));

        $leads = Database::fetchAll("
            SELECT id, company_id, product_id, buyer_name, buyer_email, buyer_phone, buyer_country,
                   source_domain, quantity, target_price, message, status, created_at
            FROM external_inquiries
            WHERE company_id = ?
            ORDER BY id DESC
            LIMIT ?
        ", [$companyId, $limit]);

        $this->json([
            'success' => true,
            'company_id' => $companyId,
            'count' => count($leads),
            'leads' => $leads
        ]);
    }

    /**
     * GET /api/v1/mobile/rfqs
     * Open RFQ Feed for mobile view
     */
    public function rfqs(Request $request): void
    {
        $session = $this->authenticateMobile($request);
        if (!$session) {
            $this->json(['success' => false, 'error' => 'Unauthorized access'], 401);
            return;
        }

        $limit = max(5, min(50, (int)$request->query('limit', 20)));
        $category = $request->query('category');

        $sql = "
            SELECT r.id, r.slug, r.title, r.target_unit_price, r.currency, r.quantity, r.quantity_unit,
                   r.incoterm, r.destination_country, r.delivery_deadline, r.status, r.created_at,
                   c.name as buyer_company_name, c.country_code as buyer_country
            FROM rfqs r
            LEFT JOIN companies c ON c.id = r.company_id
            WHERE r.status = 'published'
        ";
        $params = [];

        if (!empty($category)) {
            $sql .= " AND r.category_id = ?";
            $params[] = (int)$category;
        }

        $sql .= " ORDER BY r.id DESC LIMIT ?";
        $params[] = $limit;

        $rfqs = Database::fetchAll($sql, $params);

        $this->json([
            'success' => true,
            'count' => count($rfqs),
            'rfqs' => $rfqs
        ]);
    }

    /**
     * POST /api/v1/mobile/rfqs/{id}/quote
     * Quick quote submission from mobile app
     */
    public function quoteRfq(Request $request, string|int $rfqId): void
    {
        $session = $this->authenticateMobile($request);
        if (!$session) {
            $this->json(['success' => false, 'error' => 'Unauthorized access'], 401);
            return;
        }

        $companyId = (int)$session['company_id'];
        $rfq = Database::fetchOne("SELECT * FROM rfqs WHERE id = ?", [(int)$rfqId]);
        if (!$rfq) {
            $this->json(['success' => false, 'error' => 'RFQ inquiry not found'], 404);
            return;
        }

        $unitPrice = (float)$request->input('unit_price', 0);
        $leadTimeDays = (int)$request->input('lead_time_days', 14);
        $notes = trim((string)$request->input('notes', 'Submitted via Flutter Mobile App'));

        if ($unitPrice <= 0) {
            $this->json(['success' => false, 'error' => 'A valid unit price is required'], 400);
            return;
        }

        $quantity = (float)$rfq['quantity'];
        $totalPrice = $unitPrice * $quantity;
        $currency = $rfq['currency'] ?? 'USD';

        $quoteId = Database::insert('quotations', [
            'rfq_id' => (int)$rfqId,
            'supplier_company_id' => $companyId,
            'supplier_user_id' => (int)$session['user_id'],
            'unit_price' => $unitPrice,
            'total_price' => $totalPrice,
            'currency' => $currency,
            'lead_time_days' => $leadTimeDays,
            'validity_date' => date('Y-m-d', strtotime('+30 days')),
            'status' => 'submitted',
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        // Track quotation event in analytics
        $this->analyticsModel->recordEvent($companyId, Analytics::EVENT_RFQ_QUOTED, $quoteId, $rfq['destination_country'] ?? 'DE');

        $this->json([
            'success' => true,
            'message' => 'Quotation successfully submitted',
            'quotation_id' => $quoteId,
            'total_price' => $totalPrice,
            'currency' => $currency
        ]);
    }

    /**
     * GET /api/v1/mobile/orders
     * Commercial orders list
     */
    public function orders(Request $request): void
    {
        $session = $this->authenticateMobile($request);
        if (!$session) {
            $this->json(['success' => false, 'error' => 'Unauthorized access'], 401);
            return;
        }

        $companyId = (int)$session['company_id'];
        $limit = max(5, min(50, (int)$request->query('limit', 20)));

        $orders = Database::fetchAll("
            SELECT o.id, o.order_number, o.total_amount, o.currency, o.status,
                   o.created_at, b.name as buyer_name, s.name as supplier_name,
                   sh.tracking_number, sh.carrier_name, sh.status as shipment_status
            FROM orders o
            LEFT JOIN companies b ON b.id = o.buyer_company_id
            LEFT JOIN companies s ON s.id = o.supplier_company_id
            LEFT JOIN shipments sh ON sh.order_id = o.id
            WHERE o.buyer_company_id = ? OR o.supplier_company_id = ?
            ORDER BY o.id DESC
            LIMIT ?
        ", [$companyId, $companyId, $limit]);

        $this->json([
            'success' => true,
            'company_id' => $companyId,
            'count' => count($orders),
            'orders' => $orders
        ]);
    }

    /**
     * GET /api/v1/mobile/analytics
     * Lightweight trade metrics summary for mobile dashboard
     */
    public function analytics(Request $request): void
    {
        $session = $this->authenticateMobile($request);
        if (!$session) {
            $this->json(['success' => false, 'error' => 'Unauthorized access'], 401);
            return;
        }

        $companyId = (int)$session['company_id'];
        $days = max(7, min(90, (int)$request->query('days', 30)));

        $summary = $this->analyticsModel->getMetricsSummary($companyId, $days);
        $topCountries = $this->analyticsModel->getTopBuyerCountries($companyId, 3);

        $this->json([
            'success' => true,
            'company_id' => $companyId,
            'period_days' => $days,
            'summary' => $summary,
            'top_buyer_countries' => $topCountries
        ]);
    }

    /**
     * POST /api/v1/mobile/device
     * Register or update mobile FCM push device token
     */
    public function registerDevice(Request $request): void
    {
        $session = $this->authenticateMobile($request);
        if (!$session) {
            $this->json(['success' => false, 'error' => 'Unauthorized access'], 401);
            return;
        }

        $deviceUuid = trim((string)$request->input('device_uuid', ''));
        if (empty($deviceUuid)) {
            $this->json(['success' => false, 'error' => 'device_uuid is required'], 400);
            return;
        }

        $platform = (string)$request->input('platform', 'android');
        $pushToken = $request->input('push_token') ? (string)$request->input('push_token') : null;
        $deviceModel = $request->input('device_model') ? (string)$request->input('device_model') : null;
        $appVersion = (string)$request->input('app_version', '1.0.0');

        $id = $this->tokenModel->registerDevice(
            (int)$session['user_id'],
            (int)$session['company_id'],
            $deviceUuid,
            $platform,
            $pushToken,
            $deviceModel,
            $appVersion
        );

        $this->json([
            'success' => true,
            'device_id' => $id,
            'message' => 'Mobile device successfully registered for push notifications'
        ]);
    }

    /**
     * POST /api/v1/mobile/logout
     * Revoke current mobile bearer session
     */
    public function logout(Request $request): void
    {
        $authHeader = $request->header('Authorization') ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (empty($authHeader)) {
            $authHeader = (string)$request->input('token', '');
        }

        if (!empty($authHeader)) {
            $this->tokenModel->revokeToken($authHeader);
        }

        $this->json([
            'success' => true,
            'message' => 'Mobile session revoked successfully'
        ]);
    }
}
