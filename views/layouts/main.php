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
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: #f68b1f;">
                    <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                    <polyline points="2 17 12 22 22 17"></polyline>
                    <polyline points="2 12 12 17 22 12"></polyline>
                </svg>
                <span>THE EXPORT</span>
                <span class="brand-badge" style="background: #f68b1f; color: #fff;">B2B</span>
            </a>

            <ul class="nav-links">
                <li><a href="<?= url('/') ?>" class="nav-link"><?= __('nav_home') ?></a></li>
                <li><a href="<?= url('/marketplace') ?>" class="nav-link"><?= __('nav_marketplace') ?></a></li>
                <li><a href="<?= url('/rfqs') ?>" class="nav-link"><?= __('nav_rfq') ?></a></li>
                <li><a href="<?= url('/expo') ?>" class="nav-link" style="color: #f68b1f; font-weight: 600;"><?= __('nav_expo') ?></a></li>
                <li><a href="<?= url('/network/partners') ?>" class="nav-link"><?= __('nav_partners') ?></a></li>
                <li><a href="<?= url('/track') ?>" class="nav-link"><?= __('nav_track_freight') ?></a></li>
            </ul>

            <div class="nav-actions">
                <!-- Currency Switcher Dropdown -->
                <div style="display: inline-flex; align-items: center;">
                    <select onchange="window.location.href=this.value" aria-label="Operating Currency" style="background: rgba(255,255,255,0.08); color: #ffffff; border: 1px solid rgba(255,255,255,0.25); font-weight: 600; padding: 5px 8px; border-radius: 6px; font-size: 0.8rem; cursor: pointer;">
                        <?php foreach (['USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)', 'TRY' => 'TRY (₺)'] as $currCode => $currLabel): ?>
                            <option value="<?= url('/currency/' . $currCode . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/')) ?>" <?= $userCurrency === $currCode ? 'selected' : '' ?> style="background: #0c2340; color: #ffffff;">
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

                <!-- Theme Toggle Button (No Icons) -->
                <button type="button" id="theme-toggle" class="btn btn-outline btn-sm" style="padding: 4px 10px; font-size: 0.78rem; font-weight: 600;" title="Toggle Theme">
                    <span id="theme-toggle-text"><?= __('theme') ?></span>
                </button>

                <?php if ($authUser): ?>
                    <a href="<?= url('/dashboard') ?>" class="btn btn-primary btn-sm">
                        <?= __('dashboard') ?> (<?= e($authCompany['name'] ?? 'Workspace') ?>)
                    </a>
                    <a href="<?= url('/profile') ?>" class="btn btn-outline btn-sm" title="My Profile">
                        <?= e($authUser['first_name'] ?? 'Account') ?>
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
                <strong>THE EXPORT</strong> &copy; <?= date('Y') ?> &bull; <?= __('tagline') ?>
            </div>
            <div>
                <?= __('footer_text') ?>
            </div>
        </div>
    </footer>

    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
