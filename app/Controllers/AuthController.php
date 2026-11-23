<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\User;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class AuthController extends Controller
{
    private User $userModel;
    private Company $companyModel;
    private CompanyUser $companyUserModel;
    private AuditLog $auditLog;

    public function __construct()
    {
        $this->userModel = new User();
        $this->companyModel = new Company();
        $this->companyUserModel = new CompanyUser();
        $this->auditLog = new AuditLog();
    }

    public function showLogin(Request $request): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }

        $this->render('auth/login', [
            'title' => __('login') . ' | ' . __('app_name'),
        ], 'layouts/main');
    }

    public function login(Request $request): void
    {
        $email = $request->input('email');
        $password = $request->input('password');

        if (!$email || !$password) {
            Session::flash('error', __('login_invalid'));
            $this->redirect('/login');
        }

        $user = $this->userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            Session::flash('error', __('login_invalid'));
            $this->redirect('/login');
        }

        if ($user['status'] !== 'active') {
            Session::flash('error', 'Your account is suspended or inactive. Please contact support.');
            $this->redirect('/login');
        }

        Auth::login((int)$user['id']);

        $company = Auth::company();
        $this->auditLog->record(
            'auth.login',
            $company['id'] ?? null,
            (int)$user['id'],
            'users',
            (int)$user['id'],
            ['email' => $user['email']]
        );

        Session::flash('success', __('login_success', ['name' => $user['first_name']]));
        $this->redirect('/dashboard');
    }

    public function showRegister(Request $request): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }

        $this->render('auth/register', [
            'title' => __('register') . ' | ' . __('app_name'),
        ], 'layouts/main');
    }

    public function register(Request $request): void
    {
        $firstName = trim((string)$request->input('first_name'));
        $lastName = trim((string)$request->input('last_name'));
        $email = strtolower(trim((string)$request->input('email')));
        $password = (string)$request->input('password');
        $passwordConfirm = (string)$request->input('password_confirm');
        $companyName = trim((string)$request->input('company_name'));
        $companyType = (string)$request->input('company_type');
        $countryCode = strtoupper(trim((string)$request->input('country_code', 'TR')));
        $city = trim((string)$request->input('city', ''));

        // Validation
        if (!$firstName || !$lastName || !$email || !$password || !$companyName || !$companyType) {
            Session::flash('error', 'Please fill in all required fields.');
            $this->redirect('/register');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Please provide a valid corporate email address.');
            $this->redirect('/register');
        }

        if (strlen($password) < 8) {
            Session::flash('error', 'Password must be at least 8 characters long.');
            $this->redirect('/register');
        }

        if ($password !== $passwordConfirm) {
            Session::flash('error', 'Passwords do not match.');
            $this->redirect('/register');
        }

        if ($this->userModel->findByEmail($email)) {
            Session::flash('error', 'An account with this email address already exists.');
            $this->redirect('/register');
        }

        Database::beginTransaction();
        try {
            // 1. Create User
            $userId = $this->userModel->createWithPassword([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'status' => 'active',
                'email_verified_at' => date('Y-m-d H:i:s'),
            ], $password);

            // 2. Create Company
            $slug = $this->companyModel->createSlug($companyName);
            $companyId = $this->companyModel->create([
                'name' => $companyName,
                'slug' => $slug,
                'company_type' => $companyType,
                'country_code' => $countryCode ?: 'TR',
                'city' => $city,
                'verification_status' => 'pending',
                'status' => 'active',
            ]);

            // 3. Attach User as Company Owner (Multi-tenant relation)
            $this->companyUserModel->attachUser($companyId, $userId, 'owner', true);

            // 4. Record Audit Log
            $this->auditLog->record(
                'auth.registered',
                $companyId,
                $userId,
                'users',
                $userId,
                ['company' => $companyName, 'type' => $companyType]
            );

            Database::commit();

            Session::flash('success', __('register_success'));
            $this->redirect('/login');
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', 'Registration failed: ' . $e->getMessage());
            $this->redirect('/register');
        }
    }

    public function logout(Request $request): void
    {
        $userId = Auth::id();
        $companyId = Auth::companyId();

        if ($userId) {
            $this->auditLog->record('auth.logout', $companyId, $userId, 'users', $userId);
        }

        Auth::logout();
        Session::flash('info', 'You have been logged out.');
        $this->redirect('/login');
    }
}
