<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AgencyAgreement;
use App\Models\Notification;
use App\Models\RepresentativePayout;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class RepresentativeController extends Controller
{
    private AgencyAgreement $agreementModel;
    private RepresentativePayout $payoutModel;

    public function __construct()
    {
        $this->agreementModel = new AgencyAgreement();
        $this->payoutModel = new RepresentativePayout();
    }

    public function directory(Request $request): void
    {
        $q = trim((string)$request->input('q', ''));
        $country = trim((string)$request->input('country', ''));
        $partnerType = trim((string)$request->input('type', ''));

        $clauses = [
            "c.status = 'active'",
            "(c.company_type IN ('agent_representative', 'distributor', 'trading_company') OR c.secondary_types LIKE '%agent_representative%' OR c.secondary_types LIKE '%distributor%')"
        ];
        $params = [];

        if (!empty($q)) {
            $clauses[] = "(c.name LIKE ? OR c.city LIKE ? OR c.address LIKE ?)";
            $searchTerm = '%' . $q . '%';
            array_push($params, $searchTerm, $searchTerm, $searchTerm);
        }

        if (!empty($country)) {
            $clauses[] = "c.country_code = ?";
            $params[] = strtoupper($country);
        }

        if (!empty($partnerType)) {
            $clauses[] = "(c.company_type = ? OR c.secondary_types LIKE ?)";
            $params[] = $partnerType;
            $params[] = '%' . $partnerType . '%';
        }

        $whereSql = implode(' AND ', $clauses);
        $sql = "SELECT c.*,
                       (SELECT COUNT(*) FROM agency_agreements aa WHERE aa.representative_company_id = c.id AND aa.status = 'active') as active_representations_count
                FROM companies c
                WHERE {$whereSql}
                ORDER BY c.verification_status = 'verified' DESC, c.id DESC";

        $partners = Database::fetchAll($sql, $params);
        $activeCompany = Auth::company();

        $layout = $activeCompany ? 'layouts/app' : 'layouts/main';
        $this->render('representative/directory', [
            'title' => 'Distributor, Agent & Regional Partner Directory - THE EXPORT',
            'partners' => $partners,
            'filters' => [
                'q' => $q,
                'country' => $country,
                'type' => $partnerType
            ],
            'activeCompany' => $activeCompany
        ], $layout);
    }

    public function agreements(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $agreements = $this->agreementModel->getByCompany((int)$company['id']);
        $metrics = $this->payoutModel->calculateMetrics((int)$company['id']);

        $this->render('representative/agreements', [
            'title' => 'Commercial Agency & Representation Agreements - THE EXPORT',
            'agreements' => $agreements,
            'metrics' => $metrics,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function createAgreement(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $targetRepId = (int)$request->input('rep_id', 0);
        $targetProducerId = (int)$request->input('producer_id', 0);

        // Pre-fetch candidate partner companies
        $candidateReps = Database::fetchAll("
            SELECT id, name, country_code, city, company_type
            FROM companies
            WHERE id != ? AND status = 'active'
              AND (company_type IN ('agent_representative', 'distributor', 'trading_company') OR secondary_types LIKE '%agent_representative%' OR secondary_types LIKE '%distributor%')
            ORDER BY name ASC
        ", [(int)$company['id']]);

        $candidateProducers = Database::fetchAll("
            SELECT id, name, country_code, city, company_type
            FROM companies
            WHERE id != ? AND status = 'active'
              AND company_type IN ('manufacturer', 'supplier')
            ORDER BY name ASC
        ", [(int)$company['id']]);

        $this->render('representative/agreement_create', [
            'title' => 'Draft Representation Agreement - THE EXPORT',
            'candidateReps' => $candidateReps,
            'candidateProducers' => $candidateProducers,
            'targetRepId' => $targetRepId,
            'targetProducerId' => $targetProducerId,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function storeAgreement(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $producerCompanyId = (int)$request->input('producer_company_id');
        $repCompanyId = (int)$request->input('representative_company_id');

        // Validation of parties
        if ($producerCompanyId <= 0 || $repCompanyId <= 0 || $producerCompanyId === $repCompanyId) {
            Session::flash('error', 'Valid producer and representative companies must be specified.');
            $this->redirect('/network/agreements/create');
            return;
        }

        $agreementType = (string)$request->input('agreement_type', 'non_exclusive');
        $rawCountries = (string)$request->input('authorized_countries', 'DE');
        $countriesList = array_values(array_filter(array_map('trim', explode(',', strtoupper($rawCountries)))));
        if (empty($countriesList)) {
            $countriesList = ['DE'];
        }

        $commissionRate = (float)$request->input('commission_rate', 5.00);
        $startDate = (string)$request->input('start_date', date('Y-m-d'));
        $endDate = (string)$request->input('end_date', date('Y-m-d', strtotime('+1 year')));
        $authorizedSectors = trim((string)$request->input('authorized_sectors', 'All Products & Categories'));
        $terms = trim((string)$request->input('terms_conditions', ''));
        $contractUrl = trim((string)$request->input('contract_document_url', ''));

        $agreementId = $this->agreementModel->createAgreement([
            'producer_company_id' => $producerCompanyId,
            'representative_company_id' => $repCompanyId,
            'agreement_type' => $agreementType,
            'authorized_countries' => $countriesList,
            'authorized_sectors' => $authorizedSectors ?: null,
            'commission_type' => 'percentage',
            'commission_rate' => $commissionRate,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'active',
            'contract_document_url' => $contractUrl ?: null,
            'terms_conditions' => $terms ?: null
        ]);

        // Notify counterpart
        $counterpartId = ((int)$company['id'] === $producerCompanyId) ? $repCompanyId : $producerCompanyId;
        $counterpartUsers = Database::fetchAll("SELECT user_id FROM company_users WHERE company_id = ?", [$counterpartId]);
        $notificationModel = new Notification();
        foreach ($counterpartUsers as $cu) {
            $notificationModel->send(
                (int)$cu['user_id'],
                $counterpartId,
                'New Agency Representation Agreement',
                "Representation agreement #{$agreementId} established with " . $company['name'],
                '/network/agreements'
            );
        }

        Session::flash('success', "Commercial representation agreement #{$agreementId} successfully created and active.");
        $this->redirect('/network/agreements');
    }

    public function respondAgreement(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $status = (string)$request->input('status');
        $this->agreementModel->updateStatus($id, (int)$company['id'], $status);

        Session::flash('success', "Agreement status updated to {$status}.");
        $this->redirect('/network/agreements');
    }

    public function commissions(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $payouts = $this->payoutModel->getByCompany((int)$company['id']);
        $metrics = $this->payoutModel->calculateMetrics((int)$company['id']);
        $agreements = $this->agreementModel->getByCompany((int)$company['id']);

        $this->render('representative/commissions', [
            'title' => 'Representative Commission Ledger & Payouts - THE EXPORT',
            'payouts' => $payouts,
            'metrics' => $metrics,
            'agreements' => $agreements,
            'activeCompany' => $company
        ], 'layouts/app');
    }

    public function storePayout(Request $request): void
    {
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $agreementId = (int)$request->input('agreement_id');
        $agreement = $this->agreementModel->findById($agreementId, (int)$company['id']);
        if (!$agreement) {
            Session::flash('error', 'Valid representation agreement required.');
            $this->redirect('/network/commissions');
            return;
        }

        $orderRef = trim((string)$request->input('order_reference'));
        $dealAmount = (float)$request->input('deal_amount', 0);
        $rate = (float)$agreement['commission_rate'];
        $commissionAmount = $request->input('commission_amount') ? (float)$request->input('commission_amount') : round(($dealAmount * $rate) / 100, 2);
        $notes = trim((string)$request->input('notes', ''));

        if (empty($orderRef) || $dealAmount <= 0) {
            Session::flash('error', 'Order reference and positive deal amount required.');
            $this->redirect('/network/commissions');
            return;
        }

        $this->payoutModel->createPayout([
            'agreement_id' => $agreementId,
            'producer_company_id' => (int)$agreement['producer_company_id'],
            'representative_company_id' => (int)$agreement['representative_company_id'],
            'order_reference' => $orderRef,
            'deal_amount' => $dealAmount,
            'commission_amount' => $commissionAmount,
            'currency' => 'USD',
            'status' => 'approved',
            'payment_date' => date('Y-m-d', time() + 30 * 86400),
            'notes' => $notes ?: null
        ]);

        Session::flash('success', "Commission claim for order {$orderRef} recorded successfully ($" . number_format($commissionAmount, 2) . ").");
        $this->redirect('/network/commissions');
    }

    public function updatePayoutStatus(Request $request, string|int $id): void
    {
        $id = (int)$id;
        $company = Auth::company();
        if (!$company) {
            $this->redirect('/dashboard');
            return;
        }

        $status = (string)$request->input('status');
        $paymentDate = ($status === 'paid') ? date('Y-m-d') : null;

        $this->payoutModel->updateStatus($id, (int)$company['id'], $status, $paymentDate);
        Session::flash('success', "Commission payout status updated to {$status}.");

        $this->redirect('/network/commissions');
    }
}
