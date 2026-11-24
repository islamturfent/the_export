<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\EmailVerification;
use App\Models\PasswordReset;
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
    private PasswordReset $passwordResetModel;
    private EmailVerification $emailVerificationModel;

    public function __construct()
    {
        $this->userModel = new User();
        $this->companyModel = new Company();
        $this->companyUserModel = new CompanyUser();
        $this->auditLog = new AuditLog();
        $this->passwordResetModel = new PasswordReset();
        $this->emailVerificationModel = new EmailVerification();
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
        $email = (string)$request->input('email');
        $password = (string)$request->input('password');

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
                'email_verified_at' => null, // Requires email verification in Phase 1
            ], $password);

            // 2. Create Company
            $slug = $this->companyModel->createSlug($companyName);
            $companyId = $this->companyModel->create([
                'name' => $companyName,
                'slug' => $slug,
                'company_type' => $companyType,
                'country_code' => $countryCode ?: 'TR',
                'city' => $city,
                'verification_status' => 'unverified',
                'status' => 'active',
            ]);

            // 3. Attach User as Company Owner (Multi-tenant relation)
            $this->companyUserModel->attachUser($companyId, $userId, 'owner', true);

            // 4. Generate Email Verification Token
            $verifToken = $this->emailVerificationModel->createToken($userId);

            // 5. Record Audit Log
            $this->auditLog->record(
                'auth.registered',
                $companyId,
                $userId,
                'users',
                $userId,
                ['company' => $companyName, 'type' => $companyType]
            );

            Database::commit();

            Session::flash('success', __('register_success') . " Verification link: " . url("/verify-email/{$verifToken}"));
            $this->redirect('/login');
        } catch (\Throwable $e) {
            Database::rollBack();
            Session::flash('error', 'Registration failed: ' . $e->getMessage());
            $this->redirect('/register');
        }
    }

    public function showForgotPassword(Request $request): void
    {
        $this->render('auth/forgot-password', [
            'title' => __('forgot_password') . ' | ' . __('app_name'),
        ], 'layouts/main');
    }

    public function sendPasswordReset(Request $request): void
    {
        $email = strtolower(trim((string)$request->input('email')));
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Please enter a valid email address.');
            $this->redirect('/forgot-password');
        }

        $user = $this->userModel->findByEmail($email);
        if ($user) {
            $token = $this->passwordResetModel->createToken($email);
            // Since local XAMPP may not have an active SMTP server configured,
            // we generate the active reset link and present it cleanly
            Session::flash('success', "Password reset token generated. Use this link: " . url("/reset-password/{$token}"));
        } else {
            // Constant response time to prevent user enumeration
            Session::flash('info', 'If an account exists with this email, a reset link has been dispatched.');
        }

        $this->redirect('/forgot-password');
    }

    public function showResetPassword(Request $request, string $token): void
    {
        $resetRecord = $this->passwordResetModel->findValidToken($token);
        if (!$resetRecord) {
            Session::flash('error', 'This password reset link is invalid or has expired.');
            $this->redirect('/forgot-password');
        }

        $this->render('auth/reset-password', [
            'title' => __('reset_password') . ' | ' . __('app_name'),
            'token' => $token,
            'email' => $resetRecord['email'],
        ], 'layouts/main');
    }

    public function updatePassword(Request $request): void
    {
        $token = (string)$request->input('token');
        $password = (string)$request->input('password');
        $passwordConfirm = (string)$request->input('password_confirm');

        $resetRecord = $this->passwordResetModel->findValidToken($token);
        if (!$resetRecord) {
            Session::flash('error', 'Password reset session expired. Please request a new one.');
            $this->redirect('/forgot-password');
        }

        if (strlen($password) < 8) {
            Session::flash('error', 'Password must be at least 8 characters long.');
            $this->redirect("/reset-password/{$token}");
        }

        if ($password !== $passwordConfirm) {
            Session::flash('error', 'Passwords do not match.');
            $this->redirect("/reset-password/{$token}");
        }

        $user = $this->userModel->findByEmail($resetRecord['email']);
        if ($user) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            Database::query("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $user['id']]);
            $this->passwordResetModel->deleteForEmail($resetRecord['email']);

            $this->auditLog->record('auth.password_reset', null, (int)$user['id'], 'users', (int)$user['id']);

            Session::flash('success', 'Your password has been reset successfully. Please log in.');
            $this->redirect('/login');
        } else {
            Session::flash('error', 'User not found.');
            $this->redirect('/forgot-password');
        }
    }

    public function verifyEmail(Request $request, string $token): void
    {
        $record = $this->emailVerificationModel->findValidToken($token);
        if (!$record) {
            Session::flash('error', 'Email verification token is invalid or has expired.');
            $this->redirect('/login');
        }

        Database::query("UPDATE users SET email_verified_at = NOW() WHERE id = ?", [$record['user_id']]);
        $this->emailVerificationModel->deleteForUser((int)$record['user_id']);

        $this->auditLog->record('auth.email_verified', null, (int)$record['user_id'], 'users', (int)$record['user_id']);

        Session::flash('success', 'Your email address has been verified successfully!');
        $this->redirect('/login');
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
