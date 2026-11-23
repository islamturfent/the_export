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
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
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

// Tenant Protected Routes (Multi-tenant RBAC)
$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class, TenantMiddleware::class]);
$router->post('/dashboard/switch-company', [DashboardController::class, 'switchCompany'], [AuthMiddleware::class, CsrfMiddleware::class]);

// API Endpoints (For Flutter Mobile & Webhooks/Integrations)
$router->get('/api/v1/health', [ApiController::class, 'health']);
$router->get('/api/v1/tenant', [ApiController::class, 'tenant']);

// 5. Dispatch Request
$request = new Request();
$router->dispatch($request);
