<?php
$isTr = ($locale ?? 'en') === 'tr';
$success = \Core\Session::getFlash('success');
$error = \Core\Session::getFlash('error');
?>
<!DOCTYPE html>
<html lang="<?= e($locale ?? 'en') ?>" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title ?? 'Shadow Admin') ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <style>
        body {
            background: #060f1e;
            color: #e2e8f0;
            min-height: 100vh;
        }
        .shadow-header {
            background: #0c2340;
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);
            padding: 0.9rem 0;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .shadow-card {
            background: #0c1b33;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .shadow-input {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: #071224;
            color: #ffffff;
            font-size: 0.9rem;
        }
        .shadow-input:focus {
            outline: none;
            border-color: #f68b1f;
        }
        .module-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1rem;
        }
        .module-card {
            background: #081427;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1.15rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.85rem;
            transition: border-color 0.2s;
        }
        .module-card.is-active {
            border-left: 4px solid #10b981;
        }
        .module-card.is-passive {
            border-left: 4px solid #ef4444;
            opacity: 0.82;
        }
        .status-pill {
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            padding: 3px 9px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .status-pill.active {
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.35);
        }
        .status-pill.passive {
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.35);
        }
        .toggle-btn {
            padding: 0.45rem 0.95rem;
            border-radius: 6px;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid transparent;
            transition: opacity 0.15s;
        }
        .toggle-btn:hover {
            opacity: 0.9;
        }
        .toggle-btn-disable {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border-color: rgba(239, 68, 68, 0.4);
        }
        .toggle-btn-enable {
            background: #10b981;
            color: #06281e;
            border-color: #10b981;
        }
        .route-chip {
            display: inline-block;
            font-family: monospace;
            font-size: 0.7rem;
            color: #94a3b8;
            background: rgba(255, 255, 255, 0.05);
            padding: 2px 6px;
            border-radius: 4px;
            margin: 2px 3px 0 0;
        }
    </style>
