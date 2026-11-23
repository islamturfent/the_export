<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\I18n;
use Core\Request;
use Core\Response;

class HomeController extends Controller
{
    public function index(Request $request): void
    {
        // Sample featured companies for marketplace showcase
        $featuredCompanies = Database::fetchAll(
            "SELECT id, name, slug, company_type, country_code, city, verification_status, verification_badge
             FROM companies
             WHERE status = 'active'
             LIMIT 6"
        );

        $counts = [
            'companies' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM companies")['c'] ?? 0),
            'users' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM users")['c'] ?? 0),
            'verified' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM companies WHERE verification_status = 'verified'")['c'] ?? 0),
        ];

        $this->render('home/index', [
            'title' => __('app_name') . ' - ' . __('tagline'),
            'featuredCompanies' => $featuredCompanies,
            'counts' => $counts,
            'user' => Auth::user(),
            'company' => Auth::company(),
        ], 'layouts/main');
    }

    public function setLocale(Request $request): void
    {
        $lang = $request->input('lang', 'en');
        I18n::setLocale($lang);

        $referer = $_SERVER['HTTP_REFERER'] ?? url('/');
        Response::redirect($referer);
    }
}
