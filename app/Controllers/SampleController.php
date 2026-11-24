<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Product;
use App\Models\SampleRequest;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class SampleController extends Controller
{
    private SampleRequest $sampleModel;
    private Product $productModel;
    private Notification $notificationModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->sampleModel = new SampleRequest();
        $this->productModel = new Product();
        $this->notificationModel = new Notification();
        $this->auditLog = new AuditLog();
    }

    /**
     * List company sample requests (as buyer or supplier)
     */
    public function index(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $tab = $request->query('tab', 'all');

        $samples = $this->sampleModel->getByCompany($companyId, $tab);

        $this->render('samples/index', [
            'title' => 'Sample Requests & Material Evaluations | ' . __('app_name'),
            'samples' => $samples,
            'currentTab' => $tab,
            'companyId' => $companyId
        ], 'layouts/app');
    }

    /**
     * Show sample request form for a specific product
     */
    public function requestForm(Request $request, string $productId): void
    {
        $company = Auth::company();
        $product = Database::fetchOne(
            "SELECT p.*, c.id as supplier_id, c.name as supplier_name, c.country_code as supplier_country
             FROM products p
             INNER JOIN companies c ON c.id = p.company_id
             WHERE p.id = ?",
            [(int)$productId]
        );

        if (!$product) {
            Session::flash('error', 'Product not found.');
            $this->redirect('/marketplace');
            return;
        }

        // Prevent requesting samples from own company
        if ((int)$product['supplier_id'] === (int)$company['id']) {
            Session::flash('error', 'You cannot request a sample from your own organization.');
            $this->redirect('/product/' . $product['slug']);
            return;
        }

        $this->render('samples/request', [
            'title' => 'Request Commercial Sample: ' . $product['title'],
            'product' => $product,
            'company' => $company
        ], 'layouts/app');
    }

    /**
     * Store sample request
     */
    public function storeRequest(Request $request, string $productId): void
    {
        $companyId = (int)Auth::companyId();
        $userId = (int)Auth::id();

        $product = Database::fetchOne(
            "SELECT p.*, c.id as supplier_id, c.name as supplier_name
             FROM products p
             INNER JOIN companies c ON c.id = p.company_id
             WHERE p.id = ?",
            [(int)$productId]
        );

        if (!$product) {
            Session::flash('error', 'Product not found.');
            $this->redirect('/marketplace');
            return;
        }

        $shippingAddress = trim((string)$request->input('shipping_address'));
        if (empty($shippingAddress)) {
            Session::flash('error', 'Complete delivery / shipping address is required.');
            $this->redirect('/samples/request/' . $productId);
            return;
        }

        $sampleId = $this->sampleModel->createSampleRequest([
            'buyer_company_id' => $companyId,
            'supplier_company_id' => (int)$product['supplier_id'],
            'product_id' => (int)$productId,
            'requested_by' => $userId,
            'quantity' => max(1, (int)$request->input('quantity', 1)),
            'unit' => $request->input('unit', 'pieces'),
            'custom_specifications' => $request->input('custom_specifications'),
            'shipping_address' => $shippingAddress,
            'country_code' => $request->input('country_code', 'GLOBAL'),
            'cost_type' => $request->input('cost_type', 'buyer_pays_courier'),
            'sample_fee' => (float)$request->input('sample_fee', 0.00),
            'currency' => $product['currency'] ?? 'USD',
            'status' => 'requested'
        ]);

        $this->auditLog->log(
            $userId,
            $companyId,
            'sample_requested',
            'sample_request',
            $sampleId,
            ['product_title' => $product['title'], 'supplier' => $product['supplier_name']]
        );

        Session::flash('success', "Sample request submitted successfully to {$product['supplier_name']}.");
        $this->redirect('/samples/' . $sampleId);
    }

    /**
     * View sample request details
     */
    public function show(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $sample = $this->sampleModel->findById((int)$id, $companyId);

        if (!$sample) {
            Session::flash('error', 'Sample request not found or access denied.');
            $this->redirect('/samples');
            return;
        }

        $isSupplier = (int)$sample['supplier_company_id'] === $companyId;
        $isBuyer = (int)$sample['buyer_company_id'] === $companyId;

        $this->render('samples/show', [
            'title' => 'Sample Request ' . $sample['sample_number'],
            'sample' => $sample,
            'isSupplier' => $isSupplier,
            'isBuyer' => $isBuyer
        ], 'layouts/app');
    }

    /**
     * Supplier updates status (approved, preparing, shipped with tracking)
     */
    public function updateStatus(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $status = (string)$request->input('status');
        $courierName = $request->input('courier_name');
        $trackingNumber = $request->input('tracking_number');

        $allowed = ['approved', 'preparing', 'shipped', 'delivered', 'rejected'];
        if (!in_array($status, $allowed, true)) {
            Session::flash('error', 'Invalid sample status.');
            $this->redirect('/samples/' . $id);
            return;
        }

        $extra = [];
        if (!empty($courierName)) $extra['courier_name'] = $courierName;
        if (!empty($trackingNumber)) $extra['tracking_number'] = $trackingNumber;

        $this->sampleModel->updateStatus((int)$id, $companyId, $status, $extra);

        Session::flash('success', "Sample request updated to status: " . ucfirst($status));
        $this->redirect('/samples/' . $id);
    }

    /**
     * Buyer submits evaluation
     */
    public function evaluate(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $result = (string)$request->input('evaluation_result');
        $feedback = trim((string)$request->input('evaluation_feedback'));

        if (!in_array($result, ['accepted_for_bulk', 'revision_required', 'rejected'], true)) {
            Session::flash('error', 'Please choose a valid evaluation verdict.');
            $this->redirect('/samples/' . $id);
            return;
        }

        $this->sampleModel->evaluateSample((int)$id, $companyId, $result, $feedback);

        Session::flash('success', 'Sample evaluation submitted successfully.');
        $this->redirect('/samples/' . $id);
    }
}
