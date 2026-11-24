<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Quotation;
use App\Models\Rfq;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class RfqController extends Controller
{
    private Rfq $rfqModel;
    private Category $categoryModel;
    private Quotation $quotationModel;
    private Notification $notificationModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->rfqModel = new Rfq();
        $this->categoryModel = new Category();
        $this->quotationModel = new Quotation();
        $this->notificationModel = new Notification();
        $this->auditLog = new AuditLog();
    }

    public function pool(Request $request): void
    {
        $filters = [
            'q' => $request->input('q'),
            'category_id' => $request->input('category_id'),
            'incoterm' => $request->input('incoterm'),
        ];

        $rfqs = $this->rfqModel->getOpenPool($filters);
        $categories = $this->categoryModel->getAllWithHierarchy();

        $this->render('rfq/pool', [
            'title' => 'Open RFQ Sourcing Hub | ' . __('app_name'),
            'rfqs' => $rfqs,
            'categories' => $categories,
            'filters' => $filters,
            'totalCount' => count($rfqs),
        ], 'layouts/main');
    }

    public function create(Request $request): void
    {
        $categories = $this->categoryModel->getAllWithHierarchy();

        $this->render('rfq/create', [
            'title' => 'Post a Request for Quotation (RFQ) | ' . __('app_name'),
            'categories' => $categories,
        ], 'layouts/app');
    }

    public function store(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $userId = (int)Auth::id();

        $title = trim((string)$request->input('title'));
        $categoryId = (int)$request->input('category_id');
        $quantity = (float)$request->input('quantity', 0);
        $quantityUnit = trim((string)$request->input('quantity_unit', 'pieces'));
        $targetPrice = (float)$request->input('target_unit_price', 0);
        $currency = strtoupper(trim((string)$request->input('currency', 'USD')));
        $incoterm = strtoupper(trim((string)$request->input('incoterm', 'FOB')));
        $destCountry = strtoupper(trim((string)$request->input('destination_country', 'DE')));
        $destCity = trim((string)$request->input('destination_city', ''));
        $deadline = $request->input('delivery_deadline') ?: null;
        $specs = trim((string)$request->input('technical_specifications'));
        $isConfidential = (int)(bool)$request->input('is_confidential', 0);
        $expiresAt = $request->input('expires_at') ?: date('Y-m-d', time() + (30 * 86400));

        if (!$title || !$categoryId || $quantity <= 0 || !$specs) {
            Session::flash('error', 'Please fill in required fields (Title, Category, Quantity, Technical Specifications).');
            $this->redirect('/rfq/create');
        }

        $slug = $this->rfqModel->createSlug($title);

        $rfqId = $this->rfqModel->create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'category_id' => $categoryId,
            'title' => $title,
            'slug' => $slug,
            'quantity' => $quantity,
            'quantity_unit' => $quantityUnit,
            'target_unit_price' => $targetPrice > 0 ? $targetPrice : null,
            'currency' => $currency,
            'incoterm' => $incoterm,
            'destination_country' => $destCountry,
            'destination_city' => $destCity,
            'delivery_deadline' => $deadline,
            'technical_specifications' => $specs,
            'is_confidential' => $isConfidential,
            'access_type' => 'public_pool',
            'status' => 'published',
            'expires_at' => $expiresAt,
        ]);

        $this->auditLog->record('rfq.created', $companyId, $userId, 'rfqs', $rfqId, ['title' => $title]);

        Session::flash('success', "RFQ '{$title}' published to open sourcing pool.");
        $this->redirect('/rfq/' . $slug);
    }

    public function show(Request $request, string $slug): void
    {
        $rfq = $this->rfqModel->findBySlugWithQuotes($slug);
        if (!$rfq) {
            Session::flash('error', 'RFQ not found or has expired.');
            $this->redirect('/rfq');
        }

        // Increment view count
        Database::query("UPDATE rfqs SET view_count = view_count + 1 WHERE id = ?", [$rfq['id']]);

        $currentCompanyId = Auth::companyId();
        $isBuyer = ($currentCompanyId && (int)$rfq['company_id'] === (int)$currentCompanyId);

        // Check if current supplier has already submitted a quotation
        $myQuote = null;
        if ($currentCompanyId && !$isBuyer) {
            $myQuote = Database::fetchOne(
                "SELECT * FROM quotations WHERE rfq_id = ? AND supplier_company_id = ? ORDER BY id DESC LIMIT 1",
                [$rfq['id'], $currentCompanyId]
            );
        }

        $this->render('rfq/show', [
            'title' => $rfq['title'] . ' | RFQ Hub',
            'rfq' => $rfq,
            'isBuyer' => $isBuyer,
            'myQuote' => $myQuote,
            'isLoggedIn' => Auth::check(),
        ], Auth::check() ? 'layouts/app' : 'layouts/main');
    }

    public function myRfqs(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $rfqs = $this->rfqModel->getForCompany($companyId);

        $this->render('rfq/my_rfqs', [
            'title' => 'My Posted RFQs | ' . __('app_name'),
            'rfqs' => $rfqs,
        ], 'layouts/app');
    }

    public function compareQuotes(Request $request, int $rfqId): void
    {
        $companyId = (int)Auth::companyId();
        $rfq = $this->rfqModel->find($rfqId);

        if (!$rfq || (int)$rfq['company_id'] !== $companyId) {
            Session::flash('error', 'Access denied.');
            $this->redirect('/my-rfqs');
        }

        $detailedRfq = $this->rfqModel->findBySlugWithQuotes($rfq['slug']);

        $this->render('rfq/compare_quotes', [
            'title' => 'Compare Quotations | ' . $rfq['title'],
            'rfq' => $detailedRfq,
            'quotations' => $detailedRfq['quotations'],
        ], 'layouts/app');
    }
}