</head>
<body>
    <header class="shadow-header">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 0.85rem;">
                <strong style="font-size: 1.15rem; color: #ffffff; letter-spacing: -0.02em;">THE EXPORT</strong>
                <span style="background: rgba(246, 139, 31, 0.18); color: #f68b1f; border: 1px solid rgba(246, 139, 31, 0.45); font-size: 0.72rem; font-weight: 800; padding: 3px 10px; border-radius: 999px; text-transform: uppercase;">
                    Shadow Admin
                </span>
                <span style="font-size: 0.75rem; color: #94a3b8;">
                    <?= $isTr ? 'Veritabanı İzi: 0 Kayıt' : 'Database Footprint: 0 Records' ?>
                </span>
            </div>

            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <div style="display: flex; gap: 2px; background: rgba(255,255,255,0.08); padding: 2px 4px; border-radius: 6px; font-size: 0.72rem;">
                    <a href="<?= url('/lang/en?redirect=' . urlencode(url('/shadow-admin'))) ?>" style="padding: 3px 7px; border-radius: 4px; text-decoration: none; font-weight: 700; <?= !$isTr ? 'background: #f68b1f; color: #0c2340;' : 'color: #94a3b8;' ?>">EN</a>
                    <a href="<?= url('/lang/tr?redirect=' . urlencode(url('/shadow-admin'))) ?>" style="padding: 3px 7px; border-radius: 4px; text-decoration: none; font-weight: 700; <?= $isTr ? 'background: #f68b1f; color: #0c2340;' : 'color: #94a3b8;' ?>">TR</a>
                </div>

                <a href="<?= url('/') ?>" target="_blank" class="btn btn-outline btn-sm" style="color: #cbd5e1; border-color: rgba(255,255,255,0.2);">
                    <?= $isTr ? 'Siteyi Görüntüle' : 'View Site' ?>
                </a>

                <form action="<?= url('/shadow-admin/logout') ?>" method="POST" style="margin: 0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm" style="background: rgba(239, 68, 68, 0.2); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.45); font-weight: 700;">
                        <?= $isTr ? 'Güvenli Çıkış' : 'Sign Out' ?>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="container" style="padding: 2rem 1.25rem 4rem;">
        <?php if ($success): ?>
            <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.45); color: #a7f3d0; padding: 0.9rem 1.15rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.9rem; font-weight: 600;">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.45); color: #fecaca; padding: 0.9rem 1.15rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.9rem; font-weight: 600;">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- Summary Metrics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.75rem;">
            <div class="shadow-card" style="margin-bottom: 0;">
                <div style="font-size: 0.72rem; text-transform: uppercase; color: #94a3b8; font-weight: 700;">
                    <?= $isTr ? 'Aktif Oturum' : 'Active Identity' ?>
                </div>
                <div style="font-size: 1.1rem; font-weight: 800; color: #ffffff; margin-top: 0.35rem; word-break: break-all;">
                    <?= e($shadowUser ?? '') ?>
                </div>
                <div style="font-size: 0.78rem; color: #34d399; margin-top: 0.25rem;">
                    <?= $isTr ? 'Veritabanında kayıtlı değil (Tamamen izole)' : 'Not present in database (File-isolated)' ?>
                </div>
            </div>

            <div class="shadow-card" style="margin-bottom: 0;">
                <div style="font-size: 0.72rem; text-transform: uppercase; color: #94a3b8; font-weight: 700;">
                    <?= $isTr ? 'Altbilgi (Footer) İmzası' : 'Footer Developer Credit' ?>
                </div>
                <div style="font-size: 1.25rem; font-weight: 800; color: <?= $footerEnabled ? '#34d399' : '#f87171' ?>; margin-top: 0.35rem;">
                    <?= $footerEnabled ? ($isTr ? 'AKTİF' : 'ACTIVE') : ($isTr ? 'PASİF (GİZLİ)' : 'PASSIVE (HIDDEN)') ?>
                </div>
                <div style="font-size: 0.78rem; color: #94a3b8; margin-top: 0.25rem;">
                    <?= e($footerText) ?>
                </div>
            </div>

            <div class="shadow-card" style="margin-bottom: 0;">
                <div style="font-size: 0.72rem; text-transform: uppercase; color: #94a3b8; font-weight: 700;">
                    <?= $isTr ? 'Aktif Modül Sayısı' : 'Active Platform Modules' ?>
                </div>
                <div style="font-size: 1.35rem; font-weight: 800; color: #f68b1f; margin-top: 0.35rem;">
                    <?= (int)$activeModuleCount ?> / <?= (int)$totalModuleCount ?>
                </div>
                <div style="font-size: 0.78rem; color: #94a3b8; margin-top: 0.25rem;">
                    <?= $isTr ? 'Pasif modüller menüden ve URL erişiminden gizlenir' : 'Passive modules are hidden from menus & blocked by route guard' ?>
                </div>
            </div>
        </div>

        <!-- 1. Footer Developer Credit Control -->
        <section class="shadow-card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem;">
                <div>
                    <h2 style="font-size: 1.2rem; font-weight: 800; color: #ffffff; margin: 0;">
                        <?= $isTr ? 'Altbilgi (Footer) Geliştirici İmzası Kontrolü' : 'Footer Developer Credit Control' ?>
                    </h2>
                    <p style="font-size: 0.85rem; color: #94a3b8; margin: 0.25rem 0 0;">
                        <?= $isTr
                            ? 'Sitenin tüm sayfalarının altbilgi bölümünde görünen "developed by islamturfent@gmail.com" metnini aktif/pasif yapın veya düzenleyin.'
                            : 'Toggle visibility or customize the "developed by islamturfent@gmail.com" footer credit across all platform layouts.' ?>
                    </p>
                </div>
                <span class="status-pill <?= $footerEnabled ? 'active' : 'passive' ?>">
                    <?= $footerEnabled ? ($isTr ? 'Aktif' : 'Active') : ($isTr ? 'Pasif' : 'Passive') ?>
                </span>
            </div>

            <form action="<?= url('/shadow-admin/footer') ?>" method="POST" style="display: grid; grid-template-columns: 1fr auto; gap: 1rem; align-items: end;">
                <?= csrf_field() ?>
                <div>
                    <label for="footer_text" style="display: block; font-size: 0.8rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.35rem;">
                        <?= $isTr ? 'Footer Metni' : 'Footer Credit Text' ?>
                    </label>
                    <input type="text" id="footer_text" name="footer_text" class="shadow-input" value="<?= e($footerText) ?>" required>

                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; margin-top: 0.85rem; cursor: pointer; font-size: 0.88rem; color: #e2e8f0; font-weight: 600;">
                        <input type="checkbox" name="footer_enabled" value="1" <?= $footerEnabled ? 'checked' : '' ?> style="width: 17px; height: 17px; accent-color: #f68b1f;">
                        <span><?= $isTr ? 'Sitede Göster (Aktif)' : 'Display on Site (Active)' ?></span>
                    </label>
                </div>

                <div>
                    <button type="submit" class="btn btn-primary" style="background: #f68b1f; color: #0c2340; font-weight: 800; border: none; padding: 0.7rem 1.4rem; border-radius: 8px; cursor: pointer;">
                        <?= $isTr ? 'Ayarları Kaydet' : 'Save Footer Setting' ?>
                    </button>
                </div>
            </form>
        </section>

        <!-- 2. Module Activation / Deactivation Manager -->
        <section class="shadow-card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <h2 style="font-size: 1.2rem; font-weight: 800; color: #ffffff; margin: 0;">
                        <?= $isTr ? 'Platform Modül Yönetimi (Aktif / Pasif)' : 'Platform Module Governance (Active / Passive)' ?>
                    </h2>
                    <p style="font-size: 0.85rem; color: #94a3b8; margin: 0.25rem 0 0;">
                        <?= $isTr
                            ? 'Pasif yapılan modüller üst menüden, mobil menüden otomatik olarak kaldırılır ve doğrudan URL erişimleri 503 Modül Pasif uyarısı ile engellenir.'
                            : 'Passive modules are immediately hidden from desktop/mobile navigation and blocked at the router middleware layer with HTTP 503.' ?>
                    </p>
                </div>

                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <form action="<?= url('/shadow-admin/modules/bulk') ?>" method="POST" style="margin: 0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="bulk_action" value="enable_all">
                        <button type="submit" class="toggle-btn toggle-btn-enable">
                            <?= $isTr ? 'Tümünü Aktif Et' : 'Enable All' ?>
                        </button>
                    </form>
                    <form action="<?= url('/shadow-admin/modules/bulk') ?>" method="POST" style="margin: 0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="bulk_action" value="disable_all">
                        <button type="submit" class="toggle-btn toggle-btn-disable">
                            <?= $isTr ? 'Tümünü Pasif Yap' : 'Disable All' ?>
                        </button>
                    </form>
                </div>
            </div>

            <div class="module-grid">
                <?php foreach ($modules as $key => $mod): ?>
                    <div class="module-card <?= $mod['enabled'] ? 'is-active' : 'is-passive' ?>">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.45rem;">
                                <h3 style="font-size: 0.98rem; font-weight: 700; color: #ffffff; margin: 0;">
                                    <?= e($isTr ? $mod['name_tr'] : $mod['name_en']) ?>
                                </h3>
                                <span class="status-pill <?= $mod['enabled'] ? 'active' : 'passive' ?>">
                                    <?= $mod['enabled'] ? ($isTr ? 'Aktif' : 'Active') : ($isTr ? 'Pasif' : 'Passive') ?>
                                </span>
                            </div>
                            <p style="font-size: 0.8rem; color: #94a3b8; margin: 0 0 0.65rem; line-height: 1.45;">
                                <?= e($isTr ? $mod['desc_tr'] : $mod['desc_en']) ?>
                            </p>
                            <div>
                                <?php foreach ($mod['prefixes'] as $pfx): ?>
                                    <span class="route-chip"><?= e($pfx) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 0.65rem; border-top: 1px solid rgba(255,255,255,0.07);">
                            <code style="font-size: 0.74rem; color: #64748b;"><?= e($key) ?></code>
                            <form action="<?= url('/shadow-admin/modules/toggle') ?>" method="POST" style="margin: 0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="module_key" value="<?= e($key) ?>">
                                <input type="hidden" name="enabled" value="<?= $mod['enabled'] ? '0' : '1' ?>">
                                <button type="submit" class="toggle-btn <?= $mod['enabled'] ? 'toggle-btn-disable' : 'toggle-btn-enable' ?>">
                                    <?= $mod['enabled']
                                        ? ($isTr ? 'Pasif Yap' : 'Set Passive')
                                        : ($isTr ? 'Aktif Yap' : 'Set Active') ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 3. Isolated Credential Management -->
        <section class="shadow-card">
            <h2 style="font-size: 1.15rem; font-weight: 800; color: #ffffff; margin: 0 0 0.35rem;">
                <?= $isTr ? 'Shadow Admin Erişim Güvenliği' : 'Shadow Admin Access Security' ?>
            </h2>
            <p style="font-size: 0.84rem; color: #94a3b8; margin: 0 0 1.25rem;">
                <?= $isTr
                    ? 'Erişim bilgileriniz yalnızca korunan sunucu yapılandırma dosyasında (bcrypt şifreli) saklanır; veritabanında hiçbir tabloda yer almaz.'
                    : 'Credentials are stored solely in a protected server file (bcrypt hashed) and never touch any database table.' ?>
            </p>

            <form action="<?= url('/shadow-admin/security') ?>" method="POST">
                <?= csrf_field() ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.35rem;">
                            <?= $isTr ? 'Kullanıcı Adı / E-posta' : 'Username / Email' ?>
                        </label>
                        <input type="text" name="username" class="shadow-input" value="<?= e($shadowUser ?? '') ?>" required>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.35rem;">
                            <?= $isTr ? 'Mevcut Şifre (Zorunlu)' : 'Current Password (Required)' ?>
                        </label>
                        <input type="password" name="current_password" class="shadow-input" required>
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.35rem;">
                            <?= $isTr ? 'Yeni Şifre (İsteğe bağlı)' : 'New Password (Optional)' ?>
                        </label>
                        <input type="password" name="new_password" class="shadow-input" minlength="8" placeholder="Min. 8 chars">
                    </div>
                    <div>
                        <label style="display: block; font-size: 0.78rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.35rem;">
                            <?= $isTr ? 'Yeni Şifre (Tekrar)' : 'Confirm New Password' ?>
                        </label>
                        <input type="password" name="confirm_password" class="shadow-input" minlength="8">
                    </div>
                </div>

                <button type="submit" class="btn btn-outline" style="color: #f68b1f; border-color: rgba(246, 139, 31, 0.5); font-weight: 700;">
                    <?= $isTr ? 'Erişim Bilgilerini Güncelle' : 'Update Credentials' ?>
                </button>
            </form>
        </section>
    </main>
</body>
</html>
