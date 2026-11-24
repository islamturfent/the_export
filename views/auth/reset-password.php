<div class="auth-wrapper">
    <div class="auth-box">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: 1.75rem; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 0.5rem;"><?= __('reset_password') ?></h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">Set a new secure password for <strong><?= e($email ?? '') ?></strong></p>
        </div>

        <form action="<?= url('/reset-password') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <div class="form-group">
                <label class="form-label" for="new-password"><?= __('password') ?></label>
                <input type="password" id="new-password" name="password" class="form-control" required placeholder="Minimum 8 characters">
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm-password"><?= __('password_confirm') ?></label>
                <input type="password" id="confirm-password" name="password_confirm" class="form-control" required placeholder="Confirm new password">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                Update Password & Login &rarr;
            </button>
        </form>
    </div>
</div>
