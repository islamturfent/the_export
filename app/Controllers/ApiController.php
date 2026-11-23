<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;

class ApiController extends Controller
{
    public function health(Request $request): void
    {
        $dbStatus = 'connected';
        try {
            Database::getConnection();
        } catch (\Throwable $e) {
            $dbStatus = 'error: ' . $e->getMessage();
        }

        $this->json([
            'status' => 'healthy',
            'platform' => 'The Export',
            'version' => '1.0.0-phase0',
            'environment' => 'local_xampp',
            'php_version' => PHP_VERSION,
            'database' => $dbStatus,
            'timestamp' => date('c'),
        ]);
    }

    public function tenant(Request $request): void
    {
        if (!Auth::check()) {
            $this->json(['error' => 'Unauthorized'], 401);
        }

        $this->json([
            'user' => Auth::user(),
            'company' => Auth::company(),
            'role' => Auth::role(),
            'companies' => Auth::userCompanies(),
        ]);
    }
}
