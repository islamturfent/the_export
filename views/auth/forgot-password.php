<div class="auth-wrapper">
    <div class="auth-box">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: 1.75rem; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 0.5rem;"><?= __('forgot_password') ?></h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Enter your verified corporate email to recover your account</p>
        </div>

        <form action="<?= url('/forgot-password') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="forgot-email"><?= __('email') ?></label>
                <input type="email" id="forgot-email" name="email" class="form-control" required placeholder="name@company.com">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                <?= __('send_reset_link') ?> &rarr;
            </button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem; font-size: 0.85rem; color: var(--text-secondary);">
            Remembered your credentials? <a href="<?= url('/login') ?>" style="font-weight: 600;"><?= __('login') ?></a>
        </div>
    </div>
</div>
