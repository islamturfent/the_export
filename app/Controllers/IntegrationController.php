<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ApiKey;
use App\Models\ExternalInquiry;
use App\Models\IntegrationLog;
use App\Models\Webhook;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class IntegrationController extends Controller
{
    private ApiKey $apiKeyModel;
    private Webhook $webhookModel;
    private IntegrationLog $logModel;
    private ExternalInquiry $inquiryModel;

    public function __construct()
    {
        $this->apiKeyModel = new ApiKey();
        $this->webhookModel = new Webhook();
        $this->logModel = new IntegrationLog();
        $this->inquiryModel = new ExternalInquiry();
    }

    public function index(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $apiKeys = $this->apiKeyModel->getByCompany((int)$company['id']);
        $webhooks = $this->webhookModel->getByCompany((int)$company['id']);
        $logs = $this->logModel->getByCompany((int)$company['id'], 20);
        $inquiries = $this->inquiryModel->getByCompany((int)$company['id']);

        $this->render('integration/index', [
            'title' => 'Producer Website & API Integrations Hub - THE EXPORT',
            'apiKeys' => $apiKeys,
            'webhooks' => $webhooks,
            'logs' => $logs,
            'inquiries' => $inquiries,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function storeApiKey(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $name = trim((string)$request->input('name'));
        if (empty($name)) {
            Session::flash('error', 'API Key name / identifier is required.');
            $this->redirect('/integrations');
            return;
        }

        $permissions = $request->input('permissions', ['products:read', 'products:write']);
        if (!is_array($permissions)) {
            $permissions = ['products:read', 'products:write'];
        }

        $newKey = $this->apiKeyModel->generateKey((int)$company['id'], $name, $permissions);

        // Flash raw secret once to user
        Session::flash('new_api_key', $newKey);
        Session::flash('success', "API Key '{$name}' generated successfully. Please copy the Secret Key now, it will not be shown again.");

        $this->redirect('/integrations');
    }

    public function revokeApiKey(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $this->apiKeyModel->revoke($id, (int)$company['id']);
        Session::flash('success', 'API Key revoked.');
        $this->redirect('/integrations');
    }

    public function storeWebhook(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $url = trim((string)$request->input('url'));
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            Session::flash('error', 'A valid HTTP/HTTPS Webhook endpoint URL is required.');
            $this->redirect('/integrations');
            return;
        }

        $events = $request->input('events', ['*']);
        if (!is_array($events) || empty($events)) {
            $events = ['*'];
        }

        $secret = trim((string)$request->input('secret', ''));

        $this->webhookModel->createWebhook((int)$company['id'], $url, $events, $secret ?: null);
        Session::flash('success', 'Webhook endpoint registered successfully.');
        $this->redirect('/integrations');
    }

    public function testWebhook(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $results = $this->webhookModel->dispatch((int)$company['id'], 'system.ping', [
            'ping' => 'pong',
            'message' => 'The Export Integration Webhook Dispatcher Test Ping',
            'company_name' => $company['name'],
            'dispatched_at' => date('c')
        ]);

        Session::flash('success', 'Webhook test ping event dispatched. Deliveries logged in history.');
        $this->redirect('/integrations');
    }

    public function inquiries(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $status = (string)$request->input('status', '');
        $inquiries = $this->inquiryModel->getByCompany((int)$company['id'], ['status' => $status]);

        $this->render('integration/inquiries', [
            'title' => 'External Website Talep Form Submissions - THE EXPORT',
            'inquiries' => $inquiries,
            'statusFilter' => $status,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function updateInquiryStatus(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $status = (string)$request->input('status');
        $this->inquiryModel->updateStatus($id, (int)$company['id'], $status);

        Session::flash('success', 'External inquiry status updated.');
        $this->redirect('/integrations/inquiries');
    }
}
