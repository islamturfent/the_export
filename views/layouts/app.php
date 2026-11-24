<?php

use Core\Auth;
use Core\I18n;

$currentLocale = I18n::getLocale();
$authUser = Auth::user();
$authCompany = Auth::company();
$userCompanies = Auth::userCompanies();
$role = Auth::role();
$isAdmin = Auth::isAdmin();
?>
<!DOCTYPE html>
<html lang="<?= e($currentLocale) ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? __('dashboard')) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>

    <!-- Header / Navbar -->
    <header class="navbar">
        <div class="container">
            <a href="<?= url('/dashboard') ?>" class="brand-logo">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: #38bdf8;">
                    <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                    <polyline points="2 17 12 22 22 17"></polyline>
                    <polyline points="2 12 12 17 22 12"></polyline>
                </svg>
                <span>THE EXPORT</span>
                <span class="brand-badge"><?= strtoupper(e($role ?? 'member')) ?></span>
            </a>

            <!-- Subnav / Primary Actions -->
            <ul class="nav-links">
                <li><a href="<?= url('/dashboard') ?>" class="nav-link">Dashboard</a></li>
                <li><a href="<?= url('/marketplace') ?>" class="nav-link">Marketplace</a></li>
                <li><a href="<?= url('/rfq') ?>" class="nav-link">RFQ Hub</a></li>
                <li><a href="<?= url('/catalog') ?>" class="nav-link">Catalog</a></li>
                <li><a href="<?= url('/messages') ?>" class="nav-link">💬 Messages</a></li>
                <li><a href="<?= url('/crm/pipeline') ?>" class="nav-link">📊 CRM Pipeline</a></li>
                <li><a href="<?= url('/my-rfqs') ?>" class="nav-link">My RFQs</a></li>
                <li><a href="<?= url('/my-quotes') ?>" class="nav-link">My Quotes</a></li>
                <li><a href="<?= url('/companies/members') ?>" class="nav-link"><?= __('team_members') ?></a></li>
            </ul>

            <div class="nav-actions">
                <!-- Multi-Tenant Company Switcher -->
                <?php if (count($userCompanies) > 1): ?>
                    <form action="<?= url('/dashboard/switch-company') ?>" method="POST" style="display:inline-flex; align-items:center; gap: 6px;">
                        <?= csrf_field() ?>
                        <select name="company_id" id="company-switch-select" class="tenant-select" style="background:#1e293b; color:#fff; border-color:#334155; font-weight:600;">
                            <?php foreach ($userCompanies as $uc): ?>
                                <option value="<?= (int)$uc['id'] ?>" <?= (int)$uc['id'] === (int)($authCompany['id'] ?? 0) ? 'selected' : '' ?>>
                                    🏢 <?= e($uc['name']) ?> (<?= ucfirst(e($uc['role'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="btn btn-sm btn-outline"><?= __('switch') ?></button></noscript>
                    </form>
                <?php elseif ($authCompany): ?>
                    <span style="font-size: 0.85rem; color: #cbd5e1; display:flex; align-items:center; gap:6px;">
                        🏢 <strong><?= e($authCompany['name']) ?></strong>
                    </span>
                <?php endif; ?>

                <!-- Language Switcher -->
                <div style="display: flex; gap: 4px; background: rgba(255,255,255,0.1); padding: 3px; border-radius: 6px;">
                    <a href="<?= url('/locale?lang=en') ?>" class="btn btn-sm <?= $currentLocale === 'en' ? 'btn-primary' : 'btn-outline' ?>" style="padding: 2px 8px; font-size: 0.75rem;">EN</a>
                    <a href="<?= url('/locale?lang=tr') ?>" class="btn btn-sm <?= $currentLocale === 'tr' ? 'btn-primary' : 'btn-outline' ?>" style="padding: 2px 8px; font-size: 0.75rem;">TR</a>
                </div>

                <!-- Theme Toggle -->
                <button type="button" id="theme-toggle" class="btn btn-outline btn-sm" style="padding: 4px 8px;" title="Toggle Theme">🌙</button>

                <!-- Notifications Link -->
                <a href="<?= url('/notifications') ?>" class="btn btn-outline btn-sm" title="Notifications">
                    🔔
                </a>

                <!-- Profile Link -->
                <a href="<?= url('/profile') ?>" class="btn btn-outline btn-sm" title="My Profile">
                    👤 <?= e($authUser['first_name'] ?? 'User') ?>
                </a>

                <a href="<?= url('/logout') ?>" class="btn btn-outline btn-sm"><?= __('logout') ?></a>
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
