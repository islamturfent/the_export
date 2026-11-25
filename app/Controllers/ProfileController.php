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

        $updateData = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $phone,
        ];

        // Handle Profile Photo / Avatar Upload
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK && is_uploaded_file($_FILES['avatar']['tmp_name'])) {
            $tmp = $_FILES['avatar']['tmp_name'];
            $name = $_FILES['avatar']['name'];
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp);
            finfo_close($finfo);

            if (in_array($ext, $allowedExtensions, true) && in_array($mime, $allowedMimes, true)) {
                $dir = dirname(__DIR__, 2) . '/public/uploads/avatars/';
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }

                // Delete previous avatar if local
                $currentUser = $this->userModel->find($userId);
                if (!empty($currentUser['avatar_url']) && str_starts_with($currentUser['avatar_url'], '/uploads/avatars/')) {
                    $oldFile = dirname(__DIR__, 2) . '/public' . $currentUser['avatar_url'];
                    if (file_exists($oldFile) && is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }

                $safeFilename = 'avatar_' . $userId . '_' . bin2hex(random_bytes(6)) . '_' . time() . '.' . $ext;
                if (move_uploaded_file($tmp, $dir . $safeFilename)) {
                    $updateData['avatar_url'] = '/uploads/avatars/' . $safeFilename;
                }
            } else {
                Session::flash('error', 'Invalid avatar image format. Please upload JPG, PNG, or WEBP.');
                $this->redirect('/profile');
            }
        }

        $this->userModel->update($userId, $updateData);

        $this->auditLog->record('user.profile_updated', Auth::companyId(), $userId, 'users', $userId);

        Session::flash('success', 'Profile updated successfully.');
        $this->redirect('/profile');
    }

    public function deleteAvatar(Request $request): void
    {
        $userId = (int)Auth::id();
        $currentUser = $this->userModel->find($userId);

        if (!empty($currentUser['avatar_url']) && str_starts_with($currentUser['avatar_url'], '/uploads/avatars/')) {
            $oldFile = dirname(__DIR__, 2) . '/public' . $currentUser['avatar_url'];
            if (file_exists($oldFile) && is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        $this->userModel->update($userId, ['avatar_url' => null]);
        $this->auditLog->record('user.avatar_deleted', Auth::companyId(), $userId, 'users', $userId);

        Session::flash('success', 'Profile photo removed.');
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
