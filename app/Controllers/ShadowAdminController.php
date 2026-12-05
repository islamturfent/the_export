<?php

declare(strict_types=1);

namespace App\Controllers;

use Core\Controller;
use Core\I18n;
use Core\Request;
use Core\Session;
use Core\ShadowAuth;
use Core\ShadowConfig;

/**
 * Isolated Shadow Admin Control Panel Controller.
 * Zero database reads or writes for authentication, logging, or settings.
 */
class ShadowAdminController extends Controller
{
    public function showLogin(Request $request): void
    {
        if (ShadowAuth::check()) {
            $this->redirect('/shadow-admin');
            return;
        }

        $this->render('shadow/login', [
            'title' => 'System Control | THE EXPORT',
            'locked' => ShadowAuth::isLockedOut(),
            'lockRemaining' => ShadowAuth::lockoutRemainingSeconds(),
            'locale' => I18n::getLocale(),
        ], null);
    }

    public function login(Request $request): void
    {
        if (ShadowAuth::isLockedOut()) {
            $mins = (int)ceil(ShadowAuth::lockoutRemainingSeconds() / 60);
            Session::flash('error', I18n::getLocale() === 'tr'
                ? "Çok fazla hatalı giriş denemesi. Lütfen {$mins} dakika sonra tekrar deneyin."
                : "Too many failed login attempts. Please retry in {$mins} minute(s).");
            $this->redirect('/shadow-admin/login');
            return;
        }

        $username = trim((string)$request->input('username', ''));
        $password = (string)$request->input('password', '');

        if ($username === '' || $password === '') {
            Session::flash('error', I18n::getLocale() === 'tr'
                ? 'Kullanıcı adı ve şifre zorunludur.'
                : 'Username and password are required.');
            $this->redirect('/shadow-admin/login');
            return;
        }

        if (ShadowAuth::attempt($username, $password)) {
            $this->redirect('/shadow-admin');
            return;
        }

        Session::flash('error', I18n::getLocale() === 'tr'
            ? 'Geçersiz erişim bilgileri.'
            : 'Invalid credentials.');
        $this->redirect('/shadow-admin/login');
    }

    public function dashboard(Request $request): void
    {
        $modules = ShadowConfig::getAllModulesWithMeta();
        $activeCount = 0;
        foreach ($modules as $m) {
            if ($m['enabled']) {
                $activeCount++;
            }
        }

        $this->render('shadow/dashboard', [
            'title' => 'Shadow Control Panel | THE EXPORT',
            'shadowUser' => ShadowAuth::username(),
            'footerEnabled' => ShadowConfig::isFooterCreditEnabled(),
            'footerText' => ShadowConfig::getFooterCreditText(),
            'modules' => $modules,
            'activeModuleCount' => $activeCount,
            'totalModuleCount' => count($modules),
            'locale' => I18n::getLocale(),
        ], null);
    }

    public function updateFooter(Request $request): void
    {
        $enabled = $request->input('footer_enabled') === '1' || $request->input('footer_enabled') === 'on';
        $text = trim((string)$request->input('footer_text', 'developed by islamturfent@gmail.com'));
        if ($text === '') {
            $text = 'developed by islamturfent@gmail.com';
        }

        ShadowConfig::setFooterCredit($enabled, $text);

        Session::flash('success', I18n::getLocale() === 'tr'
            ? ($enabled ? 'Altbilgi (Footer) imzası AKTİF edildi ve güncellendi.' : 'Altbilgi (Footer) imzası PASİF (gizli) duruma alındı.')
            : ($enabled ? 'Footer credit is now ACTIVE and updated.' : 'Footer credit is now PASSIVE (hidden).'));
        $this->redirect('/shadow-admin');
    }

