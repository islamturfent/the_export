<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\QualityInspection;
use App\Models\Shipment;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class LogisticsController extends Controller
{
    private Shipment $shipmentModel;
    private QualityInspection $inspectionModel;
    private Order $orderModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->shipmentModel = new Shipment();
        $this->inspectionModel = new QualityInspection();
        $this->orderModel = new Order();
        $this->auditLog = new AuditLog();
    }

    /**
     * Logistics & Quality Inspections Control Center
     */
    public function index(Request $request): void
    {
        $companyId = (int)Auth::companyId();

        $shipments = Database::fetchAll(
            "SELECT s.*, o.order_number, o.currency, o.total_amount,
                    buyer.name as buyer_name, supplier.name as supplier_name
             FROM shipments s
             INNER JOIN orders o ON o.id = s.order_id
             INNER JOIN companies buyer ON buyer.id = o.buyer_company_id
             INNER JOIN companies supplier ON supplier.id = o.supplier_company_id
             WHERE o.buyer_company_id = ? OR o.supplier_company_id = ?
             ORDER BY s.id DESC",
            [$companyId, $companyId]
        );

        $inspections = Database::fetchAll(
            "SELECT qi.*, o.order_number, c.name as company_name
             FROM quality_inspections qi
             INNER JOIN orders o ON o.id = qi.order_id
             INNER JOIN companies c ON c.id = qi.company_id
             WHERE o.buyer_company_id = ? OR o.supplier_company_id = ?
             ORDER BY qi.id DESC",
            [$companyId, $companyId]
        );

        $this->render('logistics/index', [
            'title' => 'Logistics, Containers & Quality Audits | ' . __('app_name'),
            'shipments' => $shipments,
            'inspections' => $inspections,
            'companyId' => $companyId
        ], 'layouts/app');
    }

    /**
     * Store new shipment for an order
     */
    public function storeShipment(string $orderId, Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $order = $this->orderModel->findById((int)$orderId, $companyId);

        if (!$order) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/orders');
            return;
        }

        $carrierName = trim((string)$request->input('carrier_name'));
        $pol = trim((string)$request->input('port_of_loading'));
        $pod = trim((string)$request->input('port_of_discharge'));

        if (empty($carrierName) || empty($pol) || empty($pod)) {
            Session::flash('error', 'Carrier Name, Port of Loading (POL), and Port of Discharge (POD) are required.');
            $this->redirect('/orders/' . $orderId);
            return;
        }

        $shipmentId = $this->shipmentModel->createShipment([
            'order_id' => (int)$orderId,
            'transport_mode' => $request->input('transport_mode', 'sea_fcl'),
            'carrier_name' => $carrierName,
            'vessel_name' => $request->input('vessel_name'),
            'voyage_number' => $request->input('voyage_number'),
            'container_number' => $request->input('container_number'),
            'seal_number' => $request->input('seal_number'),
            'booking_reference' => $request->input('booking_reference'),
            'tracking_number' => $request->input('tracking_number'),
            'port_of_loading' => $pol,
            'port_of_discharge' => $pod,
            'departure_date' => $request->input('departure_date'),
            'arrival_date' => $request->input('arrival_date'),
            'bill_of_lading_number' => $request->input('bill_of_lading_number'),
            'status' => 'booking_confirmed',
            'notes' => $request->input('notes')
        ]);

        // Automatically advance order status to 'in_transit' or 'ready_for_shipment' if needed
        $this->orderModel->updateStatus((int)$orderId, $companyId, 'in_transit');

        Session::flash('success', "Shipment record created! Reference: #{$shipmentId}");
        $this->redirect('/orders/' . $orderId);
    }

    /**
     * Advance shipment milestone
     */
    public function updateShipmentStatus(string $id, Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $shipment = $this->shipmentModel->findById((int)$id);

        if (!$shipment) {
            Session::flash('error', 'Shipment not found.');
            $this->redirect('/logistics');
            return;
        }

        $status = (string)$request->input('status');
        $allowed = ['booking_confirmed', 'cargo_received', 'loaded_on_board', 'in_transit', 'arrived_at_port', 'customs_cleared', 'delivered'];

        if (!in_array($status, $allowed, true)) {
            Session::flash('error', 'Invalid shipment status.');
            $this->redirect('/orders/' . $shipment['order_id']);
            return;
        }

        $this->shipmentModel->updateStatus((int)$id, $status, $request->input('actual_arrival_date'));

        if ($status === 'delivered') {
            $this->orderModel->updateStatus((int)$shipment['order_id'], $companyId, 'delivered');
        }

        Session::flash('success', "Shipment status updated to: " . str_replace('_', ' ', ucfirst($status)));
        $this->redirect('/orders/' . $shipment['order_id']);
    }

    /**
     * Store Quality Inspection report
     */
    public function storeInspection(string $orderId, Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $order = $this->orderModel->findById((int)$orderId, $companyId);

        if (!$order) {
            Session::flash('error', 'Order not found.');
            $this->redirect('/orders');
            return;
        }

        $inspectionDate = $request->input('inspection_date', date('Y-m-d'));
        $standard = $request->input('inspection_standard', 'AQL 2.5 General Level II');
        $result = $request->input('result', 'passed');
        $critical = max(0, (int)$request->input('critical_defects', 0));
        $major = max(0, (int)$request->input('major_defects', 0));
        $minor = max(0, (int)$request->input('minor_defects', 0));

        $inspectionId = $this->inspectionModel->createInspection([
            'order_id' => (int)$orderId,
            'company_id' => $companyId,
            'inspection_type' => $request->input('inspection_type', 'pre_shipment_psi'),
            'inspector_type' => $request->input('inspector_type', 'factory_internal'),
            'inspection_standard' => $standard,
            'inspection_date' => $inspectionDate,
            'sample_size' => max(1, (int)$request->input('sample_size', 125)),
            'critical_defects' => $critical,
            'major_defects' => $major,
            'minor_defects' => $minor,
            'result' => $result,
            'inspector_name' => $request->input('inspector_name'),
            'report_file_url' => $request->input('report_file_url'),
            'notes' => $request->input('notes')
        ]);

        // If passed, update order status to ready_for_shipment
        if ($result === 'passed') {
            $this->orderModel->updateStatus((int)$orderId, $companyId, 'ready_for_shipment');
        }

        Session::flash('success', "Quality Inspection #{$inspectionId} recorded with result: " . strtoupper($result));
        $this->redirect('/orders/' . $orderId);
    }

    /**
     * Public Container & B/L Tracking Tool
     */
    public function track(Request $request): void
    {
        $query = $request->query('q', '');
        $shipment = null;

        if (!empty($query)) {
            $shipment = $this->shipmentModel->findByContainerOrBl((string)$query);
        }

        $this->render('logistics/track', [
            'title' => 'Global Container & Bill of Lading (B/L) Tracking',
            'query' => $query,
            'shipment' => $shipment
        ], 'layouts/main');
    }
}
