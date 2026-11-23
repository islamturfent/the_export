<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Session;

class DashboardController extends Controller
{
    private Company $companyModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->companyModel = new Company();
        $this->auditLog = new AuditLog();
    }

    public function index(Request $request): void
    {
        $user = Auth::user();
        $company = Auth::company();
        $userCompanies = Auth::userCompanies();
        $membership = Auth::membership();

        $members = $company ? $this->companyModel->getMembers((int)$company['id']) : [];
        $recentLogs = $company ? $this->auditLog->getRecentForCompany((int)$company['id'], 6) : [];

        $this->render('dashboard/index', [
            'title' => __('dashboard') . ' | ' . ($company['name'] ?? 'The Export'),
            'user' => $user,
            'company' => $company,
            'userCompanies' => $userCompanies,
            'membership' => $membership,
            'members' => $members,
            'recentLogs' => $recentLogs,
        ], 'layouts/app');
    }

    public function switchCompany(Request $request): void
    {
        $companyId = (int)$request->input('company_id');

        if (!$companyId) {
            Session::flash('error', 'Invalid company selected.');
            $this->redirect('/dashboard');
        }

        if (Auth::switchCompany($companyId)) {
            $currentCompany = Auth::company();
            $this->auditLog->record(
                'tenant.switched',
                $companyId,
                Auth::id(),
                'companies',
                $companyId,
                ['company_name' => $currentCompany['name'] ?? '']
            );
            Session::flash('success', __('switch_success', ['company' => $currentCompany['name'] ?? '']));
        } else {
            Session::flash('error', __('switch_unauthorized'));
        }

        $this->redirect('/dashboard');
    }
}
