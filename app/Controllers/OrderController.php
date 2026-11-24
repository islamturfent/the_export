<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\QualityInspection;
use App\Models\Shipment;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class OrderController extends Controller
{
    private Order $orderModel;
    private QualityInspection $inspectionModel;
    private Shipment $shipmentModel;
    private Notification $notificationModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->orderModel = new Order();
        $this->inspectionModel = new QualityInspection();
        $this->shipmentModel = new Shipment();
        $this->notificationModel = new Notification();
        $this->auditLog = new AuditLog();
    }

    /**
     * List commercial orders
     */
    public function index(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $tab = $request->query('tab', 'all');

        $orders = $this->orderModel->getByCompany($companyId, $tab);

        $this->render('orders/index', [
            'title' => 'Commercial Orders & Contracts | ' . __('app_name'),
            'orders' => $orders,
            'currentTab' => $tab,
            'companyId' => $companyId
        ], 'layouts/app');
    }

    /**
     * Create order form
     */
    public function create(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $rfqId = $request->query('rfq_id');
        $quoteId = $request->query('quote_id');

        $quotation = null;
        if (!empty($quoteId)) {
            $quotation = Database::fetchOne(
                "SELECT q.*, r.title as rfq_title, r.target_country, r.incoterm as rfq_incoterm,
                        comp.name as supplier_name, comp.country_code as supplier_country
                 FROM quotations q
                 INNER JOIN rfqs r ON r.id = q.rfq_id
                 INNER JOIN companies comp ON comp.id = q.company_id
                 WHERE q.id = ?",
                [(int)$quoteId]
            );
        }

        $suppliers = Database::fetchAll(
            "SELECT id, name, country_code FROM companies WHERE id != ? AND company_type IN ('manufacturer','supplier','trading_company')",
            [$companyId]
        );

        $this->render('orders/create', [
            'title' => 'Draft Commercial Export Order | ' . __('app_name'),
            'quotation' => $quotation,
            'suppliers' => $suppliers,
            'rfqId' => $rfqId
        ], 'layouts/app');
    }

    /**
     * Store commercial order
     */
    public function store(Request $request): void
    {
        $buyerCompanyId = (int)Auth::companyId();
        $userId = (int)Auth::id();

        $supplierCompanyId = (int)$request->input('supplier_company_id');
        $incoterm = $request->input('incoterm', 'FOB');
        $paymentTerms = $request->input('payment_terms', '30_advance_70_bl');
        $destinationCountry = $request->input('destination_country', 'GLOBAL');
        $destinationPort = $request->input('destination_port');
        $notes = $request->input('notes');

        $itemTitles = $request->input('item_title', []);
        $itemSkus = $request->input('item_sku', []);
        $itemHs = $request->input('item_hs_code', []);
        $itemQtys = $request->input('item_quantity', []);
        $itemPrices = $request->input('item_unit_price', []);

        if (empty($itemTitles) || !is_array($itemTitles)) {
            Session::flash('error', 'At least one order line item is required.');
            $this->redirect('/orders/create');
            return;
        }

        $items = [];
        $totalAmount = 0.00;

        foreach ($itemTitles as $idx => $t) {
            $title = trim((string)$t);
            if (empty($title)) continue;

            $qty = max(1, (int)($itemQtys[$idx] ?? 1));
            $price = max(0.0, (float)($itemPrices[$idx] ?? 0.0));
            $subtotal = round($qty * $price, 2);
            $totalAmount += $subtotal;

            $items[] = [
                'title' => $title,
                'sku' => !empty($itemSkus[$idx]) ? trim((string)$itemSkus[$idx]) : null,
                'hs_code' => !empty($itemHs[$idx]) ? trim((string)$itemHs[$idx]) : null,
                'quantity' => $qty,
                'unit' => 'pieces',
                'unit_price' => $price,
                'total_price' => $subtotal
            ];
        }

        if (empty($items)) {
            Session::flash('error', 'Please provide valid order item details.');
            $this->redirect('/orders/create');
            return;
        }

        $orderId = $this->orderModel->createOrder([
            'buyer_company_id' => $buyerCompanyId,
            'supplier_company_id' => $supplierCompanyId,
            'created_by' => $userId,
            'rfq_id' => !empty($request->input('rfq_id')) ? (int)$request->input('rfq_id') : null,
            'quotation_id' => !empty($request->input('quotation_id')) ? (int)$request->input('quotation_id') : null,
            'total_amount' => $totalAmount,
            'currency' => $request->input('currency', 'USD'),
            'incoterm' => $incoterm,
            'payment_terms' => $paymentTerms,
            'destination_country' => $destinationCountry,
            'destination_port' => $destinationPort,
            'notes' => $notes,
            'status' => 'confirmed'
        ], $items);

        $this->auditLog->log(
            $userId,
            $buyerCompanyId,
            'order_created',
            'order',
            $orderId,
            ['total_amount' => $totalAmount, 'incoterm' => $incoterm]
        );

        Session::flash('success', "Order placed successfully! Reference: #{$orderId}");
        $this->redirect('/orders/' . $orderId);
    }

    /**
     * Show order details, milestones, QA inspections, shipments
     */
    public function show(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $order = $this->orderModel->findById((int)$id, $companyId);

        if (!$order) {
            Session::flash('error', 'Order not found or access denied.');
            $this->redirect('/orders');
            return;
        }

        $items = $this->orderModel->getItems((int)$id);
        $milestones = $this->orderModel->getMilestones((int)$id);
        $inspections = $this->inspectionModel->getByOrder((int)$id);
        $shipments = $this->shipmentModel->getByOrder((int)$id);

        $isSupplier = (int)$order['supplier_company_id'] === $companyId;
        $isBuyer = (int)$order['buyer_company_id'] === $companyId;

        $this->render('orders/show', [
            'title' => 'Commercial Order: ' . $order['order_number'],
            'order' => $order,
            'items' => $items,
            'milestones' => $milestones,
            'inspections' => $inspections,
            'shipments' => $shipments,
            'isSupplier' => $isSupplier,
            'isBuyer' => $isBuyer
        ], 'layouts/app');
    }

    /**
     * Update order stage
     */
    public function updateStatus(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $status = (string)$request->input('status');

        $allowed = ['confirmed', 'in_production', 'quality_check', 'ready_for_shipment', 'in_transit', 'customs_clearance', 'delivered', 'completed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            Session::flash('error', 'Invalid order status specified.');
            $this->redirect('/orders/' . $id);
            return;
        }

        $this->orderModel->updateStatus((int)$id, $companyId, $status);
        Session::flash('success', "Order updated to: " . str_replace('_', ' ', ucfirst($status)));
        $this->redirect('/orders/' . $id);
    }

    /**
     * FourSource-styled Printable / PDF Proforma Invoice & Sales Contract
     */
    public function proforma(Request $request, string $id): void
    {
        $companyId = (int)Auth::companyId();
        $order = $this->orderModel->findById((int)$id, $companyId);

        if (!$order) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/orders');
            return;
        }

        $items = $this->orderModel->getItems((int)$id);
        $milestones = $this->orderModel->getMilestones((int)$id);

        $this->render('orders/proforma', [
            'title' => 'PROFORMA INVOICE & CONTRACT - ' . $order['order_number'],
            'order' => $order,
            'items' => $items,
            'milestones' => $milestones
        ], null); // Render without layout for clean printing
    }

    /**
     * Milestone payment status update (paid, verified)
     */
    public function updateMilestone(Request $request, string $id, string $milestoneId): void
    {
        $companyId = (int)Auth::companyId();
        $status = (string)$request->input('status', 'paid');
        $refDoc = $request->input('reference_doc');

        $this->orderModel->updateMilestoneStatus((int)$milestoneId, (int)$id, $status, $refDoc);

        Session::flash('success', 'Milestone payment updated successfully.');
        $this->redirect('/orders/' . $id);
    }
}
