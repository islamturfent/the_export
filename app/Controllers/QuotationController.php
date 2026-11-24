<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Quotation;
use App\Models\Rfq;
use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Session;

class QuotationController extends Controller
{
    private Quotation $quotationModel;
    private Rfq $rfqModel;
    private Notification $notificationModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->quotationModel = new Quotation();
        $this->rfqModel = new Rfq();
        $this->notificationModel = new Notification();
        $this->auditLog = new AuditLog();
    }

    public function store(Request $request): void
    {
        $supplierCompanyId = (int)Auth::companyId();
        $supplierUserId = (int)Auth::id();

        $rfqId = (int)$request->input('rfq_id');
        $rfq = $this->rfqModel->find($rfqId);

        if (!$rfq || $rfq['status'] !== 'published') {
            Session::flash('error', 'This RFQ is no longer accepting quotations.');
            $this->redirect('/rfq');
        }

        if ((int)$rfq['company_id'] === $supplierCompanyId) {
            Session::flash('error', 'You cannot submit a quotation for your own RFQ.');
            $this->redirect('/rfq/' . $rfq['slug']);
        }

        $unitPrice = (float)$request->input('unit_price', 0);
        $totalPrice = (float)$request->input('total_price', 0);
        $currency = strtoupper(trim((string)$request->input('currency', $rfq['currency'])));
        $leadTimeDays = (int)$request->input('lead_time_days', 14);
        $incoterm = strtoupper(trim((string)$request->input('incoterm', $rfq['incoterm'])));
        $paymentTerms = trim((string)$request->input('payment_terms', '30% Advance, 70% against B/L'));
        $validityDate = $request->input('validity_date') ?: date('Y-m-d', time() + (30 * 86400));
        $notes = trim((string)$request->input('notes'));

        if ($unitPrice <= 0) {
            Session::flash('error', 'Please provide a valid unit price.');
            $this->redirect('/rfq/' . $rfq['slug']);
        }

        if ($totalPrice <= 0) {
            $totalPrice = (float)$rfq['quantity'] * $unitPrice;
        }

        $quoteId = $this->quotationModel->create([
            'rfq_id' => $rfqId,
            'supplier_company_id' => $supplierCompanyId,
            'supplier_user_id' => $supplierUserId,
            'version' => 1,
            'unit_price' => $unitPrice,
            'total_price' => $totalPrice,
            'currency' => $currency,
            'moq_offered' => (int)$request->input('moq_offered', 1),
            'lead_time_days' => $leadTimeDays,
            'incoterm' => $incoterm,
            'payment_terms' => $paymentTerms,
            'validity_date' => $validityDate,
            'notes' => $notes,
            'status' => 'submitted',
        ]);

        // Send In-App Notification to Buyer
        $this->notificationModel->send(
            (int)$rfq['user_id'],
            (int)$rfq['company_id'],
            'New Commercial Quotation Received',
            "A supplier submitted a quote of {$currency} \${$unitPrice} for your RFQ: '{$rfq['title']}'.",
            '/rfq/' . $rfq['slug']
        );

        $this->auditLog->record(
            'quotation.submitted',
            $supplierCompanyId,
            $supplierUserId,
            'quotations',
            $quoteId,
            ['rfq_id' => $rfqId, 'unit_price' => $unitPrice]
        );

        Session::flash('success', 'Your commercial quotation has been submitted successfully to the buyer.');
        $this->redirect('/rfq/' . $rfq['slug']);
    }

    public function revise(Request $request, int $id): void
    {
        $quote = $this->quotationModel->find($id);
        $supplierCompanyId = (int)Auth::companyId();

        if (!$quote || (int)$quote['supplier_company_id'] !== $supplierCompanyId) {
            Session::flash('error', 'Unauthorized.');
            $this->redirect('/my-quotes');
        }

        $unitPrice = (float)$request->input('unit_price', $quote['unit_price']);
        $leadTimeDays = (int)$request->input('lead_time_days', $quote['lead_time_days']);
        $notes = trim((string)$request->input('notes'));

        $rfq = $this->rfqModel->find((int)$quote['rfq_id']);
        $totalPrice = (float)($rfq['quantity'] ?? 1) * $unitPrice;

        $this->quotationModel->createRevision($id, $unitPrice, $totalPrice, $leadTimeDays, $notes);

        // Notify Buyer of revision
        $this->notificationModel->send(
            (int)$rfq['user_id'],
            (int)$rfq['company_id'],
            'Quotation Revised',
            "Supplier submitted a revised proposal of {$quote['currency']} \${$unitPrice} for '{$rfq['title']}'.",
            '/rfq/' . $rfq['slug']
        );

        Session::flash('success', 'Quotation revision recorded.');
        $this->redirect('/rfq/' . $rfq['slug']);
    }

    public function accept(Request $request, int $id): void
    {
        $quote = $this->quotationModel->find($id);
        if (!$quote) {
            Session::flash('error', 'Quotation not found.');
            $this->redirect('/my-rfqs');
        }

        $rfq = $this->rfqModel->find((int)$quote['rfq_id']);
        $buyerCompanyId = (int)Auth::companyId();

        if (!$rfq || (int)$rfq['company_id'] !== $buyerCompanyId) {
            Session::flash('error', 'Only the buyer organization can accept quotations.');
            $this->redirect('/my-rfqs');
        }

        $this->quotationModel->acceptQuotation($id);

        // Notify Winning Supplier
        $this->notificationModel->send(
            (int)$quote['supplier_user_id'],
            (int)$quote['supplier_company_id'],
            '🎉 Quotation Accepted!',
            "Your quotation for '{$rfq['title']}' has been officially accepted by the buyer! Commercial order processing will initiate.",
            '/rfq/' . $rfq['slug']
        );

        $this->auditLog->record(
            'quotation.accepted',
            $buyerCompanyId,
            Auth::id(),
            'quotations',
            $id,
            ['rfq_id' => $rfq['id']]
        );

        Session::flash('success', 'Quotation accepted! RFQ marked as Awarded. Order & contract workflow initiated.');
        $this->redirect('/rfq/' . $rfq['slug']);
    }

    public function reject(Request $request, int $id): void
    {
        $quote = $this->quotationModel->find($id);
        if (!$quote) {
            Session::flash('error', 'Quotation not found.');
            $this->redirect('/my-rfqs');
        }

        $rfq = $this->rfqModel->find((int)$quote['rfq_id']);
        $buyerCompanyId = (int)Auth::companyId();

        if (!$rfq || (int)$rfq['company_id'] !== $buyerCompanyId) {
            Session::flash('error', 'Unauthorized.');
            $this->redirect('/my-rfqs');
        }

        $reason = trim((string)$request->input('rejection_reason', 'Price or delivery terms exceeded budget'));
        $this->quotationModel->rejectQuotation($id, $reason);

        // Notify Supplier
        $this->notificationModel->send(
            (int)$quote['supplier_user_id'],
            (int)$quote['supplier_company_id'],
            'Quotation Declined',
            "Your proposal for '{$rfq['title']}' was declined. Reason: {$reason}",
            '/rfq/' . $rfq['slug']
        );

        Session::flash('info', 'Quotation declined.');
        $this->redirect('/rfq/' . $rfq['slug']);
    }

    public function myQuotes(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $quotes = $this->quotationModel->getForSupplier($companyId);

        $this->render('quotations/my_quotes', [
            'title' => 'My Submitted Quotations | ' . __('app_name'),
            'quotes' => $quotes,
        ], 'layouts/app');
    }
}
