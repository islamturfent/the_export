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
        <div class="container">
            <a href="<?= url('/dashboard') ?>" class="brand-logo">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: #f68b1f;">
                    <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                    <polyline points="2 17 12 22 22 17"></polyline>
                    <polyline points="2 12 12 17 22 12"></polyline>
                </svg>
                <span>THE EXPORT</span>
                <span class="brand-badge"><?= strtoupper(e($role ?? 'member')) ?></span>
            </a>

            <!-- Subnav / Primary Actions -->
            <ul class="nav-links">
                <li><a href="<?= url('/dashboard') ?>" class="nav-link"><?= __('nav_dashboard') ?></a></li>
                <li><a href="<?= url('/marketplace') ?>" class="nav-link"><?= __('nav_marketplace') ?></a></li>

                <!-- Sourcing & RFQs Dropdown -->
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_rfqs') ?></span>
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="nav-dropdown-menu">
                        <a href="<?= url('/rfqs') ?>" class="nav-dropdown-item"><?= __('nav_rfq_pool') ?></a>
                        <a href="<?= url('/rfqs/create') ?>" class="nav-dropdown-item"><?= __('nav_post_rfq') ?></a>
                        <div class="nav-dropdown-divider"></div>
                        <a href="<?= url('/my-rfqs') ?>" class="nav-dropdown-item"><?= __('nav_my_rfqs') ?></a>
                        <a href="<?= url('/my-quotes') ?>" class="nav-dropdown-item"><?= __('nav_my_quotes') ?></a>
                        <a href="<?= url('/expo') ?>" target="_blank" class="nav-dropdown-item"><?= __('nav_expo') ?></a>
                    </div>
                </li>

                <!-- Catalog Dropdown -->
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_catalog') ?></span>
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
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
                        <?php if (!empty($authCompany['slug'])): ?>
                            <a href="<?= url('/showroom/' . $authCompany['slug']) ?>" target="_blank" class="nav-dropdown-item"><?= __('nav_showroom') ?></a>
                        <?php endif; ?>
                    </div>
                </li>

                <!-- Orders & Logistics Dropdown -->
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_orders') ?></span>
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="nav-dropdown-menu">
                        <a href="<?= url('/orders') ?>" class="nav-dropdown-item"><?= __('nav_orders_list') ?></a>
                        <a href="<?= url('/orders/create') ?>" class="nav-dropdown-item"><?= __('nav_draft_po') ?></a>
                        <a href="<?= url('/samples') ?>" class="nav-dropdown-item"><?= __('nav_sample_requests') ?></a>
                        <div class="nav-dropdown-divider"></div>
                        <a href="<?= url('/logistics') ?>" class="nav-dropdown-item"><?= __('nav_logistics') ?></a>
                        <a href="<?= url('/track') ?>" target="_blank" class="nav-dropdown-item"><?= __('nav_track_freight') ?></a>
                    </div>
                </li>

                <!-- Finance & Escrow Dropdown -->
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_finance') ?></span>
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="nav-dropdown-menu">
                        <a href="<?= url('/finance') ?>" class="nav-dropdown-item"><?= __('nav_wallet_escrow') ?></a>
                        <a href="<?= url('/finance/trade-finance') ?>" class="nav-dropdown-item"><?= __('nav_factoring') ?></a>
                        <a href="<?= url('/finance/disputes') ?>" class="nav-dropdown-item"><?= __('nav_disputes') ?></a>
                    </div>
                </li>

                <!-- CRM & Sales Pipeline Dropdown -->
                <li class="nav-dropdown">
                    <button type="button" class="nav-dropdown-toggle">
                        <span><?= __('nav_crm') ?></span>
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="nav-dropdown-menu">
                        <a href="<?= url('/crm/pipeline') ?>" class="nav-dropdown-item"><?= __('nav_pipeline') ?></a>
                        <a href="<?= url('/crm/customers') ?>" class="nav-dropdown-item"><?= __('nav_customers') ?></a>
                        <a href="<?= url('/crm/tasks') ?>" class="nav-dropdown-item"><?= __('nav_tasks') ?></a>
                        <div class="nav-dropdown-divider"></div>
                        <a href="<?= url('/network/partners') ?>" class="nav-dropdown-item"><?= __('nav_partners') ?></a>
                        <a href="<?= url('/network/agreements') ?>" class="nav-dropdown-item"><?= __('nav_agreements') ?></a>
                        <a href="<?= url('/network/commissions') ?>" class="nav-dropdown-item"><?= __('nav_commissions') ?></a>
                    </div>
                </li>

                <!-- Messages -->
                <li>
                    <a href="<?= url('/messages') ?>" class="nav-link"><?= __('nav_messages') ?></a>
                </li>

                <!-- Automations -->
                <li>
                    <a href="<?= url('/automation') ?>" class="nav-link" style="color: #f68b1f; font-weight: 600;">
                        <span><?= __('nav_automations') ?></span>
                    </a>
                </li>

                <!-- Analytics -->
                <li>
                    <a href="<?= url('/analytics') ?>" class="nav-link"><?= __('nav_analytics') ?></a>
                </li>
            </ul>

            <div class="nav-actions">
                <!-- Multi-Tenant Company Switcher -->
                <?php if (count($userCompanies) > 1): ?>
                    <form action="<?= url('/dashboard/switch-company') ?>" method="POST" style="display:inline-flex; align-items:center; gap: 6px;">
                        <?= csrf_field() ?>
                        <select name="company_id" id="company-switch-select" class="tenant-select" style="background:#1e293b; color:#fff; border-color:#334155; font-weight:600; padding: 5px 8px; border-radius: 6px; font-size: 0.8rem;" onchange="this.form.submit()">
                            <?php foreach ($userCompanies as $uc): ?>
                                <option value="<?= (int)$uc['id'] ?>" <?= (int)$uc['id'] === (int)($authCompany['id'] ?? 0) ? 'selected' : '' ?>>
                                    <?= e($uc['name']) ?> (<?= ucfirst(e($uc['role'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php elseif ($authCompany): ?>
                    <span style="font-size: 0.82rem; color: #cbd5e1; display:flex; align-items:center;">
                        <strong><?= e($authCompany['name']) ?></strong>
                    </span>
                <?php endif; ?>

                <!-- Currency Switcher Dropdown -->
                <div style="display: inline-flex; align-items: center;">
                    <select onchange="window.location.href=this.value" aria-label="Select Operating Currency" style="background:#1e293b; color:#fff; border: 1px solid #334155; font-weight:600; padding: 5px 8px; border-radius: 6px; font-size: 0.8rem; cursor: pointer;">
                        <?php foreach (['USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)', 'TRY' => 'TRY (₺)'] as $cCode => $cLabel): ?>
                            <option value="<?= url('/currency/' . $cCode . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/dashboard')) ?>" <?= $currentCurrency === $cCode ? 'selected' : '' ?> style="background: #0c2340; color: #fff;">
                                <?= $cLabel ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 2-Language Switcher (TR & EN Only) -->
                <div style="display: flex; gap: 2px; background: rgba(255,255,255,0.08); padding: 2px 4px; border-radius: 6px; font-size: 0.72rem;">
                    <?php foreach (['en', 'tr'] as $lang): ?>
                        <a href="<?= url('/lang/' . $lang . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/dashboard')) ?>" style="padding: 3px 6px; border-radius: 3px; text-decoration: none; font-weight: 700; <?= $currentLocale === $lang ? 'background: #0c2340; color: #f68b1f; border: 1px solid #f68b1f;' : 'color: #94a3b8;' ?>">
                            <?= strtoupper($lang) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Theme Toggle Button (No Icons) -->
                <button type="button" id="theme-toggle" class="btn btn-outline btn-sm" style="padding: 4px 10px; font-size: 0.78rem; font-weight: 600;" title="Toggle Theme">
                    <span id="theme-toggle-text"><?= __('theme') ?></span>
                </button>

                <!-- Notifications Link (No Icons) -->
                <a href="<?= url('/notifications') ?>" class="btn btn-outline btn-sm" style="padding: 4px 10px; font-size: 0.78rem; font-weight: 600;">
                    <?= __('nav_notifications') ?>
                </a>

                <!-- User Account Dropdown Menu (No Icons) -->
                <div class="nav-dropdown">
                    <button type="button" class="btn btn-outline btn-sm" style="padding: 4px 10px; display: inline-flex; align-items: center; gap: 6px; font-size: 0.8rem; font-weight: 600;">
                        <span><?= e($authUser['first_name'] ?? 'Account') ?></span>
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                    <div class="nav-dropdown-menu dropdown-right">
                        <div class="nav-dropdown-header">
                            <div><?= e(($authUser['first_name'] ?? '') . ' ' . ($authUser['last_name'] ?? '')) ?></div>
                            <div style="font-weight: 400; color: #94a3b8; text-transform: none;"><?= e($authUser['email'] ?? '') ?></div>
                        </div>
                        <div class="nav-dropdown-divider"></div>
                        <a href="<?= url('/profile') ?>" class="nav-dropdown-item"><?= __('nav_profile') ?></a>
                        <a href="<?= url('/analytics') ?>" class="nav-dropdown-item"><?= __('nav_analytics') ?></a>
                        <a href="<?= url('/subscription') ?>" class="nav-dropdown-item" style="color: #f68b1f; font-weight: 600;"><?= __('nav_subscription') ?></a>
                        <a href="<?= url('/subscription/promotions') ?>" class="nav-dropdown-item"><?= __('nav_promotions') ?></a>
                        <a href="<?= url('/companies/settings') ?>" class="nav-dropdown-item"><?= __('nav_company_settings') ?></a>
                        <a href="<?= url('/companies/members') ?>" class="nav-dropdown-item"><?= __('nav_team_members') ?></a>
                        <a href="<?= url('/companies/verification') ?>" class="nav-dropdown-item"><?= __('nav_verification') ?></a>
                        <a href="<?= url('/integrations') ?>" class="nav-dropdown-item"><?= __('nav_integrations') ?></a>
                        <a href="<?= url('/privacy/export-data') ?>" class="nav-dropdown-item"><?= __('nav_export_data') ?></a>
                        <a href="<?= url('/companies/create') ?>" class="nav-dropdown-item"><?= __('nav_create_company') ?></a>
                        <div class="nav-dropdown-divider"></div>
                        <a href="<?= url('/logout') ?>" class="nav-dropdown-item" style="color: #f87171;"><?= __('logout') ?></a>
                    </div>
                </div>

                <!-- Mobile Hamburger Button -->
                <button type="button" id="mobile-menu-toggle" class="mobile-menu-btn" title="Open Navigation Menu" aria-label="Toggle Navigation">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Mobile Drawer & Overlay (Phase 14) -->
    <div id="mobile-drawer-overlay" class="mobile-drawer-overlay"></div>
    <aside id="mobile-drawer" class="mobile-drawer" aria-label="Mobile Navigation">
        <div class="mobile-drawer-header">
            <div style="display: flex; align-items: center; gap: 8px;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#f68b1f" stroke-width="2.5"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
                <strong style="color: #ffffff; font-size: 1.05rem; letter-spacing: -0.02em;">THE EXPORT</strong>
            </div>
            <button type="button" id="mobile-drawer-close" style="background: none; border: none; color: #94a3b8; font-size: 1.4rem; cursor: pointer; padding: 4px;">&times;</button>
        </div>
        <div class="mobile-drawer-body">
            <a href="<?= url('/dashboard') ?>" class="mobile-nav-item"><?= __('nav_dashboard') ?></a>
            <a href="<?= url('/marketplace') ?>" class="mobile-nav-item"><?= __('nav_marketplace') ?></a>
            <a href="<?= url('/rfqs') ?>" class="mobile-nav-item"><?= __('nav_rfqs') ?></a>
            <a href="<?= url('/catalog') ?>" class="mobile-nav-item"><?= __('nav_catalog') ?></a>
            <a href="<?= url('/messages') ?>" class="mobile-nav-item"><?= __('nav_messages') ?></a>
            <a href="<?= url('/crm/pipeline') ?>" class="mobile-nav-item"><?= __('nav_crm') ?></a>
            <a href="<?= url('/orders') ?>" class="mobile-nav-item"><?= __('nav_orders') ?></a>
            <a href="<?= url('/finance') ?>" class="mobile-nav-item"><?= __('nav_finance') ?></a>
            <a href="<?= url('/automation') ?>" class="mobile-nav-item highlight"><?= __('nav_automations') ?></a>
            <a href="<?= url('/analytics') ?>" class="mobile-nav-item"><?= __('nav_analytics') ?></a>
            <a href="<?= url('/expo') ?>" target="_blank" class="mobile-nav-item"><?= __('nav_expo') ?></a>
            
            <div class="mobile-drawer-divider"></div>
            
            <a href="<?= url('/subscription') ?>" class="mobile-nav-item" style="color: #f68b1f;"><?= __('nav_subscription') ?></a>
            <a href="<?= url('/profile') ?>" class="mobile-nav-item"><?= __('nav_profile') ?></a>
            <a href="<?= url('/companies/settings') ?>" class="mobile-nav-item"><?= __('nav_company_settings') ?></a>
            <a href="<?= url('/integrations') ?>" class="mobile-nav-item"><?= __('nav_integrations') ?></a>
            <a href="<?= url('/privacy/export-data') ?>" class="mobile-nav-item"><?= __('nav_export_data') ?></a>
            <a href="<?= url('/logout') ?>" class="mobile-nav-item" style="color: #f87171;"><?= __('logout') ?></a>
        </div>
    </aside>

    <!-- Mobile Quick Bottom Bar (No Icons) -->
    <nav class="mobile-bottom-nav" aria-label="Quick Actions">
        <a href="<?= url('/dashboard') ?>" class="mobile-bottom-item">
            <span><?= __('nav_dashboard') ?></span>
        </a>
        <a href="<?= url('/rfqs') ?>" class="mobile-bottom-item">
            <span><?= __('nav_rfqs') ?></span>
        </a>
        <a href="<?= url('/messages') ?>" class="mobile-bottom-item">
            <span><?= __('nav_messages') ?></span>
        </a>
        <a href="<?= url('/crm/pipeline') ?>" class="mobile-bottom-item">
            <span><?= __('nav_crm') ?></span>
        </a>
        <a href="<?= url('/automation') ?>" class="mobile-bottom-item" style="color: #f68b1f;">
            <span><?= __('nav_automations') ?></span>
        </a>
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
                <strong>THE EXPORT</strong> Workspace &bull; Multi-Tenant Isolated Session
            </div>
            <div>
                <?= __('footer_text') ?>
            </div>
        </div>
    </footer>

    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