    public function toggleModule(Request $request): void
    {
        $moduleKey = trim((string)$request->input('module_key', ''));
        $enabled = $request->input('enabled') === '1';

        if (!array_key_exists($moduleKey, ShadowConfig::MODULE_DEFINITIONS)) {
            if ($request->isAjax()) {
                $this->json(['success' => false, 'error' => 'Unknown module'], 400);
                return;
            }
            Session::flash('error', 'Unknown module.');
            $this->redirect('/shadow-admin');
            return;
        }

        ShadowConfig::setModuleStatus($moduleKey, $enabled);

        if ($request->isAjax()) {
            $this->json([
                'success' => true,
                'module' => $moduleKey,
                'enabled' => $enabled,
            ]);
            return;
        }

        $meta = ShadowConfig::MODULE_DEFINITIONS[$moduleKey];
        $name = I18n::getLocale() === 'tr' ? $meta['name_tr'] : $meta['name_en'];

        Session::flash('success', I18n::getLocale() === 'tr'
            ? "{$name} modülü " . ($enabled ? 'AKTİF' : 'PASİF') . ' duruma getirildi.'
            : "{$name} module is now " . ($enabled ? 'ACTIVE' : 'PASSIVE') . '.');
        $this->redirect('/shadow-admin');
    }

    public function bulkModules(Request $request): void
    {
        $action = (string)$request->input('bulk_action', '');
        $states = [];

        if ($action === 'enable_all') {
            foreach (array_keys(ShadowConfig::MODULE_DEFINITIONS) as $key) {
                $states[$key] = true;
            }
            ShadowConfig::setBulkModules($states);
            Session::flash('success', I18n::getLocale() === 'tr'
                ? 'Tüm platform modülleri AKTİF edildi.'
                : 'All platform modules have been enabled.');
        } elseif ($action === 'disable_all') {
            foreach (array_keys(ShadowConfig::MODULE_DEFINITIONS) as $key) {
                $states[$key] = false;
            }
            ShadowConfig::setBulkModules($states);
            Session::flash('success', I18n::getLocale() === 'tr'
                ? 'Tüm opsiyonel modüller PASİF duruma alındı.'
                : 'All optional modules have been disabled.');
        }

        $this->redirect('/shadow-admin');
    }

    public function updateCredentials(Request $request): void
    {
        $currentPassword = (string)$request->input('current_password', '');
        $newUsername = trim((string)$request->input('username', ''));
        $newPassword = (string)$request->input('new_password', '');
        $confirmPassword = (string)$request->input('confirm_password', '');

        $creds = ShadowConfig::getAuthCredentials();
        if (!password_verify($currentPassword, $creds['password_hash'])) {
            Session::flash('error', I18n::getLocale() === 'tr'
                ? 'Mevcut şifre hatalı.'
                : 'Current password is incorrect.');
            $this->redirect('/shadow-admin');
            return;
        }

        if ($newUsername === '') {
            Session::flash('error', I18n::getLocale() === 'tr'
                ? 'Kullanıcı adı boş bırakılamaz.'
                : 'Username cannot be empty.');
            $this->redirect('/shadow-admin');
            return;
        }

        if ($newPassword !== '') {
            if (strlen($newPassword) < 8) {
                Session::flash('error', I18n::getLocale() === 'tr'
                    ? 'Yeni şifre en az 8 karakter olmalıdır.'
                    : 'New password must be at least 8 characters.');
                $this->redirect('/shadow-admin');
                return;
            }
            if ($newPassword !== $confirmPassword) {
                Session::flash('error', I18n::getLocale() === 'tr'
                    ? 'Yeni şifreler eşleşmiyor.'
                    : 'New passwords do not match.');
                $this->redirect('/shadow-admin');
                return;
            }
        }

        ShadowConfig::updateAuthCredentials($newUsername, $newPassword !== '' ? $newPassword : null);
        Session::set('_sys_shadow_user', $newUsername);

        Session::flash('success', I18n::getLocale() === 'tr'
            ? 'Shadow Admin erişim bilgileri güvenli dosya deposunda güncellendi (Veritabanına kayıt yapılmadı).'
            : 'Shadow Admin credentials updated in isolated file storage (Zero DB footprint).');
        $this->redirect('/shadow-admin');
    }

    public function logout(Request $request): void
    {
        ShadowAuth::logout();
        $this->redirect('/shadow-admin/login');
    }
}
