<?php

use Core\Auth;
use Core\I18n;
use Core\Seo;
use App\Models\CurrencyConverter;

$currentLocale = I18n::getLocale();
$userCurrency = CurrencyConverter::getUserCurrency();
$authUser = Auth::user();
$authCompany = Auth::company();
?>
<!DOCTYPE html>
<html lang="<?= e($currentLocale) ?>" dir="<?= $currentLocale === 'ar' ? 'rtl' : 'ltr' ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="theme-color" content="#0c2340">
    <link rel="manifest" href="<?= url('/manifest.json') ?>">
    <link rel="apple-touch-icon" href="<?= asset('icons/icon-192.svg') ?>">
    <?= Seo::renderHead(['title' => $title ?? __('app_name')]) ?>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>

    <!-- Header / Navbar -->
    <header class="navbar">
        <div class="container">
            <a href="<?= url('/') ?>" class="brand-logo">
                <span>THE EXPORT</span>
                <span class="brand-badge" style="background: #f68b1f; color: #fff;">B2B</span>
            </a>

            <ul class="nav-links">
                <li><a href="<?= url('/') ?>" class="nav-link"><?= __('nav_home') ?></a></li>
                <?php if (module_enabled('marketplace')): ?>
                    <li><a href="<?= url('/marketplace') ?>" class="nav-link"><?= __('nav_marketplace') ?></a></li>
                <?php endif; ?>
                <?php if (module_enabled('rfq')): ?>
                    <li><a href="<?= url('/rfq') ?>" class="nav-link"><?= __('nav_rfq') ?></a></li>
                <?php endif; ?>
                <?php if (module_enabled('expo')): ?>
                    <li><a href="<?= url('/expo') ?>" class="nav-link" style="color: #f68b1f; font-weight: 600;"><?= __('nav_expo') ?></a></li>
                <?php endif; ?>
                <?php if (module_enabled('network')): ?>
                    <li><a href="<?= url('/network/partners') ?>" class="nav-link"><?= __('nav_partners') ?></a></li>
                <?php endif; ?>
                <?php if (module_enabled('logistics')): ?>
                    <li><a href="<?= url('/track') ?>" class="nav-link"><?= __('nav_track_freight') ?></a></li>
                <?php endif; ?>
            </ul>

            <div class="nav-actions">
                <!-- Currency Switcher Dropdown -->
                <div style="display: inline-flex; align-items: center;">
                    <select onchange="window.location.href=this.value" aria-label="Operating Currency" style="background: rgba(255,255,255,0.08); color: #ffffff; border: 1px solid rgba(255,255,255,0.25); font-weight: 600; padding: 5px 8px; border-radius: 6px; font-size: 0.8rem; cursor: pointer;">
                        <?php foreach (['USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)', 'TRY' => 'TRY (₺)'] as $currCode => $currLabel): ?>
                            <option value="<?= url('/currency/' . $currCode . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/')) ?>" <?= $userCurrency === $currCode ? 'selected' : '' ?>style="background: #0c2340; color: #ffffff;">
                                <?= $currLabel ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 2-Language Switcher (TR & EN Only) -->
                <div style="display: flex; gap: 2px; background: rgba(255,255,255,0.08); padding: 2px 4px; border-radius: 6px; font-size: 0.72rem;">
                    <?php foreach (['en', 'tr'] as $lang): ?>
                        <a href="<?= url('/lang/' . $lang . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/')) ?>" style="padding: 3px 6px; border-radius: 3px; text-decoration: none; font-weight: 700; <?= $currentLocale === $lang ? 'background: #0c2340; color: #f68b1f; border: 1px solid #f68b1f;' : 'color: #94a3b8;' ?>">
                            <?= strtoupper($lang) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Theme Toggle Button (Icon Only) -->
                <button type="button" id="theme-toggle" class="btn btn-outline btn-sm theme-toggle-btn" title="Toggle Theme" aria-label="Toggle Theme" style="width: 32px; height: 32px; min-width: 32px; padding: 0 !important; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                </button>

                <?php if ($authUser): ?>
                    <a href="<?= url('/dashboard') ?>" class="btn btn-primary btn-sm">
                        <?= __('nav_dashboard') ?>
                    </a>

                    <!-- User Account Dropdown Menu (Matches Dashboard Navbar) -->
                    <div class="nav-dropdown">
                        <button type="button" class="btn btn-outline btn-sm nav-btn" style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 8px !important;">
                            <?php if (!empty($authUser['avatar_url'])): ?>
                                <img src="<?= e(media_url($authUser['avatar_url'])) ?>" alt="Avatar" style="width: 22px; height: 22px; border-radius: 50%; object-fit: cover;">
                            <?php else: ?>
                                <span style="width: 20px; height: 20px; border-radius: 50%; background: #f68b1f; color: #fff; font-size: 0.65rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center;">
                                    <?= strtoupper(substr($authUser['first_name'] ?? 'U', 0, 1)) ?>
                                </span>
                            <?php endif; ?>
                            <span><?= e($authUser['first_name'] ?? 'Account') ?></span>
                        </button>
                        <div class="nav-dropdown-menu dropdown-right">
                            <div class="nav-dropdown-header" style="display: flex; align-items: center; gap: 8px;">
                                <?php if (!empty($authUser['avatar_url'])): ?>
                                    <img src="<?= e(media_url($authUser['avatar_url'])) ?>" alt="Avatar" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
                                <?php else: ?>
                                    <span style="width: 32px; height: 32px; border-radius: 50%; background: #f68b1f; color: #fff; font-size: 0.85rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center;">
                                        <?= strtoupper(substr($authUser['first_name'] ?? 'U', 0, 1)) ?>
                                    </span>
                                <?php endif; ?>
                                <div>
                                    <div><?= e(($authUser['first_name'] ?? '') . ' ' . ($authUser['last_name'] ?? '')) ?></div>
                                    <div style="font-weight: 400; color: #94a3b8; text-transform: none;"><?= e($authUser['email'] ?? '') ?></div>
                                </div>
                            </div>
                            <div class="nav-dropdown-divider"></div>
                            <a href="<?= url('/profile') ?>" class="nav-dropdown-item"><?= __('nav_profile') ?></a>
                            <?php if (module_enabled('analytics')): ?>
                                <a href="<?= url('/analytics') ?>" class="nav-dropdown-item"><?= __('nav_analytics') ?></a>
                            <?php endif; ?>
                            <?php if (module_enabled('subscription')): ?>
                                <a href="<?= url('/subscription') ?>" class="nav-dropdown-item" style="color: #f68b1f; font-weight: 600;"><?= __('nav_subscription') ?></a>
                                <a href="<?= url('/subscription/promotions') ?>" class="nav-dropdown-item"><?= __('nav_promotions') ?></a>
                            <?php endif; ?>
                            <a href="<?= url('/companies/settings') ?>" class="nav-dropdown-item"><?= __('nav_company_settings') ?></a>
                            <a href="<?= url('/companies/members') ?>" class="nav-dropdown-item"><?= __('nav_team_members') ?></a>
                            <a href="<?= url('/companies/verification') ?>" class="nav-dropdown-item"><?= __('nav_verification') ?></a>
                            <?php if (module_enabled('integrations')): ?>
                                <a href="<?= url('/integrations') ?>" class="nav-dropdown-item"><?= __('nav_integrations') ?></a>
                            <?php endif; ?>
                            <a href="<?= url('/privacy/export-data') ?>" class="nav-dropdown-item"><?= __('nav_export_data') ?></a>
                            <a href="<?= url('/companies/create') ?>" class="nav-dropdown-item"><?= __('nav_create_company') ?></a>
                            <div class="nav-dropdown-divider"></div>
                            <a href="<?= url('/logout') ?>" class="nav-dropdown-item" style="color: #f87171;"><?= __('logout') ?></a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= url('/login') ?>" class="btn btn-outline btn-sm"><?= __('login') ?></a>
                    <a href="<?= url('/register') ?>" class="btn btn-primary btn-sm"><?= __('register') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main style="flex: 1;">
        <div class="container" style="padding-top: 1.5rem;">
            <?php require __DIR__ . '/../partials/flash.php'; ?>
        </div>
        <?= $content ?>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div>
                <strong>THE EXPORT</strong> &copy; <?= date('Y') ?> &bull; <?= __('tagline') ?>
            </div>
            <?php if (footer_credit_enabled()): ?>
                <div>
                    <?= e(footer_credit_text()) ?>
                </div>
            <?php endif; ?>
        </div>
    </footer>

    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
