<?php

declare(strict_types=1);

/**
 * THE EXPORT - B2B International Trade Platform
 * Entry Point / Front Controller
 * Pure Native PHP 8.2+ Architecture
 */

// 1. Error Reporting Configuration
error_reporting(E_ALL);
ini_set('display_errors', '1');

// 2. Pure Native PSR-4 Compliant Autoloader (Zero Composer Overhead)
spl_autoload_register(function (string $class) {
    $prefixes = [
        'Core\\' => __DIR__ . '/../core/',
        'App\\'  => __DIR__ . '/../app/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            continue;
        }

        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Require global helper functions
require_once __DIR__ . '/../core/helpers.php';

use App\Controllers\AnalyticsController;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\AutomationController;
use App\Controllers\BatchCatalogController;
use App\Controllers\CatalogController;
use App\Controllers\CompanyController;
use App\Controllers\CrmController;
use App\Controllers\DashboardController;
use App\Controllers\ExhibitionController;
use App\Controllers\FinanceController;
use App\Controllers\HomeController;
use App\Controllers\IntegrationController;
use App\Controllers\LocalizationController;
use App\Controllers\LogisticsController;
use App\Controllers\MarketplaceController;
use App\Controllers\MessageController;
use App\Controllers\MobileApiController;
use App\Controllers\NotificationController;
use App\Controllers\OrderController;
use App\Controllers\PrivacyController;
use App\Controllers\ProducerApiController;
use App\Controllers\ProfileController;
use App\Controllers\QuotationController;
use App\Controllers\RepresentativeController;
use App\Controllers\RfqController;
use App\Controllers\SampleController;
use App\Controllers\ShadowAdminController;
use App\Controllers\ShowroomController;
use App\Controllers\SubscriptionController;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\CsrfMiddleware;
use App\Middlewares\ModuleGuardMiddleware;
use App\Middlewares\RateLimitMiddleware;
use App\Middlewares\SecurityHeadersMiddleware;
use App\Middlewares\ShadowAuthMiddleware;
use App\Middlewares\TenantMiddleware;
use Core\I18n;
use Core\Request;
use Core\Router;
use Core\Session;

// 3. Initialize Core Subsystems
Session::start();
I18n::init();

// 4. Instantiate Router & Define Routes
$router = new Router();
$router->use(SecurityHeadersMiddleware::class);
$router->use(ModuleGuardMiddleware::class);

// Isolated Shadow Admin Routes (Zero DB Footprint, File-Backed Governance)
$router->get('/shadow-admin/login', [ShadowAdminController::class, 'showLogin']);
$router->post('/shadow-admin/login', [ShadowAdminController::class, 'login'], [CsrfMiddleware::class]);
$router->get('/shadow-admin', [ShadowAdminController::class, 'dashboard'], [ShadowAuthMiddleware::class]);
$router->post('/shadow-admin/footer', [ShadowAdminController::class, 'updateFooter'], [ShadowAuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/shadow-admin/modules/toggle', [ShadowAdminController::class, 'toggleModule'], [ShadowAuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/shadow-admin/modules/bulk', [ShadowAdminController::class, 'bulkModules'], [ShadowAuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/shadow-admin/security', [ShadowAdminController::class, 'updateCredentials'], [ShadowAuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/shadow-admin/logout', [ShadowAdminController::class, 'logout'], [ShadowAuthMiddleware::class, CsrfMiddleware::class]);

// Public Routes
$router->get('/', [HomeController::class, 'index']);
$router->get('/locale', [HomeController::class, 'setLocale']);

// Authentication Routes
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register'], [CsrfMiddleware::class]);
$router->get('/logout', [AuthController::class, 'logout']);

// Password Recovery & Email Verification (Phase 1)
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'sendPasswordReset'], [CsrfMiddleware::class]);
$router->get('/reset-password/{token}', [AuthController::class, 'showResetPassword']);
$router->post('/reset-password', [AuthController::class, 'updatePassword'], [CsrfMiddleware::class]);
$router->get('/verify-email/{token}', [AuthController::class, 'verifyEmail']);

// Invitation Acceptance Flow
$router->get('/accept-invite/{token}', [CompanyController::class, 'acceptInvite']);
$router->post('/accept-invite', [CompanyController::class, 'processAcceptInvite'], [CsrfMiddleware::class]);

// User Profile Routes (Phase 1)
$router->get('/profile', [ProfileController::class, 'index'], [AuthMiddleware::class]);
$router->post('/profile/update', [ProfileController::class, 'update'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/profile/delete-avatar', [ProfileController::class, 'deleteAvatar'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/profile/change-password', [ProfileController::class, 'changePassword'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/profile/verify-email', [ProfileController::class, 'requestEmailVerification'], [AuthMiddleware::class]);

// Tenant Protected Routes (Multi-tenant RBAC)
$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/dashboard/switch-company', [DashboardController::class, 'switchCompany'], [AuthMiddleware::class, CsrfMiddleware::class]);

// Company Management Routes (Phase 1)
$router->get('/companies/create', [CompanyController::class, 'create'], [AuthMiddleware::class]);
$router->post('/companies/store', [CompanyController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/companies/settings', [CompanyController::class, 'settings'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/companies/settings', [CompanyController::class, 'updateSettings'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/companies/members', [CompanyController::class, 'members'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/companies/members/invite', [CompanyController::class, 'invite'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/companies/members/cancel-invite', [CompanyController::class, 'cancelInvite'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/companies/members/update-role', [CompanyController::class, 'updateMemberRole'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/companies/members/remove', [CompanyController::class, 'removeMember'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/companies/verification', [CompanyController::class, 'verification'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/companies/verification', [CompanyController::class, 'submitVerification'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/companies/claim/{slug}', [CompanyController::class, 'claim'], [AuthMiddleware::class]);
$router->post('/companies/claim', [CompanyController::class, 'submitClaim'], [AuthMiddleware::class, CsrfMiddleware::class]);

// PHASE 2: B2B Marketplace, Product Catalog & Company Showroom Routes
$router->get('/marketplace', [MarketplaceController::class, 'index']);
$router->get('/product/{slug}', [MarketplaceController::class, 'product']);
$router->get('/compare', [MarketplaceController::class, 'compare']);
$router->post('/marketplace/favorite', [MarketplaceController::class, 'toggleFavorite'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/favorites', [MarketplaceController::class, 'favorites'], [AuthMiddleware::class]);
$router->get('/showroom/{slug}', [ShowroomController::class, 'show']);

// PHASE 2: Tenant Catalog & Facility Management Routes
$router->get('/catalog', [CatalogController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/catalog/create', [CatalogController::class, 'create'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/catalog/store', [CatalogController::class, 'store'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/catalog/edit/{id}', [CatalogController::class, 'edit'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/catalog/update/{id}', [CatalogController::class, 'update'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/catalog/delete/{id}', [CatalogController::class, 'delete'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/catalog/delete-image/{id}', [CatalogController::class, 'deleteImage'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/catalog/set-primary-image/{id}', [CatalogController::class, 'setPrimaryImage'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/catalog/facilities', [CatalogController::class, 'facilities'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/catalog/facilities/store', [CatalogController::class, 'storeFacility'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/catalog/certificates', [CatalogController::class, 'certificates'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/catalog/certificates/store', [CatalogController::class, 'storeCertificate'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// PHASE 7: Batch CSV Import, Bulk Operations, Country Collections & Digital PDF Catalogs
$router->get('/catalog/batch-import', [BatchCatalogController::class, 'importForm'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/catalog/batch-import/template', [BatchCatalogController::class, 'downloadTemplate'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/catalog/batch-import/preview', [BatchCatalogController::class, 'previewImport'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/catalog/batch-import/process', [BatchCatalogController::class, 'processImport'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/catalog/bulk-action', [BatchCatalogController::class, 'bulkAction'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/catalog/collections', [BatchCatalogController::class, 'collections'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/catalog/collections/create', [BatchCatalogController::class, 'createCollection'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/catalog/collections/store', [BatchCatalogController::class, 'storeCollection'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/catalog/collections/{id}', [BatchCatalogController::class, 'showCollection'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/catalog/collections/delete/{id}', [BatchCatalogController::class, 'deleteCollection'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/collections/{token}', [BatchCatalogController::class, 'publicCollection']);
$router->get('/catalog/pdf-export', [BatchCatalogController::class, 'exportPdf'], [AuthMiddleware::class, TenantMiddleware::class]);

// PHASE 3: RFQs (Alım Talepleri) Routes
$router->get('/rfq', [RfqController::class, 'pool']);
$router->get('/rfqs', [RfqController::class, 'pool']);
$router->get('/rfq/create', [RfqController::class, 'create'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/rfqs/create', [RfqController::class, 'create'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/rfq/store', [RfqController::class, 'store'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/rfq/{slug}', [RfqController::class, 'show']);
$router->get('/rfqs/{slug}', [RfqController::class, 'show']);
$router->get('/my-rfqs', [RfqController::class, 'myRfqs'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/rfq/compare/{id}', [RfqController::class, 'compareQuotes'], [AuthMiddleware::class, TenantMiddleware::class]);

// PHASE 3: Quotations Management Routes
$router->post('/quotations/store', [QuotationController::class, 'store'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/quotations/revise/{id}', [QuotationController::class, 'revise'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/quotations/accept/{id}', [QuotationController::class, 'accept'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/quotations/reject/{id}', [QuotationController::class, 'reject'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/my-quotes', [QuotationController::class, 'myQuotes'], [AuthMiddleware::class, TenantMiddleware::class]);

// PHASE 3: Notifications Routes
$router->get('/notifications', [NotificationController::class, 'index'], [AuthMiddleware::class]);
$router->post('/notifications/read/{id}', [NotificationController::class, 'markRead'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/notifications/read-all', [NotificationController::class, 'markAllRead'], [AuthMiddleware::class, CsrfMiddleware::class]);

// PHASE 4: Direct Messaging & Conversations Routes
$router->get('/messages', [MessageController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/messages/{id}', [MessageController::class, 'show'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/messages/{id}/send', [MessageController::class, 'send'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/messages/start', [MessageController::class, 'start'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// PHASE 4: Private Tenant CRM Pipeline, Customers & Tasks Routes
$router->get('/crm/pipeline', [CrmController::class, 'pipeline'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/crm/deals/store', [CrmController::class, 'storeDeal'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/crm/deals/{id}/stage', [CrmController::class, 'updateDealStage'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/crm/customers', [CrmController::class, 'customers'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/crm/customers/create', [CrmController::class, 'createCustomer'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/crm/customers/store', [CrmController::class, 'storeCustomer'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/crm/customers/{id}', [CrmController::class, 'showCustomer'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/crm/customers/{id}/activities', [CrmController::class, 'storeActivity'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/crm/tasks', [CrmController::class, 'tasks'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/crm/tasks/store', [CrmController::class, 'storeTask'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/crm/tasks/{id}/toggle', [CrmController::class, 'toggleTask'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// PHASE 5: Commercial Representatives, Exclusive Distributors & Partners Routes
$router->get('/network/partners', [RepresentativeController::class, 'directory']);
$router->get('/network/agreements', [RepresentativeController::class, 'agreements'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/network/agreements/create', [RepresentativeController::class, 'createAgreement'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/network/agreements/store', [RepresentativeController::class, 'storeAgreement'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/network/agreements/{id}/respond', [RepresentativeController::class, 'respondAgreement'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/network/commissions', [RepresentativeController::class, 'commissions'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/network/commissions/store', [RepresentativeController::class, 'storePayout'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/network/commissions/{id}/status', [RepresentativeController::class, 'updatePayoutStatus'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// PHASE 6: Producer Website & API Integrations, Webhooks & Embedded Forms
$router->get('/integrations', [IntegrationController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/integrations/keys/store', [IntegrationController::class, 'storeApiKey'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/integrations/keys/{id}/revoke', [IntegrationController::class, 'revokeApiKey'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/integrations/webhooks/store', [IntegrationController::class, 'storeWebhook'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/integrations/webhooks/{id}/test', [IntegrationController::class, 'testWebhook'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/integrations/inquiries', [IntegrationController::class, 'inquiries'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/integrations/inquiries/{id}/status', [IntegrationController::class, 'updateInquiryStatus'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// REST API Endpoints (For ERP Sync, External Website Embed & Mobile)
$router->post('/api/v1/producer/products/sync', [ProducerApiController::class, 'syncProducts']);
$router->get('/api/v1/producer/products', [ProducerApiController::class, 'getProducts']);
$router->post('/api/v1/embed/inquiry', [ProducerApiController::class, 'embedInquiry']);

// PHASE 8: Sample Requests & Material Evaluations Routes
$router->get('/samples', [SampleController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/samples/request/{productId}', [SampleController::class, 'requestForm'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/samples/request/{productId}', [SampleController::class, 'storeRequest'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/samples/{id}', [SampleController::class, 'show'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/samples/{id}/status', [SampleController::class, 'updateStatus'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/samples/{id}/evaluate', [SampleController::class, 'evaluate'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// PHASE 8: Commercial Export Orders & Proforma Invoices Routes
$router->get('/orders', [OrderController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/orders/create', [OrderController::class, 'create'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/orders/store', [OrderController::class, 'store'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/orders/{id}', [OrderController::class, 'show'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/orders/{id}/status', [OrderController::class, 'updateStatus'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/orders/{id}/proforma', [OrderController::class, 'proforma'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/orders/{id}/milestones/{milestoneId}', [OrderController::class, 'updateMilestone'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// PHASE 8: Freight Logistics, Quality Inspections & Container Tracking Routes
$router->get('/logistics', [LogisticsController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/logistics/shipments/store/{orderId}', [LogisticsController::class, 'storeShipment'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/logistics/shipments/{id}/status', [LogisticsController::class, 'updateShipmentStatus'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/logistics/inspections/store/{orderId}', [LogisticsController::class, 'storeInspection'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/track', [LogisticsController::class, 'track']);

// PHASE 9: Escrow Vault, Trade Finance, Factoring & Multi-Currency Wallet Routes
$router->get('/finance', [FinanceController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/finance/wallet/deposit', [FinanceController::class, 'depositWallet'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/finance/escrow/{orderId}', [FinanceController::class, 'escrowShow'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/finance/escrow/{orderId}/fund', [FinanceController::class, 'fundEscrow'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/finance/escrow/{orderId}/release/{milestoneId}', [FinanceController::class, 'releaseEscrow'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/finance/trade-finance', [FinanceController::class, 'tradeFinance'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/finance/trade-finance/apply', [FinanceController::class, 'applyFinance'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/finance/disputes', [FinanceController::class, 'disputes'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/finance/disputes/create/{orderId}', [FinanceController::class, 'createDispute'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/finance/disputes/store/{orderId}', [FinanceController::class, 'storeDispute'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/finance/disputes/{id}/settle', [FinanceController::class, 'settleDispute'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// PHASE 10: Autonomous B2B Workflows, Automated Lead Routing & Match Radar
$router->get('/automation', [AutomationController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/automation/rules/create', [AutomationController::class, 'createRule'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/automation/rules/store', [AutomationController::class, 'storeRule'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/automation/rules/{id}/toggle', [AutomationController::class, 'toggleRule'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/automation/rules/{id}/delete', [AutomationController::class, 'deleteRule'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/automation/triggers/store', [AutomationController::class, 'storeTrigger'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/automation/triggers/{id}/toggle', [AutomationController::class, 'toggleTrigger'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/automation/triggers/{id}/delete', [AutomationController::class, 'deleteTrigger'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/automation/scan-matches', [AutomationController::class, 'scanMatches'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/automation/run-cycle', [AutomationController::class, 'runCycle'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// PHASE 11: Multi-Currency Live Converter, Multilingual Expansion (TR, EN, DE, FR, ES, AR), Global SEO & Virtual Trade Pavilions
$router->get('/lang/{lang}', [LocalizationController::class, 'setLanguage']);
$router->get('/currency/{curr}', [LocalizationController::class, 'setCurrency']);
$router->get('/sitemap.xml', [LocalizationController::class, 'sitemap']);

$router->get('/expo', [ExhibitionController::class, 'index']);
$router->get('/expo/{slug}', [ExhibitionController::class, 'show']);
$router->get('/expo/{slug}/hall/{hallCode}', [ExhibitionController::class, 'hall']);
$router->get('/expo/{slug}/booth/{boothNumber}', [ExhibitionController::class, 'booth']);

// PHASE 12: Manufacturer B2B Subscriptions, Billing, Invoices & Sponsored Promotions
$router->get('/subscription', [SubscriptionController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/subscription/plans', [SubscriptionController::class, 'plans'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/subscription/change', [SubscriptionController::class, 'changePlan'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/subscription/invoices', [SubscriptionController::class, 'invoices'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/subscription/invoices/{number}', [SubscriptionController::class, 'showInvoice'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/subscription/invoices/{number}/pay', [SubscriptionController::class, 'payInvoice'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/subscription/promotions', [SubscriptionController::class, 'promotions'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/subscription/promotions/store', [SubscriptionController::class, 'storePromotion'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->post('/subscription/promotions/{id}/toggle', [SubscriptionController::class, 'togglePromotion'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// PHASE 13: B2B Market Intelligence, Export Traffic Analytics & Native SVG Reports
$router->get('/analytics', [AnalyticsController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->get('/analytics/export-csv', [AnalyticsController::class, 'exportCsv'], [AuthMiddleware::class, TenantMiddleware::class]);

// PHASE 14: Mobile Optimization, PWA & Flutter Mobile REST Sync API Engine
$router->post('/api/v1/mobile/login', [MobileApiController::class, 'login']);
$router->get('/api/v1/mobile/bootstrap', [MobileApiController::class, 'bootstrap']);
$router->get('/api/v1/mobile/leads', [MobileApiController::class, 'leads']);
$router->get('/api/v1/mobile/rfqs', [MobileApiController::class, 'rfqs']);
$router->post('/api/v1/mobile/rfqs/{id}/quote', [MobileApiController::class, 'quoteRfq']);
$router->get('/api/v1/mobile/orders', [MobileApiController::class, 'orders']);
$router->get('/api/v1/mobile/analytics', [MobileApiController::class, 'analytics']);
$router->post('/api/v1/mobile/device', [MobileApiController::class, 'registerDevice']);
$router->post('/api/v1/mobile/logout', [MobileApiController::class, 'logout']);

// PHASE 15: Enterprise Security, GDPR Data Privacy & KVKK Portability
$router->get('/privacy/export-data', [PrivacyController::class, 'exportData'], [AuthMiddleware::class]);
$router->post('/privacy/delete-account', [PrivacyController::class, 'deleteAccount'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/privacy/cookie-consent', [PrivacyController::class, 'cookieConsent']);

// API Endpoints (General Health & Webhooks)
$router->get('/api/v1/health', [ApiController::class, 'health']);
$router->get('/api/v1/tenant', [ApiController::class, 'tenant']);

// 5. Dispatch Request
$request = new Request();
$router->dispatch($request);
