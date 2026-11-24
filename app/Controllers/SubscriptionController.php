<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Auth;
use Core\Session;
use Core\Database;
use App\Models\Subscription;
use App\Models\Promotion;

class SubscriptionController extends Controller
{
    private Subscription $subscriptionModel;
    private Promotion $promotionModel;

    public function __construct()
    {
        $this->subscriptionModel = new Subscription();
        $this->promotionModel = new Promotion();
    }

    /**
     * Subscription & Billing Overview Dashboard
     */
    public function index(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = Auth::company();

        $subscription = $this->subscriptionModel->getCompanySubscription($companyId);
        $productQuota = $this->subscriptionModel->checkQuota($companyId, 'products');
        $invoices = $this->subscriptionModel->getInvoices($companyId);
        $promotions = $this->promotionModel->getByCompany($companyId);

        $this->render('subscription/index', [
            'title' => 'B2B Subscription & Commercial Billing Hub | ' . __('app_name'),
            'company' => $company,
            'subscription' => $subscription,
            'productQuota' => $productQuota,
            'invoices' => array_slice($invoices, 0, 5),
            'promotions' => $promotions
        ], 'layouts/app');
    }

    /**
     * Compare B2B Subscription Tier Plans
     */
    public function plans(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = Auth::company();

        $currentSub = $this->subscriptionModel->getCompanySubscription($companyId);
        $plans = $this->subscriptionModel->getPlans();

        $this->render('subscription/plans', [
            'title' => 'Manufacturer Membership Tiers & Plans | ' . __('app_name'),
            'company' => $company,
            'currentSub' => $currentSub,
            'plans' => $plans
        ], 'layouts/app');
    }

    /**
     * Upgrade or Change Plan
     */
    public function changePlan(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $planCode = (string)$request->input('plan_code');
        $cycle = (string)$request->input('billing_cycle', 'monthly');
        $paymentMethod = (string)$request->input('payment_method', 'bank_wire');

        try {
            $result = $this->subscriptionModel->changePlan($companyId, $planCode, $cycle, $paymentMethod);
            
            if ($result['status'] === 'paid') {
                Session::flash('success', "Your subscription has been switched to {$result['plan']['name']}.");
            } else {
                Session::flash('success', "Subscription order submitted! Invoice #{$result['invoice_number']} generated for review.");
            }
        } catch (\Throwable $e) {
            Session::flash('error', 'Could not update subscription: ' . $e->getMessage());
        }

        $this->redirect('/subscription');
    }

    /**
     * Invoicing Ledger List
     */
    public function invoices(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = Auth::company();

        $invoices = $this->subscriptionModel->getInvoices($companyId);

        $this->render('subscription/invoices', [
            'title' => 'Commercial Invoices & Billing History | ' . __('app_name'),
            'company' => $company,
            'invoices' => $invoices
        ], 'layouts/app');
    }

    /**
     * Printable / PDF Styled Commercial Tax Invoice
     */
    public function showInvoice(Request $request, string $number): void
    {
        $companyId = (int)Auth::companyId();
        $invoice = $this->subscriptionModel->getInvoiceByNumber($number, $companyId);

        if (!$invoice) {
            Session::flash('error', 'Invoice record not found.');
            $this->redirect('/subscription/invoices');
            return;
        }

        $this->render('subscription/invoice_print', [
            'title' => 'TAX INVOICE - ' . $invoice['invoice_number'],
            'invoice' => $invoice
        ], null); // Render without layout for clean printable document
    }

    /**
     * Mark an invoice as settled
     */
    public function payInvoice(Request $request, string $number): void
    {
        $companyId = (int)Auth::companyId();
        $this->subscriptionModel->payInvoice($number, $companyId);

        Session::flash('success', "Invoice #{$number} marked as settled.");
        $this->redirect('/subscription/invoices');
    }

    /**
     * Featured Showcase & Sponsored Promotions Hub
     */
    public function promotions(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = Auth::company();

        $promotions = $this->promotionModel->getByCompany($companyId);
        $products = Database::fetchAll("SELECT id, title, sku, base_price FROM products WHERE company_id = ? AND status = 'published'", [$companyId]);

        $this->render('subscription/promotions', [
            'title' => 'Sponsored Products & Featured Ad Placements | ' . __('app_name'),
            'company' => $company,
            'promotions' => $promotions,
            'products' => $products
        ], 'layouts/app');
    }

    /**
     * Store new sponsored promotion campaign
     */
    public function storePromotion(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $name = trim((string)$request->input('campaign_name'));
        $productId = $request->input('product_id') ? (int)$request->input('product_id') : null;
        $placement = (string)$request->input('placement_type', 'search_sponsored');
        $budget = (float)$request->input('budget', 100.00);

        if (empty($name)) {
            Session::flash('error', 'Campaign name is required.');
            $this->redirect('/subscription/promotions');
            return;
        }

        $campaignId = $this->promotionModel->createCampaign([
            'company_id' => $companyId,
            'product_id' => $productId,
            'campaign_name' => $name,
            'placement_type' => $placement,
            'budget' => $budget,
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+30 days'))
        ]);

        Session::flash('success', "Sponsored promotion campaign #{$campaignId} launched successfully.");
        $this->redirect('/subscription/promotions');
    }

    /**
     * Toggle promotion campaign status
     */
    public function togglePromotion(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $this->promotionModel->toggleStatus((int)$id, $companyId);

        Session::flash('success', 'Campaign status updated.');
        $this->redirect('/subscription/promotions');
    }
}
