<?php

use Core\Auth;
use Core\I18n;

$currentLocale = I18n::getLocale();
$authUser = Auth::user();
$authCompany = Auth::company();
?>
<!DOCTYPE html>
<html lang="<?= e($currentLocale) ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? __('app_name')) ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>

    <!-- Header / Navbar -->
    <header class="navbar">
        <div class="container">
            <a href="<?= url('/') ?>" class="brand-logo">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: #38bdf8;">
                    <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                    <polyline points="2 17 12 22 22 17"></polyline>
                    <polyline points="2 12 12 17 22 12"></polyline>
                </svg>
                <span>THE EXPORT</span>
                <span class="brand-badge">B2B</span>
            </a>

            <ul class="nav-links">
                <li><a href="<?= url('/') ?>" class="nav-link"><?= __('nav_home') ?></a></li>
                <li><a href="<?= url('/marketplace') ?>" class="nav-link"><?= __('nav_marketplace') ?></a></li>
                <li><a href="<?= url('/rfq') ?>" class="nav-link">RFQ Hub</a></li>
                <li><a href="<?= url('/network/partners') ?>" class="nav-link">Partners</a></li>
                <li><a href="<?= url('/compare') ?>" class="nav-link">Compare</a></li>
                <li><a href="<?= url('/#ai-agents') ?>" class="nav-link"><?= __('nav_ai_agents') ?></a></li>
            </ul>

            <div class="nav-actions">
                <!-- Language Switcher -->
                <div style="display: flex; gap: 4px; background: rgba(255,255,255,0.1); padding: 3px; border-radius: 6px;">
                    <a href="<?= url('/locale?lang=en') ?>" class="btn btn-sm <?= $currentLocale === 'en' ? 'btn-primary' : 'btn-outline' ?>" style="padding: 2px 8px; font-size: 0.75rem;">EN</a>
                    <a href="<?= url('/locale?lang=tr') ?>" class="btn btn-sm <?= $currentLocale === 'tr' ? 'btn-primary' : 'btn-outline' ?>" style="padding: 2px 8px; font-size: 0.75rem;">TR</a>
                </div>

                <!-- Theme Toggle Button -->
                <button type="button" id="theme-toggle" class="btn btn-outline btn-sm" style="padding: 4px 8px;" title="Toggle Theme">🌙</button>

                <?php if ($authUser): ?>
                    <a href="<?= url('/dashboard') ?>" class="btn btn-primary btn-sm">
                        <?= __('dashboard') ?> (<?= e($authCompany['name'] ?? 'Workspace') ?>)
                    </a>
                    <a href="<?= url('/profile') ?>" class="btn btn-outline btn-sm" title="My Profile">
                        👤 <?= e($authUser['first_name'] ?? 'User') ?>
                    </a>
                    <a href="<?= url('/logout') ?>" class="btn btn-outline btn-sm"><?= __('logout') ?></a>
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
                <strong>THE EXPORT</strong> &copy; <?= date('Y') ?> • <?= __('tagline') ?>
            </div>
            <div>
                <?= __('footer_text') ?>
            </div>
        </div>
    </footer>

    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
