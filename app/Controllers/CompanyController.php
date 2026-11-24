<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyClaim;
use App\Models\CompanyInvitation;
use App\Models\CompanyUser;
use App\Models\CompanyVerification;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class CompanyController extends Controller
{
    private Company $companyModel;
    private CompanyUser $companyUserModel;
    private CompanyInvitation $invitationModel;
    private CompanyVerification $verificationModel;
    private CompanyClaim $claimModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->companyModel = new Company();
        $this->companyUserModel = new CompanyUser();
        $this->invitationModel = new CompanyInvitation();
        $this->verificationModel = new CompanyVerification();
        $this->claimModel = new CompanyClaim();
        $this->auditLog = new AuditLog();
    }

    public function create(Request $request): void
    {
        $this->render('companies/create', [
            'title' => __('create_company') . ' | ' . __('app_name'),
        ], 'layouts/app');
    }

    public function store(Request $request): void
    {
        $name = trim((string)$request->input('name'));
        $companyType = (string)$request->input('company_type');
        $secondaryTypes = (array)$request->input('secondary_types', []);
        $countryCode = strtoupper(trim((string)$request->input('country_code', 'TR')));
        $city = trim((string)$request->input('city', ''));
        $address = trim((string)$request->input('address', ''));
        $taxNumber = trim((string)$request->input('tax_number', ''));
        $website = trim((string)$request->input('website', ''));

        if (!$name || !$companyType) {
            Session::flash('error', 'Company name and primary type are required.');
            $this->redirect('/companies/create');
        }

        // Duplicate Check: Check tax number or name
        if (!empty($taxNumber)) {
            $existingTax = $this->companyModel->findByTaxNumber($taxNumber);
            if ($existingTax) {
                Session::flash('error', "A company with Tax ID '{$taxNumber}' is already registered as '{$existingTax['name']}'. If this is your business, you can claim ownership.");
                $this->redirect("/companies/claim/{$existingTax['slug']}");
            }
        }

        $duplicates = $this->companyModel->findDuplicates($name, $taxNumber, $website);
        if (!empty($duplicates) && !$request->input('ignore_duplicate_warning')) {
            Session::flash('info', "Potential matching companies found in directory. Review below or proceed if you are establishing a new entity.");
            $this->render('companies/create', [
                'title' => __('create_company'),
                'duplicates' => $duplicates,
                'formData' => $request->all(),
            ], 'layouts/app');
            return;
        }

        Database::beginTransaction();
        try {
            $slug = $this->companyModel->createSlug($name);
            $companyId = $this->companyModel->create([
                'name' => $name,
                'slug' => $slug,
                'company_type' => $companyType,
                'secondary_types' => !empty($secondaryTypes) ? json_encode(array_values($secondaryTypes)) : null,
                'country_code' => $countryCode,
                'city' => $city,
                'address' => $address,
                'tax_number' => $taxNumber,
                'website' => $website,
                'verification_status' => 'unverified',
                'status' => 'active',
            ]);

            $userId = (int)Auth::id();
            $this->companyUserModel->attachUser($companyId, $userId, 'owner', false);
            Auth::switchCompany($companyId);

            $this->auditLog->record(
                'company.created',
                $companyId,
                $userId,
                'companies',
                $companyId,
                ['name' => $name, 'type' => $companyType]
            );

            Database::commit();

            Session::flash('success', "Company '{$name}' created and set as your active workspace.");
            $this->redirect('/dashboard');
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', 'Failed to create company: ' . $e->getMessage());
            $this->redirect('/companies/create');
        }
    }

    public function settings(Request $request): void
    {
        if (!Auth::isAdmin()) {
            Session::flash('error', 'Only company owners or administrators can manage company settings.');
            $this->redirect('/dashboard');
        }

        $company = $this->companyModel->find((int)Auth::companyId());
        $secondary = $company['secondary_types'] ? json_decode($company['secondary_types'], true) : [];

        $this->render('companies/settings', [
            'title' => 'Company Settings | ' . $company['name'],
            'company' => $company,
            'secondary' => is_array($secondary) ? $secondary : [],
        ], 'layouts/app');
    }

    public function updateSettings(Request $request): void
    {
        if (!Auth::isAdmin()) {
            Session::flash('error', 'Unauthorized.');
            $this->redirect('/dashboard');
        }

        $companyId = (int)Auth::companyId();
        $name = trim((string)$request->input('name'));
        $companyType = (string)$request->input('company_type');
        $secondaryTypes = (array)$request->input('secondary_types', []);
        $countryCode = strtoupper(trim((string)$request->input('country_code')));
        $city = trim((string)$request->input('city'));
        $address = trim((string)$request->input('address'));
        $taxNumber = trim((string)$request->input('tax_number'));
        $website = trim((string)$request->input('website'));

        if (!$name || !$companyType) {
            Session::flash('error', 'Company name and primary type cannot be empty.');
            $this->redirect('/companies/settings');
        }

        $this->companyModel->update($companyId, [
            'name' => $name,
            'company_type' => $companyType,
            'secondary_types' => !empty($secondaryTypes) ? json_encode(array_values($secondaryTypes)) : null,
            'country_code' => $countryCode,
            'city' => $city,
            'address' => $address,
            'tax_number' => $taxNumber,
            'website' => $website,
        ]);

        $this->auditLog->record('company.updated', $companyId, Auth::id(), 'companies', $companyId);

        Session::flash('success', 'Company details updated successfully.');
        $this->redirect('/companies/settings');
    }

    public function members(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $members = $this->companyModel->getMembers($companyId);
        $pendingInvites = $this->invitationModel->getPendingForCompany($companyId);

        $this->render('companies/members', [
            'title' => 'Team & Roles | ' . __('app_name'),
            'members' => $members,
            'pendingInvites' => $pendingInvites,
            'isOwner' => Auth::isOwner(),
            'isAdmin' => Auth::isAdmin(),
        ], 'layouts/app');
    }

    public function invite(Request $request): void
    {
        if (!Auth::isAdmin()) {
            Session::flash('error', 'Only owners and administrators can invite team members.');
            $this->redirect('/companies/members');
        }

        $companyId = (int)Auth::companyId();
        $email = strtolower(trim((string)$request->input('email')));
        $role = (string)$request->input('role', 'member');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Please provide a valid corporate email.');
            $this->redirect('/companies/members');
        }

        $token = $this->invitationModel->createInvitation($companyId, (int)Auth::id(), $email, $role);

        $this->auditLog->record(
            'company.member_invited',
            $companyId,
            Auth::id(),
            'company_invitations',
            null,
            ['email' => $email, 'role' => $role]
        );

        Session::flash('success', "Invitation issued for {$email}. Shareable link: " . url("/accept-invite/{$token}"));
        $this->redirect('/companies/members');
    }

    public function cancelInvite(Request $request): void
    {
        if (!Auth::isAdmin()) {
            Session::flash('error', 'Unauthorized');
            $this->redirect('/companies/members');
        }

        $inviteId = (int)$request->input('invite_id');
        $this->invitationModel->cancel($inviteId, (int)Auth::companyId());

        Session::flash('info', 'Invitation cancelled.');
        $this->redirect('/companies/members');
    }

    public function updateMemberRole(Request $request): void
    {
        if (!Auth::isOwner()) {
            Session::flash('error', 'Only the company owner can modify assigned roles.');
            $this->redirect('/companies/members');
        }

        $companyId = (int)Auth::companyId();
        $userId = (int)$request->input('user_id');
        $newRole = (string)$request->input('role');

        if ($userId === (int)Auth::id()) {
            Session::flash('error', 'You cannot change your own owner role.');
            $this->redirect('/companies/members');
        }

        $validRoles = ['admin', 'manager', 'member', 'procurement', 'sales', 'representative'];
        if (!in_array($newRole, $validRoles, true)) {
            Session::flash('error', 'Invalid role selected.');
            $this->redirect('/companies/members');
        }

        $this->companyModel->updateMemberRole($companyId, $userId, $newRole);
        $this->auditLog->record(
            'company.role_updated',
            $companyId,
            Auth::id(),
            'company_users',
            $userId,
            ['new_role' => $newRole]
        );

        Session::flash('success', 'Member role updated successfully.');
        $this->redirect('/companies/members');
    }

    public function removeMember(Request $request): void
    {
        if (!Auth::isOwner()) {
            Session::flash('error', 'Only the company owner can remove members.');
            $this->redirect('/companies/members');
        }

        $companyId = (int)Auth::companyId();
        $userId = (int)$request->input('user_id');

        if ($userId === (int)Auth::id()) {
            Session::flash('error', 'You cannot remove yourself from your own company.');
            $this->redirect('/companies/members');
        }

        $this->companyModel->removeMember($companyId, $userId);
        $this->auditLog->record('company.member_removed', $companyId, Auth::id(), 'company_users', $userId);

        Session::flash('info', 'Member removed from company workspace.');
        $this->redirect('/companies/members');
    }

    public function acceptInvite(Request $request, string $token): void
    {
        $invite = $this->invitationModel->findPendingByToken($token);
        if (!$invite) {
            Session::flash('error', 'This invitation is invalid or has expired.');
            $this->redirect('/login');
        }

        $this->render('companies/accept-invite', [
            'title' => 'Accept Invitation | ' . __('app_name'),
            'invite' => $invite,
            'token' => $token,
            'authUser' => Auth::user(),
        ], 'layouts/main');
    }

    public function processAcceptInvite(Request $request): void
    {
        $token = (string)$request->input('token');
        $invite = $this->invitationModel->findPendingByToken($token);

        if (!$invite) {
            Session::flash('error', 'Invitation expired or already used.');
            $this->redirect('/login');
        }

        if (!Auth::check()) {
            Session::flash('info', 'Please log in or register with email ' . $invite['email'] . ' to accept this invitation.');
            $this->redirect('/login');
        }

        $user = Auth::user();
        $companyId = (int)$invite['company_id'];
        $role = $invite['role'];

        // Attach user to company if not already
        $existing = $this->companyUserModel->findMembership($companyId, (int)$user['id']);
        if (!$existing) {
            $this->companyUserModel->attachUser($companyId, (int)$user['id'], $role, false);
        }

        $this->invitationModel->markAccepted((int)$invite['id']);
        Auth::switchCompany($companyId);

        $this->auditLog->record('company.invitation_accepted', $companyId, (int)$user['id'], 'companies', $companyId);

        Session::flash('success', "Welcome to {$invite['company_name']}! You are now a team {$role}.");
        $this->redirect('/dashboard');
    }

    public function verification(Request $request): void
    {
        $companyId = (int)Auth::companyId();
        $company = $this->companyModel->find($companyId);
        $latestApplication = $this->verificationModel->getLatestForCompany($companyId);

        $this->render('companies/verification', [
            'title' => 'Company Verification | ' . __('app_name'),
            'company' => $company,
            'application' => $latestApplication,
            'isAdmin' => Auth::isAdmin(),
        ], 'layouts/app');
    }

    public function submitVerification(Request $request): void
    {
        if (!Auth::isAdmin()) {
            Session::flash('error', 'Only owners and administrators can submit verification.');
            $this->redirect('/companies/verification');
        }

        $companyId = (int)Auth::companyId();
        $registryNo = trim((string)$request->input('trade_registry_no'));
        $taxOffice = trim((string)$request->input('tax_office'));
        $notes = trim((string)$request->input('notes'));

        if (!$registryNo) {
            Session::flash('error', 'Trade Registry Number is required for verification.');
            $this->redirect('/companies/verification');
        }

        $this->verificationModel->submitApplication($companyId, (int)Auth::id(), $registryNo, $taxOffice, null, $notes);
        $this->companyModel->update($companyId, ['verification_status' => 'pending']);

        $this->auditLog->record('company.verification_submitted', $companyId, Auth::id(), 'company_verifications');

        Session::flash('success', 'Verification application submitted successfully. Verification team will review within 24-48 hours.');
        $this->redirect('/companies/verification');
    }

    public function claim(Request $request, string $slug): void
    {
        $company = $this->companyModel->findBySlug($slug);
        if (!$company) {
            Session::flash('error', 'Company not found.');
            $this->redirect('/companies/create');
        }

        $this->render('companies/claim', [
            'title' => 'Claim Company Profile | ' . $company['name'],
            'company' => $company,
        ], 'layouts/app');
    }

    public function submitClaim(Request $request): void
    {
        $companyId = (int)$request->input('company_id');
        $reason = trim((string)$request->input('claim_reason'));

        if (!$companyId || !$reason) {
            Session::flash('error', 'Please explain your relationship and claim details.');
            $this->redirect('/companies/create');
        }

        $this->claimModel->submitClaim($companyId, (int)Auth::id(), $reason, null);
        $this->auditLog->record('company.claim_submitted', $companyId, Auth::id(), 'company_claims');

        Session::flash('success', 'Ownership claim submitted. Platform administration will verify and contact your corporate email.');
        $this->redirect('/dashboard');
    }
}
