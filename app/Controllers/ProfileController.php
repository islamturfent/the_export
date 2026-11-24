<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AuditLog;
use App\Models\EmailVerification;
use App\Models\User;
use Core\Auth;
use Core\Controller;
use Core\Database;
use Core\Request;
use Core\Session;

class ProfileController extends Controller
{
    private User $userModel;
    private AuditLog $auditLog;
    private EmailVerification $emailVerificationModel;

    public function __construct()
    {
        $this->userModel = new User();
        $this->auditLog = new AuditLog();
        $this->emailVerificationModel = new EmailVerification();
    }

    public function index(Request $request): void
    {
        $user = Auth::user();
        $companies = Auth::userCompanies();

        $this->render('profile/index', [
            'title' => __('user_profile') . ' | ' . __('app_name'),
            'user' => $user,
            'companies' => $companies,
        ], 'layouts/app');
    }

    public function update(Request $request): void
    {
        $userId = (int)Auth::id();
        $firstName = trim((string)$request->input('first_name'));
        $lastName = trim((string)$request->input('last_name'));
        $phone = trim((string)$request->input('phone'));

        if (!$firstName || !$lastName) {
            Session::flash('error', 'First name and last name are required.');
            $this->redirect('/profile');
        }

        $this->userModel->update($userId, [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $phone,
        ]);

        $this->auditLog->record('user.profile_updated', Auth::companyId(), $userId, 'users', $userId);

        Session::flash('success', 'Profile updated successfully.');
        $this->redirect('/profile');
    }

    public function changePassword(Request $request): void
    {
        $userId = (int)Auth::id();
        $currentPassword = (string)$request->input('current_password');
        $newPassword = (string)$request->input('new_password');
        $confirmPassword = (string)$request->input('confirm_password');

        $user = $this->userModel->find($userId);
        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            Session::flash('error', 'Current password is incorrect.');
            $this->redirect('/profile');
        }

        if (strlen($newPassword) < 8) {
            Session::flash('error', 'New password must be at least 8 characters long.');
            $this->redirect('/profile');
        }

        if ($newPassword !== $confirmPassword) {
            Session::flash('error', 'New passwords do not match.');
            $this->redirect('/profile');
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        Database::query("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $userId]);

        $this->auditLog->record('user.password_changed', Auth::companyId(), $userId, 'users', $userId);

        Session::flash('success', 'Your password has been changed successfully.');
        $this->redirect('/profile');
    }

    public function requestEmailVerification(Request $request): void
    {
        $userId = (int)Auth::id();
        $token = $this->emailVerificationModel->createToken($userId);

        Session::flash('info', "Email verification link generated: " . url("/verify-email/{$token}"));
        $this->redirect('/profile');
    }
}
