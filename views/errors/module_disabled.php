<?php
$isTr = \Core\I18n::getLocale() === 'tr';
?>
<div class="container" style="padding: 5rem 1rem; text-align: center;">
    <h1 style="font-size: 3.25rem; font-weight: 800; color: #f68b1f; margin-bottom: 0.5rem;">503</h1>
    <h2 style="font-size: 1.5rem; margin-bottom: 1rem; color: var(--text-primary); font-weight: 800;">
        <?= $isTr ? 'Modül Şu Anda Pasif' : 'Module Currently Inactive' ?>
    </h2>
    <p style="color: var(--text-secondary); max-width: 520px; margin: 0 auto 2rem; line-height: 1.6;">
        <?php if ($isTr): ?>
            <strong><?= e($moduleName ?? '') ?></strong> modülü sistem yöneticisi tarafından geçici olarak devre dışı bırakılmıştır.
        <?php else: ?>
            The <strong><?= e($moduleName ?? '') ?></strong> module has been temporarily disabled by the platform administrator.
        <?php endif; ?>
    </p>
    <div style="display: inline-flex; gap: 0.75rem; flex-wrap: wrap; justify-content: center;">
        <?php if (\Core\Auth::check()): ?>
            <a href="<?= url('/dashboard') ?>" class="btn btn-primary" style="padding: 0.75rem 1.5rem; border-radius: 8px; text-decoration: none; font-weight: 700;">
                <?= $isTr ? 'Kontrol Paneline Dön' : 'Return to Dashboard' ?>
            </a>
        <?php endif; ?>
        <a href="<?= url('/') ?>" class="btn btn-outline-dark" style="padding: 0.75rem 1.5rem; border-radius: 8px; text-decoration: none; font-weight: 700;">
            <?= $isTr ? 'Ana Sayfaya Dön' : 'Return Home' ?>
        </a>
    </div>
</div>
