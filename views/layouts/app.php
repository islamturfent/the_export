<?php

use Core\Auth;
use Core\I18n;

$currentLocale = I18n::getLocale();
$authUser = Auth::user();
$authCompany = Auth::company();
$userCompanies = Auth::userCompanies();
$role = Auth::role();
$isAdmin = Auth::isAdmin();
$currentCurrency = \App\Models\CurrencyConverter::getUserCurrency();
?>
<!DOCTYPE html>
<html lang="<?= e($currentLocale) ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="theme-color" content="#0c2340">
    <title><?= e($title ?? __('dashboard')) ?></title>
    <link rel="manifest" href="<?= url('/manifest.json') ?>">
    <link rel="apple-touch-icon" href="<?= asset('icons/icon-192.svg') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>

    <!-- Header / Navbar -->
    <header class="navbar">
        <div class="container navbar-container">
            <a href="<?= url('/dashboard') ?>" class="brand-logo">
                <span>THE EXPORT</span>
                <span class="brand-badge"><?= strtoupper(e($role ?? 'member')) ?></span>
            </a>

            <!-- Subnav / Primary Actions -->
            <ul class="nav-links">
                <li><a href="<?= url('/dashboard') ?>" class="nav-link"><?= __('nav_dashboard') ?></a></li>

                <!-- Sourcing & RFQs Dropdown -->
                <?php if (module_enabled('marketplace') || module_enabled('rfq') || module_enabled('expo')): ?>
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_rfqs') ?></span>
                    </button>
                    <div class="nav-dropdown-menu">
                        <?php if (module_enabled('marketplace')): ?>
                            <a href="<?= url('/marketplace') ?>" class="nav-dropdown-item"><?= __('nav_marketplace') ?></a>
                        <?php endif; ?>
                        <?php if (module_enabled('rfq')): ?>
                            <a href="<?= url('/rfq') ?>" class="nav-dropdown-item"><?= __('nav_rfq_pool') ?></a>
                            <a href="<?= url('/rfq/create') ?>" class="nav-dropdown-item"><?= __('nav_post_rfq') ?></a>
                            <div class="nav-dropdown-divider"></div>
                            <a href="<?= url('/my-rfqs') ?>" class="nav-dropdown-item"><?= __('nav_my_rfqs') ?></a>
                            <a href="<?= url('/my-quotes') ?>" class="nav-dropdown-item"><?= __('nav_my_quotes') ?></a>
                        <?php endif; ?>
                        <?php if (module_enabled('expo')): ?>
                            <a href="<?= url('/expo') ?>" target="_blank" class="nav-dropdown-item"><?= __('nav_expo') ?></a>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endif; ?>

                <!-- Catalog Dropdown -->
                <?php if (module_enabled('catalog')): ?>
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_catalog') ?></span>
                    </button>
                    <div class="nav-dropdown-menu">
                        <a href="<?= url('/catalog') ?>" class="nav-dropdown-item"><?= __('nav_products') ?></a>
                        <a href="<?= url('/catalog/create') ?>" class="nav-dropdown-item"><?= __('nav_add_product') ?></a>
                        <a href="<?= url('/catalog/batch-import') ?>" class="nav-dropdown-item"><?= __('nav_bulk_upload') ?></a>
                        <a href="<?= url('/catalog/collections') ?>" class="nav-dropdown-item"><?= __('nav_collections') ?></a>
                        <a href="<?= url('/catalog/pdf-export') ?>" target="_blank" class="nav-dropdown-item"><?= __('nav_pdf_catalog') ?></a>
                        <div class="nav-dropdown-divider"></div>
                        <a href="<?= url('/catalog/facilities') ?>" class="nav-dropdown-item"><?= __('nav_facilities') ?></a>
                        <a href="<?= url('/catalog/certificates') ?>" class="nav-dropdown-item"><?= __('nav_certificates') ?></a>
                        <?php if (module_enabled('marketplace') && !empty($authCompany['slug'])): ?>
                            <a href="<?= url('/showroom/' . $authCompany['slug']) ?>" target="_blank" class="nav-dropdown-item"><?= __('nav_showroom') ?></a>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endif; ?>

                <!-- Orders & Logistics Dropdown -->
                <?php if (module_enabled('orders') || module_enabled('logistics')): ?>
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_orders') ?></span>
                    </button>
                    <div class="nav-dropdown-menu">
                        <?php if (module_enabled('orders')): ?>
                            <a href="<?= url('/orders') ?>" class="nav-dropdown-item"><?= __('nav_orders_list') ?></a>
                            <a href="<?= url('/orders/create') ?>" class="nav-dropdown-item"><?= __('nav_draft_po') ?></a>
                            <a href="<?= url('/samples') ?>" class="nav-dropdown-item"><?= __('nav_sample_requests') ?></a>
                        <?php endif; ?>
                        <?php if (module_enabled('orders') && module_enabled('logistics')): ?>
                            <div class="nav-dropdown-divider"></div>
                        <?php endif; ?>
                        <?php if (module_enabled('logistics')): ?>
                            <a href="<?= url('/logistics') ?>" class="nav-dropdown-item"><?= __('nav_logistics') ?></a>
                            <a href="<?= url('/track') ?>" target="_blank" class="nav-dropdown-item"><?= __('nav_track_freight') ?></a>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endif; ?>

                <!-- Finance & Escrow Dropdown -->
                <?php if (module_enabled('finance')): ?>
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_finance') ?></span>
                    </button>
                    <div class="nav-dropdown-menu">
                        <a href="<?= url('/finance') ?>" class="nav-dropdown-item"><?= __('nav_wallet_escrow') ?></a>
                        <a href="<?= url('/finance/trade-finance') ?>" class="nav-dropdown-item"><?= __('nav_factoring') ?></a>
                        <a href="<?= url('/finance/disputes') ?>" class="nav-dropdown-item"><?= __('nav_disputes') ?></a>
                    </div>
                </li>
                <?php endif; ?>

                <!-- CRM Dropdown -->
                <?php if (module_enabled('crm') || module_enabled('network')): ?>
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_crm') ?></span>
                    </button>
                    <div class="nav-dropdown-menu">
                        <?php if (module_enabled('crm')): ?>
                            <a href="<?= url('/crm/pipeline') ?>" class="nav-dropdown-item"><?= __('nav_pipeline') ?></a>
                            <a href="<?= url('/crm/customers') ?>" class="nav-dropdown-item"><?= __('nav_customers') ?></a>
                            <a href="<?= url('/crm/tasks') ?>" class="nav-dropdown-item"><?= __('nav_tasks') ?></a>
                        <?php endif; ?>
                        <?php if (module_enabled('crm') && module_enabled('network')): ?>
                            <div class="nav-dropdown-divider"></div>
                        <?php endif; ?>
                        <?php if (module_enabled('network')): ?>
                            <a href="<?= url('/network/partners') ?>" class="nav-dropdown-item"><?= __('nav_partners') ?></a>
                            <a href="<?= url('/network/agreements') ?>" class="nav-dropdown-item"><?= __('nav_agreements') ?></a>
                            <a href="<?= url('/network/commissions') ?>" class="nav-dropdown-item"><?= __('nav_commissions') ?></a>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endif; ?>

                <!-- Automations -->
                <?php if (module_enabled('automation')): ?>
                <li>
                    <a href="<?= url('/automation') ?>" class="nav-link" style="color: #f68b1f; font-weight: 600;">
                        <span><?= __('nav_automations') ?></span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <div class="nav-actions">
                <!-- Currency Switcher Dropdown -->
                <div style="display: inline-flex; align-items: center;">
                    <select onchange="window.location.href=this.value" class="currency-select" aria-label="Select Operating Currency">
                        <?php foreach (['USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)', 'TRY' => 'TRY (₺)'] as $cCode => $cLabel): ?>
                            <option value="<?= url('/currency/' . $cCode . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/dashboard')) ?>" <?= $currentCurrency === $cCode ? 'selected' : '' ?>style="background: #0c2340; color: #fff;">
                                <?= $cLabel ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 2-Language Switcher (TR & EN Only) -->
                <div class="lang-switch-group">
                    <?php foreach (['en', 'tr'] as $lang): ?>
                        <a href="<?= url('/lang/' . $lang . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/dashboard')) ?>" class="lang-pill <?= $currentLocale === $lang ? 'active' : '' ?>">
                            <?= strtoupper($lang) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Theme Toggle Button (Icon Only) -->
                <button type="button" id="theme-toggle" class="btn btn-outline btn-sm nav-btn theme-toggle-btn" title="Toggle Theme" aria-label="Toggle Theme" style="width: 32px; height: 32px; min-width: 32px; padding: 0 !important; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                </button>

                <!-- Messages Link (No Icons) -->
                <?php if (module_enabled('messages')): ?>
                <a href="<?= url('/messages') ?>" class="btn btn-outline btn-sm nav-btn" title="<?= __('nav_messages') ?>">
                    <?= __('nav_messages') ?>
                </a>
                <?php endif; ?>

                <!-- Notifications Link (No Icons) -->
                <a href="<?= url('/notifications') ?>" class="btn btn-outline btn-sm nav-btn" title="<?= __('nav_notifications') ?>">
                    <?= __('nav_notifications') ?>
                </a>

                <!-- User Account Dropdown Menu (No Icons, With Profile Photo) -->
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

                <!-- Mobile Hamburger Button -->
                <button type="button" id="mobile-menu-toggle" class="mobile-menu-btn" title="Open Navigation Menu" aria-label="Toggle Navigation">
                    <span>Menu</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Mobile Drawer & Overlay (Phase 14) -->
    <div id="mobile-drawer-overlay" class="mobile-drawer-overlay"></div>
    <aside id="mobile-drawer" class="mobile-drawer" aria-label="Mobile Navigation">
        <div class="mobile-drawer-header">
            <div style="display: flex; align-items: center; gap: 8px;">
                <strong style="color: #ffffff; font-size: 1.05rem; letter-spacing: -0.02em;">THE EXPORT</strong>
            </div>
            <button type="button" id="mobile-drawer-close" style="background: none; border: none; color: #94a3b8; font-size: 0.9rem; cursor: pointer; padding: 4px;">Close</button>
        </div>
        <div class="mobile-drawer-body">
            <a href="<?= url('/dashboard') ?>" class="mobile-nav-item"><?= __('nav_dashboard') ?></a>
            <?php if (module_enabled('marketplace')): ?><a href="<?= url('/marketplace') ?>" class="mobile-nav-item"><?= __('nav_marketplace') ?></a><?php endif; ?>
            <?php if (module_enabled('rfq')): ?><a href="<?= url('/rfq') ?>" class="mobile-nav-item"><?= __('nav_rfqs') ?></a><?php endif; ?>
            <?php if (module_enabled('catalog')): ?><a href="<?= url('/catalog') ?>" class="mobile-nav-item"><?= __('nav_catalog') ?></a><?php endif; ?>
            <?php if (module_enabled('messages')): ?><a href="<?= url('/messages') ?>" class="mobile-nav-item"><?= __('nav_messages') ?></a><?php endif; ?>
            <?php if (module_enabled('crm')): ?><a href="<?= url('/crm/pipeline') ?>" class="mobile-nav-item"><?= __('nav_crm') ?></a><?php endif; ?>
            <?php if (module_enabled('orders')): ?><a href="<?= url('/orders') ?>" class="mobile-nav-item"><?= __('nav_orders') ?></a><?php endif; ?>
            <?php if (module_enabled('finance')): ?><a href="<?= url('/finance') ?>" class="mobile-nav-item"><?= __('nav_finance') ?></a><?php endif; ?>
            <?php if (module_enabled('automation')): ?><a href="<?= url('/automation') ?>" class="mobile-nav-item highlight"><?= __('nav_automations') ?></a><?php endif; ?>
            <?php if (module_enabled('analytics')): ?><a href="<?= url('/analytics') ?>" class="mobile-nav-item"><?= __('nav_analytics') ?></a><?php endif; ?>
            <?php if (module_enabled('expo')): ?><a href="<?= url('/expo') ?>" target="_blank" class="mobile-nav-item"><?= __('nav_expo') ?></a><?php endif; ?>
            
            <div class="mobile-drawer-divider"></div>
            
            <?php if (module_enabled('subscription')): ?><a href="<?= url('/subscription') ?>" class="mobile-nav-item" style="color: #f68b1f;"><?= __('nav_subscription') ?></a><?php endif; ?>
            <a href="<?= url('/profile') ?>" class="mobile-nav-item"><?= __('nav_profile') ?></a>
            <a href="<?= url('/companies/settings') ?>" class="mobile-nav-item"><?= __('nav_company_settings') ?></a>
            <?php if (module_enabled('integrations')): ?><a href="<?= url('/integrations') ?>" class="mobile-nav-item"><?= __('nav_integrations') ?></a><?php endif; ?>
            <a href="<?= url('/privacy/export-data') ?>" class="mobile-nav-item"><?= __('nav_export_data') ?></a>
            <a href="<?= url('/logout') ?>" class="mobile-nav-item" style="color: #f87171;"><?= __('logout') ?></a>
        </div>
    </aside>

    <!-- Mobile Quick Bottom Bar (No Icons) -->
    <nav class="mobile-bottom-nav" aria-label="Quick Actions">
        <a href="<?= url('/dashboard') ?>" class="mobile-bottom-item">
            <span><?= __('nav_dashboard') ?></span>
        </a>
        <?php if (module_enabled('rfq')): ?>
        <a href="<?= url('/rfq') ?>" class="mobile-bottom-item">
            <span><?= __('nav_rfqs') ?></span>
        </a>
        <?php endif; ?>
        <?php if (module_enabled('messages')): ?>
        <a href="<?= url('/messages') ?>" class="mobile-bottom-item">
            <span><?= __('nav_messages') ?></span>
        </a>
        <?php endif; ?>
        <?php if (module_enabled('crm')): ?>
        <a href="<?= url('/crm/pipeline') ?>" class="mobile-bottom-item">
            <span><?= __('nav_crm') ?></span>
        </a>
        <?php endif; ?>
        <?php if (module_enabled('automation')): ?>
        <a href="<?= url('/automation') ?>" class="mobile-bottom-item" style="color: #f68b1f;">
            <span><?= __('nav_automations') ?></span>
        </a>
        <?php endif; ?>
    </nav>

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
                <strong>THE EXPORT</strong> &bull; Multi-Tenant Isolated Session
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
