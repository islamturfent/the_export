<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Escrow;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Models\TradeFinance;
use App\Models\Wallet;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class FinanceController extends Controller
{
    private Wallet $walletModel;
    private Escrow $escrowModel;
    private TradeFinance $financeModel;
    private OrderDispute $disputeModel;
    private Order $orderModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->walletModel = new Wallet();
        $this->escrowModel = new Escrow();
        $this->financeModel = new TradeFinance();
        $this->disputeModel = new OrderDispute();
        $this->orderModel = new Order();
        $this->auditLog = new AuditLog();
    }

    /**
     * Finance Hub: Multi-Currency Wallet & Escrow Ledger
     */
    public function index(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = Auth::company();

        $wallet = $this->walletModel->getOrCreate($companyId);
        $transactions = $this->walletModel->getTransactions($companyId);
        $escrowAccounts = $this->escrowModel->getByCompany($companyId);

        $this->render('finance/index', [
            'title' => 'Trade Finance, Escrow & Multi-Currency Wallet | ' . __('app_name'),
            'company' => $company,
            'wallet' => $wallet,
            'transactions' => $transactions,
            'escrows' => $escrowAccounts,
        ], 'layouts/app');
    }

    /**
     * Deposit funds into wallet
     */
    public function depositWallet(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $currency = strtoupper((string)$request->input('currency', 'USD'));
        $amount = (float)$request->input('amount', 0.0);

        if ($amount <= 0) {
            Session::flash('error', 'Please enter a valid deposit amount.');
            $this->redirect('/finance');
            return;
        }

        $ref = 'DEP-' . strtoupper(bin2hex(random_bytes(4)));
        $this->walletModel->addFunds($companyId, $currency, $amount, 'deposit', $ref, 'Commercial Wire Deposit');

        Session::flash('success', "Successfully credited {$currency} " . number_format($amount, 2) . " to your enterprise wallet.");
        $this->redirect('/finance');
    }

    /**
     * Show Escrow details for an order
     */
    public function escrowShow(string $orderId, Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $order = $this->orderModel->findById((int)$orderId, $companyId);

        if (!$order) {
            Session::flash('error', 'Order not found or access denied.');
            $this->redirect('/finance');
            return;
        }

        $escrow = $this->escrowModel->getOrCreateForOrder((int)$orderId);
        $milestones = $this->orderModel->getMilestones((int)$orderId);
        $transactions = $this->escrowModel->getTransactions((int)$escrow['id']);

        $isBuyer = (int)$order['buyer_company_id'] === $companyId;
        $isSupplier = (int)$order['supplier_company_id'] === $companyId;

        $this->render('finance/escrow_show', [
            'title' => 'Escrow Vault: Order #' . $order['order_number'],
            'order' => $order,
            'escrow' => $escrow,
            'milestones' => $milestones,
            'transactions' => $transactions,
            'isBuyer' => $isBuyer,
            'isSupplier' => $isSupplier
        ], 'layouts/app');
    }

    /**
     * Buyer deposits funds into Escrow for an order
     */
    public function fundEscrow(string $orderId, Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $userId = (int)Auth::id();

        $order = $this->orderModel->findById((int)$orderId, $companyId);
        if (!$order || (int)$order['buyer_company_id'] !== $companyId) {
            Session::flash('error', 'Only the buyer can fund the escrow account.');
            $this->redirect('/orders/' . $orderId);
            return;
        }

        $amount = (float)$request->input('amount', (float)$order['total_amount']);
        if ($amount <= 0) {
            Session::flash('error', 'Invalid funding amount.');
            $this->redirect('/finance/escrow/' . $orderId);
            return;
        }

        $escrow = $this->escrowModel->getOrCreateForOrder((int)$orderId);
        $ref = 'ESC-DEP-' . strtoupper(bin2hex(random_bytes(4)));

        $this->escrowModel->depositFunds((int)$escrow['id'], $amount, $userId, $ref, 'Escrow advance deposit by buyer');

        Session::flash('success', "Escrow vault funded with {$order['currency']} " . number_format($amount, 2) . ". Production is now protected.");
        $this->redirect('/finance/escrow/' . $orderId);
    }

    /**
     * Release held Escrow funds for a completed milestone
     */
    public function releaseEscrow(string $orderId, string $milestoneId, Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $userId = (int)Auth::id();

        $order = $this->orderModel->findById((int)$orderId, $companyId);
        if (!$order || (int)$order['buyer_company_id'] !== $companyId) {
            Session::flash('error', 'Only the buyer organization can authorize milestone fund releases.');
            $this->redirect('/orders/' . $orderId);
            return;
        }

        $escrow = $this->escrowModel->getOrCreateForOrder((int)$orderId);
        $milestone = Database::fetchOne(
            "SELECT * FROM order_milestones WHERE id = ? AND order_id = ?",
            [(int)$milestoneId, (int)$orderId]
        );

        if (!$milestone) {
            Session::flash('error', 'Milestone record not found.');
            $this->redirect('/finance/escrow/' . $orderId);
            return;
        }

        $amount = (float)$milestone['amount'];
        $this->escrowModel->releaseMilestone((int)$escrow['id'], (int)$milestoneId, $amount, $userId, "Buyer released milestone: {$milestone['title']}");

        // Mark milestone as verified
        $this->orderModel->updateMilestoneStatus((int)$milestoneId, (int)$orderId, 'verified');

        Session::flash('success', "Milestone released! {$order['currency']} " . number_format($amount, 2) . " transferred directly to supplier wallet.");
        $this->redirect('/finance/escrow/' . $orderId);
    }

    /**
     * Trade Finance & Factoring Center
     */
    public function tradeFinance(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $applications = $this->financeModel->getByCompany($companyId);
        $orders = $this->orderModel->getByCompany($companyId, 'supplier');

        $this->render('finance/trade_finance', [
            'title' => 'Export Trade Finance & Factoring | ' . __('app_name'),
            'applications' => $applications,
            'orders' => $orders
        ], 'layouts/app');
    }

    /**
     * Submit Trade Finance Application
     */
    public function applyFinance(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $appType = (string)$request->input('application_type', 'invoice_factoring');
        $requestedAmount = (float)$request->input('requested_amount', 0.0);
        $invoiceAmount = (float)$request->input('invoice_amount', 0.0);

        if ($requestedAmount <= 0 || $invoiceAmount <= 0) {
            Session::flash('error', 'Please provide valid invoice and requested finance amounts.');
            $this->redirect('/finance/trade-finance');
            return;
        }

        $orderId = !empty($request->input('order_id')) ? (int)$request->input('order_id') : null;

        $appId = $this->financeModel->submitApplication([
            'company_id' => $companyId,
            'order_id' => $orderId,
            'application_type' => $appType,
            'requested_amount' => $requestedAmount,
            'currency' => $request->input('currency', 'USD'),
            'invoice_amount' => $invoiceAmount,
            'repayment_term_days' => max(30, (int)$request->input('repayment_term_days', 90)),
            'funding_partner' => 'European Export Credit Fund',
            'notes' => $request->input('notes')
        ]);

        Session::flash('success', "Trade finance application #{$appId} submitted for review.");
        $this->redirect('/finance/trade-finance');
    }

    /**
     * Dispute & Arbitration Center
     */
    public function disputes(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $disputes = $this->disputeModel->getByCompany($companyId);

        $this->render('finance/disputes', [
            'title' => 'Trade Dispute Resolution & Arbitration | ' . __('app_name'),
            'disputes' => $disputes
        ], 'layouts/app');
    }

    /**
     * File a new dispute for an order
     */
    public function createDispute(string $orderId, Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $order = $this->orderModel->findById((int)$orderId, $companyId);

        if (!$order) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/orders');
            return;
        }

        $this->render('finance/dispute_create', [
            'title' => 'Open Formal Trade Dispute: Order #' . $order['order_number'],
            'order' => $order,
            'companyId' => $companyId
        ], 'layouts/app');
    }

    /**
     * Store filed dispute
     */
    public function storeDispute(string $orderId, Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $order = $this->orderModel->findById((int)$orderId, $companyId);

        if (!$order) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/orders');
            return;
        }

        $isBuyer = (int)$order['buyer_company_id'] === $companyId;
        $respondentId = $isBuyer ? (int)$order['supplier_company_id'] : (int)$order['buyer_company_id'];

        $reason = (string)$request->input('dispute_reason', 'quality_defect');
        $claimedAmount = (float)$request->input('claimed_amount', (float)$order['total_amount']);
        $description = trim((string)$request->input('description'));

        if (empty($description)) {
            Session::flash('error', 'Please provide detailed claims description and evidence notes.');
            $this->redirect('/finance/disputes/create/' . $orderId);
            return;
        }

        $disputeId = $this->disputeModel->createDispute([
            'order_id' => (int)$orderId,
            'complainant_company_id' => $companyId,
            'respondent_company_id' => $respondentId,
            'dispute_reason' => $reason,
            'claimed_amount' => $claimedAmount,
            'currency' => $order['currency'],
            'description' => $description
        ]);

        Session::flash('success', "Dispute case #{$disputeId} registered. Escrow funds for this order are frozen pending arbitration.");
        $this->redirect('/finance/disputes');
    }

    /**
     * Settle dispute (arbitration resolution)
     */
    public function settleDispute(string $id, Request $request): void
    {
        $userId = (int)Auth::id();
        $status = (string)$request->input('status', 'settled_full_refund');
        $settlementAmount = (float)$request->input('settlement_amount', 0.0);
        $notes = (string)$request->input('arbitrator_notes', 'Arbitration award granted.');

        $this->disputeModel->settleDispute((int)$id, $status, $settlementAmount, $notes, $userId);

        Session::flash('success', "Dispute case #{$id} has been settled and funds distributed according to arbitration terms.");
        $this->redirect('/finance/disputes');
    }
}
