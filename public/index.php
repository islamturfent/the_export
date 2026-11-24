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

use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\CatalogController;
use App\Controllers\CompanyController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\MarketplaceController;
use App\Controllers\ProfileController;
use App\Controllers\ShowroomController;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\CsrfMiddleware;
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
$router->get('/catalog/facilities', [CatalogController::class, 'facilities'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/catalog/facilities/store', [CatalogController::class, 'storeFacility'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);
$router->get('/catalog/certificates', [CatalogController::class, 'certificates'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/catalog/certificates/store', [CatalogController::class, 'storeCertificate'], [AuthMiddleware::class, TenantMiddleware::class, CsrfMiddleware::class]);

// API Endpoints (For Flutter Mobile & Webhooks/Integrations)
$router->get('/api/v1/health', [ApiController::class, 'health']);
$router->get('/api/v1/tenant', [ApiController::class, 'tenant']);

// 5. Dispatch Request
$request = new Request();
$router->dispatch($request);
