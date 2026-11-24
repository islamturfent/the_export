<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\CrmActivity;
use App\Models\CrmCustomer;
use App\Models\CrmDeal;
use App\Models\CrmTask;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class CrmController extends Controller
{
    private CrmCustomer $customerModel;
    private CrmDeal $dealModel;
    private CrmTask $taskModel;
    private CrmActivity $activityModel;

    public function __construct()
    {
        $this->customerModel = new CrmCustomer();
        $this->dealModel = new CrmDeal();
        $this->taskModel = new CrmTask();
        $this->activityModel = new CrmActivity();
    }

    public function pipeline(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $pipeline = $this->dealModel->getPipelineByStages((int)$company['id']);

        $totalPipelineValue = 0.0;
        $totalDeals = 0;
        foreach ($pipeline as $stg) {
            $totalPipelineValue += $stg['total_value'];
            $totalDeals += $stg['count'];
        }

        $customers = $this->customerModel->getByCompany((int)$company['id']);
        $teamMembers = Database::fetchAll("
            SELECT u.id, u.first_name, u.last_name
            FROM users u
            INNER JOIN company_users cu ON cu.user_id = u.id
            WHERE cu.company_id = ?
        ", [(int)$company['id']]);

        $this->render('crm/pipeline', [
            'title' => 'Sales Pipeline & Deals - CRM - THE EXPORT',
            'pipeline' => $pipeline,
            'stages' => CrmDeal::STAGES,
            'totalPipelineValue' => $totalPipelineValue,
            'totalDeals' => $totalDeals,
            'customers' => $customers,
            'teamMembers' => $teamMembers,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function updateDealStage(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $stage = (string)$request->input('stage');
        $lostReason = $request->input('lost_reason') ? trim((string)$request->input('lost_reason')) : null;

        $deal = $this->dealModel->findById($id, (int)$company['id']);
        if (!$deal) {
            Session::flash('error', 'Deal not found.');
            $this->redirect('/crm/pipeline');
            return;
        }

        $success = $this->dealModel->updateStage($id, (int)$company['id'], $stage, $lostReason);
        if ($success) {
            Session::flash('success', "Deal '{$deal['title']}' moved to " . (CrmDeal::STAGES[$stage] ?? $stage) . '.');
        } else {
            Session::flash('error', 'Could not update deal stage.');
        }

        $this->redirect('/crm/pipeline');
    }

    public function storeDeal(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $title = trim((string)$request->input('title'));
        $customerId = (int)$request->input('customer_id');
        $value = (float)$request->input('value', 0);
        $currency = (string)$request->input('currency', 'USD');
        $stage = (string)$request->input('stage', 'lead');
        $assignedUserId = $request->input('assigned_user_id') ? (int)$request->input('assigned_user_id') : null;
        $expectedCloseDate = $request->input('expected_close_date') ?: null;
        $winProbability = (int)$request->input('win_probability', 20);

        if (empty($title) || $customerId <= 0) {
            Session::flash('error', 'Deal title and customer are required.');
            $this->redirect('/crm/pipeline');
            return;
        }

        $this->dealModel->create([
            'company_id' => (int)$company['id'],
            'customer_id' => $customerId,
            'assigned_user_id' => $assignedUserId,
            'title' => $title,
            'value' => $value,
            'currency' => $currency,
            'stage' => $stage,
            'expected_close_date' => $expectedCloseDate,
            'win_probability' => $winProbability
        ]);

        Session::flash('success', "New deal '{$title}' added to pipeline!");
        $this->redirect('/crm/pipeline');
    }

    public function customers(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $filters = [
            'q' => (string)$request->input('q', ''),
            'status' => (string)$request->input('status', '')
        ];

        $customers = $this->customerModel->getByCompany((int)$company['id'], $filters);

        $this->render('crm/customers', [
            'title' => 'CRM Customer Directory - THE EXPORT',
            'customers' => $customers,
            'filters' => $filters,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function createCustomer(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $directoryCompanies = Database::fetchAll("
            SELECT id, name, country_code, city
            FROM companies
            WHERE id != ? AND status = 'active'
            ORDER BY name ASC
        ", [(int)$company['id']]);

        $teamMembers = Database::fetchAll("
            SELECT u.id, u.first_name, u.last_name
            FROM users u
            INNER JOIN company_users cu ON cu.user_id = u.id
            WHERE cu.company_id = ?
        ", [(int)$company['id']]);

        $this->render('crm/customer_create', [
            'title' => 'Add Private Customer - CRM - THE EXPORT',
            'directoryCompanies' => $directoryCompanies,
            'teamMembers' => $teamMembers,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function storeCustomer(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $customerName = trim((string)$request->input('customer_name'));
        if (empty($customerName)) {
            Session::flash('error', 'Customer or Company name is required.');
            $this->redirect('/crm/customers/create');
            return;
        }

        $targetCompanyId = $request->input('target_company_id') ? (int)$request->input('target_company_id') : null;
        $contactPerson = trim((string)$request->input('contact_person', ''));
        $email = trim((string)$request->input('email', ''));
        $phone = trim((string)$request->input('phone', ''));
        $countryCode = trim((string)$request->input('country_code', 'TR'));
        $city = trim((string)$request->input('city', ''));
        $assignedUserId = $request->input('assigned_user_id') ? (int)$request->input('assigned_user_id') : null;
        $status = (string)$request->input('status', 'lead');

        $customerId = $this->customerModel->create([
            'company_id' => (int)$company['id'],
            'target_company_id' => $targetCompanyId,
            'customer_name' => $customerName,
            'contact_person' => $contactPerson ?: null,
            'email' => $email ?: null,
            'phone' => $phone ?: null,
            'country_code' => $countryCode ?: 'TR',
            'city' => $city ?: null,
            'assigned_user_id' => $assignedUserId,
            'status' => $status
        ]);

        Session::flash('success', "Customer '{$customerName}' added successfully to your private pool.");
        $this->redirect('/crm/customers/' . $customerId);
    }

    public function showCustomer(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $customer = $this->customerModel->findById($id, (int)$company['id']);
        if (!$customer) {
            Session::flash('error', 'Customer not found.');
            $this->redirect('/crm/customers');
            return;
        }

        $deals = $this->dealModel->getByCustomer($id, (int)$company['id']);
        $tasks = $this->taskModel->getByCustomer($id, (int)$company['id']);
        $activities = $this->activityModel->getByCustomer($id, (int)$company['id']);

        $teamMembers = Database::fetchAll("
            SELECT u.id, u.first_name, u.last_name
            FROM users u
            INNER JOIN company_users cu ON cu.user_id = u.id
            WHERE cu.company_id = ?
        ", [(int)$company['id']]);

        $this->render('crm/customer_show', [
            'title' => $customer['customer_name'] . ' - Customer 360° - THE EXPORT',
            'customer' => $customer,
            'deals' => $deals,
            'tasks' => $tasks,
            'activities' => $activities,
            'stages' => CrmDeal::STAGES,
            'teamMembers' => $teamMembers,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function tasks(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $tasks = $this->taskModel->getByCompany((int)$company['id']);
        $customers = $this->customerModel->getByCompany((int)$company['id']);
        $deals = Database::fetchAll("SELECT id, title FROM crm_deals WHERE company_id = ? ORDER BY id DESC", [(int)$company['id']]);
        $teamMembers = Database::fetchAll("
            SELECT u.id, u.first_name, u.last_name
            FROM users u
            INNER JOIN company_users cu ON cu.user_id = u.id
            WHERE cu.company_id = ?
        ", [(int)$company['id']]);

        $this->render('crm/tasks', [
            'title' => 'Tasks & Follow-up Reminders - CRM - THE EXPORT',
            'tasks' => $tasks,
            'customers' => $customers,
            'deals' => $deals,
            'teamMembers' => $teamMembers,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function storeTask(Request $request): void
    {
        $company = Auth::company();
        $user = Auth::user();
        if (!$company || !$user) {
            $this->redirect('/dashboard');
            return;
        }

        $title = trim((string)$request->input('title'));
        $dueDate = (string)$request->input('due_date');
        $customerId = $request->input('customer_id') ? (int)$request->input('customer_id') : null;
        $dealId = $request->input('deal_id') ? (int)$request->input('deal_id') : null;
        $assignedUserId = $request->input('assigned_user_id') ? (int)$request->input('assigned_user_id') : (int)$user['id'];
        $description = trim((string)$request->input('description', ''));

        if (empty($title) || empty($dueDate)) {
            Session::flash('error', 'Task title and due date are required.');
            $this->redirect($request->input('redirect_to', '/crm/tasks'));
            return;
        }

        $this->taskModel->create([
            'company_id' => (int)$company['id'],
            'customer_id' => $customerId,
            'deal_id' => $dealId,
            'assigned_user_id' => $assignedUserId,
            'title' => $title,
            'description' => $description ?: null,
            'due_date' => $dueDate
        ]);

        Session::flash('success', 'Task reminder created successfully.');
        $this->redirect($request->input('redirect_to', '/crm/tasks'));
    }

    public function toggleTask(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $this->taskModel->toggleCompleted($id, (int)$company['id']);
        Session::flash('success', 'Task status updated.');

        $redirect = (string)$request->input('redirect_to', '/crm/tasks');
        $this->redirect($redirect);
    }

    public function storeActivity(Request $request, string|int $customerId): void
    {
        $customerId = (int)$customerId;
        $company = Auth::company();
        $user = Auth::user();
        if (!$company || !$user) {
            $this->redirect('/dashboard');
            return;
        }

        $summary = trim((string)$request->input('summary'));
        $activityType = (string)$request->input('activity_type', 'note');
        $details = trim((string)$request->input('details', ''));
        $dealId = $request->input('deal_id') ? (int)$request->input('deal_id') : null;

        if (empty($summary)) {
            Session::flash('error', 'Activity summary is required.');
            $this->redirect('/crm/customers/' . $customerId);
            return;
        }

        $this->activityModel->create([
            'company_id' => (int)$company['id'],
            'customer_id' => $customerId,
            'deal_id' => $dealId,
            'user_id' => (int)$user['id'],
            'activity_type' => $activityType,
            'summary' => $summary,
            'details' => $details ?: null,
            'activity_date' => date('Y-m-d H:i:s')
        ]);

        Session::flash('success', 'Activity logged on customer timeline.');
        $this->redirect('/crm/customers/' . $customerId);
    }
}
