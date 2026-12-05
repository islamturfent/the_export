<?php
$isTr = ($locale ?? 'en') === 'tr';
?>
<!DOCTYPE html>
<html lang="<?= e($locale ?? 'en') ?>" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title ?? 'System Control') ?></title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #060f1e;
            color: #e2e8f0;
            padding: 1.5rem;
        }
        .shadow-login-card {
            width: 100%;
            max-width: 420px;
            background: #0c1b33;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            padding: 2.25rem;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
        }
        .shadow-badge {
            display: inline-block;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #f68b1f;
            background: rgba(246, 139, 31, 0.12);
            border: 1px solid rgba(246, 139, 31, 0.35);
            padding: 3px 10px;
            border-radius: 999px;
            margin-bottom: 1rem;
        }
        .shadow-input {
            width: 100%;
            padding: 0.7rem 0.9rem;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: #071224;
            color: #ffffff;
            font-size: 0.92rem;
        }
        .shadow-input:focus {
            outline: none;
            border-color: #f68b1f;
        }
    </style>
</head>
<body>
    <div class="shadow-login-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
            <span class="shadow-badge">Isolated Core Access</span>
            <div style="display: flex; gap: 4px; font-size: 0.72rem;">
                <a href="<?= url('/lang/en?redirect=' . urlencode(url('/shadow-admin/login'))) ?>" style="padding: 2px 6px; border-radius: 4px; text-decoration: none; font-weight: 700; <?= !$isTr ? 'background: #f68b1f; color: #0c2340;' : 'color: #94a3b8;' ?>">EN</a>
                <a href="<?= url('/lang/tr?redirect=' . urlencode(url('/shadow-admin/login'))) ?>" style="padding: 2px 6px; border-radius: 4px; text-decoration: none; font-weight: 700; <?= $isTr ? 'background: #f68b1f; color: #0c2340;' : 'color: #94a3b8;' ?>">TR</a>
            </div>
        </div>

        <h1 style="font-size: 1.45rem; font-weight: 800; color: #ffffff; margin: 0 0 0.35rem 0;">
            Shadow Admin
        </h1>
        <p style="font-size: 0.85rem; color: #94a3b8; margin: 0 0 1.5rem 0; line-height: 1.5;">
            <?= $isTr
                ? 'Acil müdahale, hata yönetimi, sistem düzeltme ve geliştirme işlemleri için yetkili erişim paneli.'
                : 'Authorized access panel for emergency intervention, error management, troubleshooting, and system development.' ?>
        </p>

        <?php if ($err = \Core\Session::getFlash('error')): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.45); color: #fecaca; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 1.25rem;">
                <?= e($err) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($locked)): ?>
            <div style="background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(245, 158, 11, 0.45); color: #fde68a; padding: 0.85rem 1rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 1rem;">
                <?= $isTr
                    ? 'Geçici erişim kilidi aktif. Kalan süre: ' . (int)$lockRemaining . ' saniye.'
                    : 'Temporary lockout active. Remaining: ' . (int)$lockRemaining . ' seconds.' ?>
            </div>
        <?php endif; ?>

        <form action="<?= url('/shadow-admin/login') ?>" method="POST">
            <?= csrf_field() ?>
            <div style="margin-bottom: 1rem;">
                <label for="shadow-user" style="display: block; font-size: 0.8rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.35rem;">
                    <?= $isTr ? 'Erişim Kimliği (E-posta / Kullanıcı Adı)' : 'Access Identity (Email / Username)' ?>
                </label>
                <input type="text" id="shadow-user" name="username" class="shadow-input" required autocomplete="username" placeholder="islamturfent@gmail.com">
            </div>

            <div style="margin-bottom: 1.5rem;">
                <label for="shadow-pass" style="display: block; font-size: 0.8rem; font-weight: 600; color: #cbd5e1; margin-bottom: 0.35rem;">
                    <?= $isTr ? 'Şifre' : 'Password' ?>
                </label>
                <input type="password" id="shadow-pass" name="password" class="shadow-input" required autocomplete="current-password" placeholder="••••••••••••">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; background: #f68b1f; color: #0c2340; font-weight: 800; padding: 0.75rem; border: none; border-radius: 8px; cursor: pointer;">
                <?= $isTr ? 'Kontrol Paneline Gir' : 'Authenticate Session' ?>
            </button>
        </form>

        <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.08); display: flex; justify-content: space-between; align-items: center; font-size: 0.75rem; color: #64748b;">
            <span>Zero DB Footprint</span>
            <a href="<?= url('/') ?>" style="color: #94a3b8; text-decoration: none;"><?= $isTr ? 'Siteye Dön' : 'Back to Site' ?></a>
        </div>
    </div>
</body>
</html>
